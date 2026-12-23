<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TeamMemberInviteMail;
use App\Models\AuditAssignment;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

class AdminUserController extends Controller
{
    public function index(): Response
    {
        $users = User::withCount(['auditAssignments as assigned_founders_count'])
            ->latest()
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'assigned_founders_count' => $u->assigned_founders_count,
                'last_login_at' => $u->last_login_at?->diffForHumans(),
                'status' => $u->hasPendingInvite() ? 'invited' : 'active',
                'two_factor_enabled' => $u->hasEnabledTwoFactorAuthentication(),
                'created_at' => $u->created_at->format('d M Y'),
                'is_self' => $u->id === Auth::id(),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'user_role' => Auth::user()->role,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Users/Create', [
            'user_role' => Auth::user()->role,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:superadmin,analyst,compliance,investor_relations'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        $member = User::create([
            'name' => $request->name,
            'email' => strtolower($request->email),
            'role' => $request->role,
            'password' => Hash::make($request->password),
            'must_change_password' => true,
        ]);

        $this->audit($request, 'admin.team.created', $member);

        $sent = $this->sendInvite($request, $member, $request->password);

        return redirect()->route('admin.users.index')->with(
            $sent ? 'success' : 'error',
            $sent
                ? "Team member created and invitation sent to {$member->email}."
                : "Team member created, but the invitation email could not be sent. Share the temporary password with {$member->name} directly, or use Resend invite.",
        );
    }

    public function resendInvite(Request $request, User $user): RedirectResponse
    {
        if (! $user->hasPendingInvite()) {
            return back()->withErrors(['general' => 'Only members who have not signed in yet can be re-invited.']);
        }

        $temporary = Str::password(14, symbols: false);
        $user->forceFill([
            'password' => Hash::make($temporary),
            'must_change_password' => true,
        ])->save();

        $this->audit($request, 'admin.team.invite_resent', $user);

        return $this->sendInvite($request, $user, $temporary)
            ? back()->with('success', "Invitation re-sent to {$user->email} with a new temporary password.")
            : back()->with('error', 'The invitation email could not be sent. Check the mail settings.');
    }

    private function sendInvite(Request $request, User $member, string $temporaryPassword): bool
    {
        try {
            Mail::to($member->email)->send(new TeamMemberInviteMail($member, $temporaryPassword, $request->user()->name));
            $member->forceFill(['invited_at' => now()])->save();

            return true;
        } catch (\Throwable $e) {
            Log::error('Team invite email failed', ['user_id' => $member->id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    private function audit(Request $request, string $event, User $target): void
    {
        AuditLog::create([
            'event' => $event,
            'actor_type' => User::class,
            'actor_id' => (string) Auth::id(),
            'auditable_type' => User::class,
            'auditable_id' => (string) $target->getKey(),
            'metadata' => ['target_email' => $target->email, 'target_role' => $target->role],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Admin/Users/Edit', [
            'member' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
            ],
            'user_role' => Auth::user()->role,
            'is_self' => $user->id === Auth::id(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'role' => ['required', 'in:superadmin,analyst,compliance,investor_relations'],
        ]);

        if ($user->id === Auth::id() && $request->role !== $user->role) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        $user->update([
            'name' => $request->name,
            'role' => $request->role,
        ]);

        $this->audit($request, 'admin.team.updated', $user);

        return redirect()->route('admin.users.index')->with('success', 'Team member updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['general' => 'You cannot delete your own account.']);
        }

        // Reassign any open audit assignments to null before deletion
        AuditAssignment::where('analyst_id', $user->id)->update(['analyst_id' => null]);

        $this->audit(request(), 'admin.team.deleted', $user);

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Team member removed.');
    }

    public function resetTwoFactor(Request $request, User $user, DisableTwoFactorAuthentication $disableTwoFactor): RedirectResponse
    {
        abort_unless($user->canOperateAdmin(), 404);

        if ($user->is(Auth::user())) {
            return back()->withErrors(['two_factor' => 'Another superadmin must reset your two-factor authentication.']);
        }

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return back()->with('info', 'Two-factor authentication is not configured for this team member.');
        }

        $disableTwoFactor($user);

        AuditLog::create([
            'event' => 'admin.two_factor.reset',
            'actor_type' => User::class,
            'actor_id' => (string) Auth::id(),
            'auditable_type' => User::class,
            'auditable_id' => (string) $user->getKey(),
            'metadata' => [
                'target_email' => $user->email,
                'target_role' => $user->role,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Two-factor authentication was reset for {$user->name}.");
    }
}

<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Admin\PartnerFirmUserController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Partner\PartnerTeamMemberRequest;
use App\Models\PartnerUser;
use App\Support\PartnerAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

/**
 * Firm admins manage their own firm's lawyers. Every lookup is scoped to the signed-in admin's firm,
 * and only lawyers can be changed: firm admins are created and removed by Pinpoint.
 */
class PartnerTeamController extends Controller
{
    public function index(Request $request): Response
    {
        $this->admin($request);

        $members = $this->admin($request)->firm->users()
            ->orderByRaw('removed_at is not null')->orderBy('name')->get()
            ->map(fn (PartnerUser $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'is_supervising_lawyer' => $u->is_supervising_lawyer,
                'status' => $u->isRemoved() ? 'removed' : ($u->last_login_at ? 'active' : 'invited'),
                'two_factor_enabled' => $u->hasEnabledTwoFactorAuthentication(),
                'last_login_at' => $u->last_login_at?->diffForHumans(),
                'is_self' => $u->is($request->user('partner')),
                'manageable' => $u->role === PartnerUser::ROLE_LAWYER && ! $u->isRemoved(),
            ]);

        return Inertia::render('Partner/Team/Index', ['members' => $members]);
    }

    public function store(PartnerTeamMemberRequest $request): RedirectResponse
    {
        $admin = $this->admin($request);
        $data = $request->validated();

        $member = $admin->firm->users()->create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make(Str::random(48)),
            'role' => PartnerUser::ROLE_LAWYER,
            'is_supervising_lawyer' => $data['is_supervising_lawyer'],
            'must_change_password' => false,
        ]);

        PartnerAudit::record($request, 'partner.team_member_added', $admin, $member, ['email' => $member->email]);

        return PartnerFirmUserController::sendInvite($member)
            ? back()->with('success', "Added {$member->name} and sent an invitation to {$member->email}.")
            : back()->with('error', 'The lawyer was added, but the invitation email could not be sent. Use Resend invite.');
    }

    public function update(PartnerTeamMemberRequest $request, string $member): RedirectResponse
    {
        $admin = $this->admin($request);
        $target = $this->lawyer($admin, $member);
        $data = $request->validated();

        $target->update([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'is_supervising_lawyer' => $data['is_supervising_lawyer'],
        ]);

        PartnerAudit::record($request, 'partner.team_member_updated', $admin, $target, ['email' => $target->email]);

        return back()->with('success', 'Lawyer updated.');
    }

    public function destroy(Request $request, string $member): RedirectResponse
    {
        $admin = $this->admin($request);
        $target = $this->lawyer($admin, $member);

        // Soft removal keeps their past views and findings attributable.
        $target->forceFill(['removed_at' => now()])->save();

        PartnerAudit::record($request, 'partner.team_member_removed', $admin, $target, ['email' => $target->email]);

        return back()->with('success', "{$target->name} was removed and can no longer sign in.");
    }

    public function resendInvite(Request $request, string $member): RedirectResponse
    {
        $admin = $this->admin($request);
        $target = $this->lawyer($admin, $member);

        if ($target->last_login_at) {
            return back()->withErrors(['general' => 'Only lawyers who have not signed in yet can be re-invited.']);
        }

        PartnerAudit::record($request, 'partner.team_invite_resent', $admin, $target, ['email' => $target->email]);

        return PartnerFirmUserController::sendInvite($target)
            ? back()->with('success', "Invitation re-sent to {$target->email}.")
            : back()->with('error', 'The invitation email could not be sent. Try again shortly.');
    }

    public function resetTwoFactor(Request $request, string $member, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        $admin = $this->admin($request);
        $target = $this->lawyer($admin, $member);

        if (! $target->hasEnabledTwoFactorAuthentication()) {
            return back()->with('info', 'Two-factor authentication is not set up for this lawyer.');
        }

        $disable($target);

        PartnerAudit::record($request, 'partner.team_two_factor_reset', $admin, $target, ['email' => $target->email]);

        return back()->with('success', "Two-factor was reset for {$target->name}. They set it up again at next sign-in.");
    }

    private function admin(Request $request): PartnerUser
    {
        $user = $request->user('partner');
        abort_unless($user instanceof PartnerUser && $user->isFirmAdmin(), 403);

        return $user;
    }

    /**
     * Resolved only inside the admin's own firm, and only if it is an active lawyer.
     */
    private function lawyer(PartnerUser $admin, string $id): PartnerUser
    {
        return PartnerUser::query()
            ->where('partner_firm_id', $admin->partner_firm_id)
            ->where('role', PartnerUser::ROLE_LAWYER)
            ->whereNull('removed_at')
            ->whereKey($id)
            ->firstOrFail();
    }
}

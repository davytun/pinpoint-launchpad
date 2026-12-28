<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartnerFirmRequest;
use App\Models\AuditLog;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PartnerFirmController extends Controller
{
    public function index(): Response
    {
        $firms = PartnerFirm::withCount([
            'users as active_users_count' => fn ($q) => $q->whereNull('removed_at'),
        ])->orderBy('name')->get()->map(fn (PartnerFirm $firm) => [
            'id' => $firm->id,
            'name' => $firm->name,
            'contact_email' => $firm->contact_email,
            'status' => $firm->status,
            'is_related_party' => $firm->is_related_party,
            'active_users_count' => $firm->active_users_count,
            'created_at' => $firm->created_at->format('d M Y'),
        ]);

        return Inertia::render('Admin/PartnerFirms/Index', ['firms' => $firms]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/PartnerFirms/Create');
    }

    public function store(PartnerFirmRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $firm = PartnerFirm::create([
            'name' => $data['name'],
            'contact_email' => strtolower($data['contact_email']),
            'status' => PartnerFirm::STATUS_ACTIVE,
            'is_related_party' => $data['is_related_party'],
            'related_party_note' => $data['is_related_party'] ? $data['related_party_note'] : null,
        ]);

        $admin = $firm->users()->create([
            'name' => $data['admin_name'],
            'email' => strtolower($data['admin_email']),
            // Never emailed or shown: the user chooses their own through the invite link.
            'password' => Hash::make(Str::random(48)),
            'role' => PartnerUser::ROLE_FIRM_ADMIN,
            'is_supervising_lawyer' => false,
            'must_change_password' => false,
        ]);

        self::audit($request, 'admin.partner_firm.created', $firm, ['name' => $firm->name]);
        self::audit($request, 'admin.partner_user.created', $admin, ['email' => $admin->email, 'firm' => $firm->name]);

        $sent = PartnerFirmUserController::sendInvite($admin);

        return redirect()->route('admin.partner-firms.show', $firm)->with(
            $sent ? 'success' : 'error',
            $sent
                ? "Firm created and an invitation sent to {$admin->email}."
                : 'Firm created, but the invitation email could not be sent. Use Resend invite on the firm admin.',
        );
    }

    public function show(PartnerFirm $partnerFirm): Response
    {
        $users = $partnerFirm->users()->orderByRaw('removed_at is not null')->orderBy('name')->get()
            ->map(fn (PartnerUser $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'is_supervising_lawyer' => $u->is_supervising_lawyer,
                'status' => $u->isRemoved() ? 'removed' : ($u->last_login_at ? 'active' : 'invited'),
                'two_factor_enabled' => $u->hasEnabledTwoFactorAuthentication(),
                'last_login_at' => $u->last_login_at?->diffForHumans(),
            ]);

        return Inertia::render('Admin/PartnerFirms/Show', [
            'firm' => [
                'id' => $partnerFirm->id,
                'name' => $partnerFirm->name,
                'contact_email' => $partnerFirm->contact_email,
                'status' => $partnerFirm->status,
                'is_related_party' => $partnerFirm->is_related_party,
                'related_party_note' => $partnerFirm->related_party_note,
                'created_at' => $partnerFirm->created_at->format('d M Y'),
            ],
            'users' => $users,
        ]);
    }

    public function update(PartnerFirmRequest $request, PartnerFirm $partnerFirm): RedirectResponse
    {
        $data = $request->validated();

        $partnerFirm->update([
            'name' => $data['name'],
            'contact_email' => strtolower($data['contact_email']),
            'is_related_party' => $data['is_related_party'],
            'related_party_note' => $data['is_related_party'] ? $data['related_party_note'] : null,
        ]);

        self::audit($request, 'admin.partner_firm.updated', $partnerFirm, [
            'name' => $partnerFirm->name,
            'is_related_party' => $partnerFirm->is_related_party,
        ]);

        return back()->with('success', 'Firm details saved.');
    }

    public function suspend(Request $request, PartnerFirm $partnerFirm): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $partnerFirm->update(['status' => PartnerFirm::STATUS_SUSPENDED]);
        self::audit($request, 'admin.partner_firm.suspended', $partnerFirm, ['name' => $partnerFirm->name]);

        return back()->with('success', 'Firm suspended. Its users are signed out on their next request.');
    }

    public function reactivate(Request $request, PartnerFirm $partnerFirm): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $partnerFirm->update(['status' => PartnerFirm::STATUS_ACTIVE]);
        self::audit($request, 'admin.partner_firm.reactivated', $partnerFirm, ['name' => $partnerFirm->name]);

        return back()->with('success', 'Firm reactivated.');
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function audit(Request $request, string $event, Model $target, array $metadata = []): void
    {
        AuditLog::create([
            'event' => $event,
            'actor_type' => $request->user()::class,
            'actor_id' => (string) $request->user()->getKey(),
            'auditable_type' => $target::class,
            'auditable_id' => (string) $target->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}

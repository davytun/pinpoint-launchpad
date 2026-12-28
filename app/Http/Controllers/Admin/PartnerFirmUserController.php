<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartnerFirmUserRequest;
use App\Mail\PartnerUserInviteMail;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

class PartnerFirmUserController extends Controller
{
    public function store(PartnerFirmUserRequest $request, PartnerFirm $partnerFirm): RedirectResponse
    {
        $data = $request->validated();

        $member = $partnerFirm->users()->create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make(Str::random(48)),
            'role' => $data['role'],
            'is_supervising_lawyer' => $data['is_supervising_lawyer'],
            'must_change_password' => false,
        ]);

        PartnerFirmController::audit($request, 'admin.partner_user.created', $member, [
            'email' => $member->email, 'firm' => $partnerFirm->name, 'role' => $member->role,
        ]);

        return self::sendInvite($member)
            ? back()->with('success', "User added and an invitation sent to {$member->email}.")
            : back()->with('error', 'User added, but the invitation email could not be sent. Use Resend invite.');
    }

    public function update(PartnerFirmUserRequest $request, PartnerFirm $partnerFirm, PartnerUser $partnerUser): RedirectResponse
    {
        $this->ensureBelongs($partnerFirm, $partnerUser);
        $data = $request->validated();

        if ($partnerUser->isRemoved()) {
            return back()->withErrors(['general' => 'A removed user cannot be edited.']);
        }

        $partnerUser->update([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'role' => $data['role'],
            'is_supervising_lawyer' => $data['is_supervising_lawyer'],
        ]);

        PartnerFirmController::audit($request, 'admin.partner_user.updated', $partnerUser, ['email' => $partnerUser->email]);

        return back()->with('success', 'User updated.');
    }

    public function destroy(Request $request, PartnerFirm $partnerFirm, PartnerUser $partnerUser): RedirectResponse
    {
        $this->ensureBelongs($partnerFirm, $partnerUser);

        // Soft removal: the account's history (views, findings) must stay attributable.
        $partnerUser->forceFill(['removed_at' => now()])->save();

        PartnerFirmController::audit($request, 'admin.partner_user.removed', $partnerUser, ['email' => $partnerUser->email]);

        return back()->with('success', 'User removed. They can no longer sign in.');
    }

    public function resendInvite(Request $request, PartnerFirm $partnerFirm, PartnerUser $partnerUser): RedirectResponse
    {
        $this->ensureBelongs($partnerFirm, $partnerUser);

        if ($partnerUser->isRemoved() || $partnerUser->last_login_at) {
            return back()->withErrors(['general' => 'Only users who have not signed in yet can be re-invited.']);
        }

        PartnerFirmController::audit($request, 'admin.partner_user.invite_resent', $partnerUser, ['email' => $partnerUser->email]);

        return self::sendInvite($partnerUser)
            ? back()->with('success', "Invitation re-sent to {$partnerUser->email}.")
            : back()->with('error', 'The invitation email could not be sent. Check the mail settings.');
    }

    public function resetTwoFactor(Request $request, PartnerFirm $partnerFirm, PartnerUser $partnerUser, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        $this->ensureBelongs($partnerFirm, $partnerUser);

        if (! $partnerUser->hasEnabledTwoFactorAuthentication()) {
            return back()->with('info', 'Two-factor authentication is not configured for this user.');
        }

        $disable($partnerUser);

        PartnerFirmController::audit($request, 'admin.partner_user.two_factor_reset', $partnerUser, ['email' => $partnerUser->email]);

        return back()->with('success', "Two-factor authentication was reset for {$partnerUser->name}. They set it up again at next sign-in.");
    }

    /**
     * Email a one-time "choose your password" link (valid 24 hours, no password ever travels by email).
     */
    public static function sendInvite(PartnerUser $member): bool
    {
        try {
            $token = Password::broker('partners')->createToken($member);
            $url = route('partner.password.reset', ['token' => $token, 'email' => $member->email]);

            Mail::to($member->email)->send(new PartnerUserInviteMail($member->loadMissing('firm'), $url));
            $member->forceFill(['invited_at' => now()])->save();

            return true;
        } catch (\Throwable $e) {
            Log::error('Partner invite email failed', ['partner_user_id' => $member->getKey(), 'error' => $e->getMessage()]);

            return false;
        }
    }

    private function ensureBelongs(PartnerFirm $firm, PartnerUser $user): void
    {
        abort_unless($user->partner_firm_id === $firm->getKey(), 404);
    }
}

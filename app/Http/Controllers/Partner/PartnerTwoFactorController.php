<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerUser;
use App\Support\PartnerAudit;
use App\Support\PartnerLoginSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class PartnerTwoFactorController extends Controller
{
    // ── First-time setup (password already checked, nobody signed in yet) ──────────

    public function setup(Request $request): Response|RedirectResponse
    {
        $user = PartnerLoginSession::pending($request);

        if (! $user) {
            return $this->expired();
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('partner.two-factor.challenge');
        }

        app(EnableTwoFactorAuthentication::class)($user);
        $user->refresh();

        return Inertia::render('Partner/TwoFactor/Setup', [
            'qrCode' => 'data:image/svg+xml;base64,'.base64_encode($user->twoFactorQrCodeSvg()),
            'email' => $user->email,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = PartnerLoginSession::pending($request);

        if (! $user) {
            return $this->expired();
        }

        $validated = $request->validate(['code' => ['required', 'digits:6']]);

        app(ConfirmTwoFactorAuthentication::class)($user, $validated['code']);

        $this->signIn($request, $user);
        $request->session()->put('partner.two_factor_recovery_codes_visible', true);
        PartnerAudit::record($request, 'partner.two_factor_enabled', $user);

        return redirect()->route('partner.two-factor.recovery-codes');
    }

    public function recoveryCodes(Request $request): Response|RedirectResponse
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        if (! $request->session()->pull('partner.two_factor_recovery_codes_visible', false)) {
            return redirect()->route('partner.dashboard');
        }

        return Inertia::render('Partner/TwoFactor/RecoveryCodes', [
            'recoveryCodes' => $user->recoveryCodes(),
            'continueUrl' => route('partner.dashboard'),
        ]);
    }

    // ── Every later sign-in ─────────────────────────────────────────────────────────

    public function challenge(Request $request): Response|RedirectResponse
    {
        $user = PartnerLoginSession::pending($request);

        if (! $user) {
            return $this->expired();
        }

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('partner.two-factor.setup');
        }

        return Inertia::render('Partner/TwoFactor/Challenge', [
            'email' => $user->email,
        ]);
    }

    public function verify(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $user = PartnerLoginSession::pending($request);

        if (! $user || ! $user->hasEnabledTwoFactorAuthentication()) {
            return $this->expired();
        }

        $validated = $request->validate([
            'code' => ['nullable', 'digits:6', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:255', 'required_without:code'],
        ]);

        if (! empty($validated['recovery_code'])) {
            $this->verifyRecoveryCode($user, $validated['recovery_code']);
        } else {
            $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

            if (! $provider->verify($secret, $validated['code'])) {
                PartnerAudit::record($request, 'partner.two_factor_failed', $user);

                throw ValidationException::withMessages([
                    'code' => 'That authenticator code is not valid. Try the current code shown in your app.',
                ]);
            }
        }

        $this->signIn($request, $user);
        PartnerAudit::record($request, 'partner.login', $user);

        return redirect()->intended(route('partner.dashboard'));
    }

    // ── Helpers ────────────────────────────────────────────────────────────────────

    private function signIn(Request $request, PartnerUser $user): void
    {
        Auth::guard('partner')->login($user);
        PartnerLoginSession::clear($request);
        $request->session()->put('partner.two_factor_verified_user', $user->getKey());
        $request->session()->put('partner_last_activity', now()->timestamp);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
    }

    private function verifyRecoveryCode(PartnerUser $user, string $submittedCode): void
    {
        $submittedCode = trim($submittedCode);
        $matchedCode = collect($user->recoveryCodes())
            ->first(fn (string $code) => hash_equals($code, $submittedCode));

        if (! $matchedCode) {
            throw ValidationException::withMessages([
                'recovery_code' => 'That recovery code is not valid or has already been used.',
            ]);
        }

        $user->replaceRecoveryCode($matchedCode);
    }

    private function expired(): RedirectResponse
    {
        return redirect()->route('partner.login')
            ->with('status', 'Your sign-in session expired. Please sign in again.');
    }
}

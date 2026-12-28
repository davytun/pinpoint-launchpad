<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Partner\PartnerLoginRequest;
use App\Models\PartnerUser;
use App\Support\PartnerAudit;
use App\Support\PartnerLoginSession;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PartnerAuthController extends Controller
{
    public function showLogin(Request $request): Response|RedirectResponse
    {
        if (Auth::guard('partner')->check() &&
            (string) $request->session()->get('partner.two_factor_verified_user') === (string) Auth::guard('partner')->id()) {
            return redirect()->route('partner.dashboard');
        }

        return Inertia::render('Partner/Auth/Login', [
            'status' => session('status'),
        ]);
    }

    /**
     * Step one of sign-in: check the password only. Nobody is signed in until the
     * authenticator step (challenge or first-time setup) succeeds.
     */
    public function login(PartnerLoginRequest $request): RedirectResponse
    {
        $email = Str::lower($request->validated('email'));
        $throttleKey = Str::transliterate($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
            ]);
        }

        $user = PartnerUser::query()->with('firm')->where('email', $email)->first();

        // One message for every failure so the form never reveals which accounts exist.
        if (! $user || ! Hash::check($request->validated('password'), $user->password) || ! $user->canSignIn()) {
            RateLimiter::hit($throttleKey);
            PartnerAudit::record($request, 'partner.login_failed', null, $user, ['email' => $email]);

            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('partner')->logout();
        PartnerLoginSession::begin($request, $user);

        return $user->hasEnabledTwoFactorAuthentication()
            ? redirect()->route('partner.two-factor.challenge')
            : redirect()->route('partner.two-factor.setup');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::guard('partner')->user();

        if ($user) {
            PartnerAudit::record($request, 'partner.logout', $user);
        }

        Auth::guard('partner')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('partner.login');
    }

    public function showForgotPassword(): Response
    {
        return Inertia::render('Partner/Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::broker('partners')->sendResetLink($request->only('email'));

        // Same answer whether or not the address exists.
        return back()->with('status', 'If an account exists with that email, you will receive a reset link shortly.');
    }

    public function showResetPassword(Request $request): Response
    {
        return Inertia::render('Partner/Auth/ResetPassword', [
            'token' => $request->route('token'),
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:12', 'confirmed'],
        ]);

        $status = Password::broker('partners')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (PartnerUser $user, string $password) use ($request) {
                $user->forceFill([
                    'password' => $password,
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                PartnerAudit::record($request, 'partner.password_reset', $user);
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            // Resetting a password never skips the authenticator step at the next sign-in.
            return redirect()->route('partner.login')
                ->with('status', 'Password reset. Please sign in.');
        }

        return back()->withErrors(['email' => __($status)]);
    }
}

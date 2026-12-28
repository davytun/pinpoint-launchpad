<?php

namespace App\Http\Middleware;

use App\Models\PartnerUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for every signed-in partner page. A partner is only let in when they are signed in on the
 * `partner` guard, still allowed to sign in (not removed, firm active) and have completed
 * multi-factor in this session.
 */
class EnsurePartnerAuthenticated
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('partner')->user();

        if (! $user instanceof PartnerUser) {
            return redirect()->guest(route('partner.login'));
        }

        if (! $user->canSignIn()) {
            return $this->signOut($request, 'Your access to the partner portal is no longer active.');
        }

        if (! $user->hasEnabledTwoFactorAuthentication() ||
            (string) $request->session()->get('partner.two_factor_verified_user') !== (string) $user->getKey()) {
            return $this->signOut($request, 'Please sign in again to verify your authenticator code.');
        }

        Auth::shouldUse('partner');

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    private function signOut(Request $request, string $message): Response
    {
        Auth::guard('partner')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('partner.login')->with('status', $message);
    }
}

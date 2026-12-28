<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a partner out after a period with no activity. Firms handle confidential client
 * documents, so this is much shorter than the founder timeout.
 */
class PartnerSessionTimeout
{
    public const IDLE_MINUTES = 30;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('partner')->check()) {
            $lastActivity = (int) $request->session()->get('partner_last_activity', 0);

            if ($lastActivity > 0 && (now()->timestamp - $lastActivity) > self::IDLE_MINUTES * 60) {
                Auth::guard('partner')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('partner.login')
                    ->with('status', 'You were signed out after '.self::IDLE_MINUTES.' minutes of inactivity. Please sign in again.');
            }

            $request->session()->put('partner_last_activity', now()->timestamp);
        }

        return $next($request);
    }
}

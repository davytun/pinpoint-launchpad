<?php

namespace App\Support;

use App\Models\PartnerUser;
use Illuminate\Http\Request;

/**
 * Holds a partner user who has passed the password check but not yet multi-factor.
 * Nobody is signed in on the `partner` guard until the authenticator step succeeds.
 */
class PartnerLoginSession
{
    /** Minutes the user has to finish the authenticator step after entering a password. */
    public const WINDOW_MINUTES = 5;

    private const KEYS = ['partner.login.id', 'partner.login.password_hash', 'partner.login.started_at'];

    public static function begin(Request $request, PartnerUser $user): void
    {
        $request->session()->forget('partner.two_factor_verified_user');
        $request->session()->put([
            'partner.login.id' => $user->getKey(),
            'partner.login.password_hash' => $user->getAuthPassword(),
            'partner.login.started_at' => now()->timestamp,
        ]);
        $request->session()->regenerate();
    }

    public static function pending(Request $request): ?PartnerUser
    {
        $id = $request->session()->get('partner.login.id');
        $passwordHash = $request->session()->get('partner.login.password_hash');
        $startedAt = (int) $request->session()->get('partner.login.started_at', 0);
        $user = $id ? PartnerUser::query()->with('firm')->find($id) : null;

        if (! $user instanceof PartnerUser ||
            ! $user->canSignIn() ||
            ! is_string($passwordHash) ||
            ! hash_equals($user->getAuthPassword(), $passwordHash) ||
            $startedAt < now()->subMinutes(self::WINDOW_MINUTES)->timestamp) {
            self::clear($request);

            return null;
        }

        return $user;
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::KEYS);
    }
}

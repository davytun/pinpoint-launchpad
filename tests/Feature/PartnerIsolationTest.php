<?php

use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\User;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function signedInPartner(): PartnerUser
{
    $partner = PartnerUser::factory()->create(['partner_firm_id' => PartnerFirm::factory()->create()->getKey()]);
    app(EnableTwoFactorAuthentication::class)($partner);
    $partner->forceFill(['two_factor_confirmed_at' => now()])->save();
    $partner->refresh();

    test()->post(route('partner.login.store'), ['email' => $partner->email, 'password' => 'password']);
    $secret = Fortify::currentEncrypter()->decrypt($partner->two_factor_secret);
    test()->post(route('partner.two-factor.verify'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    return $partner;
}

test('a verified partner cannot reach any admin desk', function (string $uri) {
    signedInPartner();

    $this->get($uri)->assertForbidden();
})->with([
    '/admin',
    '/admin/founders',
    '/admin/founder/founders',
    '/admin/investors',
]);

test('a verified partner cannot reach the founder dashboard', function () {
    signedInPartner();

    $this->get(route('founder.dashboard'))->assertRedirect();
    expect(auth('founder')->check())->toBeFalse();
});

test('shared props expose only the partner identity', function () {
    $partner = signedInPartner();

    $this->get(route('partner.dashboard'))->assertInertia(fn ($page) => $page
        ->component('Partner/Dashboard')
        ->where('auth.partner.email', $partner->email)
        ->where('auth.user', null)
        ->where('auth.founder', null)
        ->where('auth.investor', null)
    );
});

test('staff sessions cannot open the partner portal', function () {
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get(route('partner.dashboard'))
        ->assertRedirect(route('partner.login'));
});

test('partner responses are never cached', function () {
    signedInPartner();

    expect($this->get(route('partner.dashboard'))->headers->get('Cache-Control'))->toContain('no-store');
});

test('the partner guard uses its own provider and password broker', function () {
    expect(config('auth.guards.partner.provider'))->toBe('partners')
        ->and(config('auth.providers.partners.model'))->toBe(PartnerUser::class)
        ->and(config('auth.passwords.partners.table'))->toBe('partner_password_reset_tokens');
});

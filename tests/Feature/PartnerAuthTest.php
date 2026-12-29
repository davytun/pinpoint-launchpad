<?php

use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function configuredPartner(array $attributes = [], ?PartnerFirm $firm = null): PartnerUser
{
    $partner = PartnerUser::factory()->create(array_merge([
        'partner_firm_id' => ($firm ?? PartnerFirm::factory()->create())->getKey(),
    ], $attributes));

    app(EnableTwoFactorAuthentication::class)($partner);
    $partner->forceFill(['two_factor_confirmed_at' => now()])->save();

    return $partner->fresh();
}

function partnerOtp(PartnerUser $partner): string
{
    $secret = Fortify::currentEncrypter()->decrypt($partner->two_factor_secret);

    return app(Google2FA::class)->getCurrentOtp($secret);
}

function partnerPasswordStep(PartnerUser $partner, string $password = 'password')
{
    return test()->post(route('partner.login.store'), ['email' => $partner->email, 'password' => $password]);
}

test('a partner without mfa is sent to setup and is not signed in', function () {
    $partner = PartnerUser::factory()->create(['partner_firm_id' => PartnerFirm::factory()->create()->getKey()]);

    partnerPasswordStep($partner)->assertRedirect(route('partner.two-factor.setup'));

    $this->assertGuest('partner');
    $this->get(route('partner.dashboard'))->assertRedirect(route('partner.login'));
});

test('confirming setup with a valid code signs the partner in and shows recovery codes', function () {
    $partner = PartnerUser::factory()->create(['partner_firm_id' => PartnerFirm::factory()->create()->getKey()]);
    partnerPasswordStep($partner);
    $this->get(route('partner.two-factor.setup'))->assertOk();

    $partner->refresh();
    $this->post(route('partner.two-factor.confirm'), ['code' => partnerOtp($partner)])
        ->assertRedirect(route('partner.two-factor.recovery-codes'));

    $this->assertAuthenticatedAs($partner, 'partner');
    $this->get(route('partner.two-factor.recovery-codes'))->assertOk();
    $this->get(route('partner.dashboard'))->assertOk();
});

test('a configured partner is challenged and a valid code signs them in', function () {
    $partner = configuredPartner();

    partnerPasswordStep($partner)->assertRedirect(route('partner.two-factor.challenge'));
    $this->assertGuest('partner');

    $this->post(route('partner.two-factor.verify'), ['code' => partnerOtp($partner)])
        ->assertRedirect(route('partner.dashboard'));

    $this->assertAuthenticatedAs($partner, 'partner');
    $this->get(route('partner.dashboard'))->assertOk();
});

test('an invalid authenticator code is rejected', function () {
    $partner = configuredPartner();
    partnerPasswordStep($partner);

    $this->post(route('partner.two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');

    $this->assertGuest('partner');
});

test('a recovery code works once', function () {
    $partner = configuredPartner();
    $code = $partner->recoveryCodes()[0];

    partnerPasswordStep($partner);
    $this->post(route('partner.two-factor.verify'), ['recovery_code' => $code])
        ->assertRedirect(route('partner.dashboard'));

    $this->post(route('partner.logout'));
    partnerPasswordStep($partner);
    $this->post(route('partner.two-factor.verify'), ['recovery_code' => $code])
        ->assertSessionHasErrors('recovery_code');
    $this->assertGuest('partner');
});

test('wrong passwords, removed users and suspended firms are rejected generically', function () {
    $partner = configuredPartner();
    $removed = configuredPartner(['removed_at' => now()]);
    $suspended = configuredPartner([], PartnerFirm::factory()->suspended()->create());

    partnerPasswordStep($partner, 'wrong-password')->assertSessionHasErrors('email');
    partnerPasswordStep($removed)->assertSessionHasErrors('email');
    partnerPasswordStep($suspended)->assertSessionHasErrors('email');

    $this->assertGuest('partner');
});

test('the pending login window expires after five minutes', function () {
    $partner = configuredPartner();
    partnerPasswordStep($partner);

    $this->travel(6)->minutes();

    $this->post(route('partner.two-factor.verify'), ['code' => partnerOtp($partner)])
        ->assertRedirect(route('partner.login'));
    $this->assertGuest('partner');
});

test('a session that skipped mfa is signed out', function () {
    $partner = configuredPartner();

    $this->actingAs($partner, 'partner')->get(route('partner.dashboard'))
        ->assertRedirect(route('partner.login'));

    $this->assertGuest('partner');
});

test('a partner is signed out after thirty idle minutes', function () {
    $partner = configuredPartner();
    partnerPasswordStep($partner);
    $this->post(route('partner.two-factor.verify'), ['code' => partnerOtp($partner)]);
    $this->get(route('partner.dashboard'))->assertOk();

    $this->travel(31)->minutes();

    $this->get(route('partner.dashboard'))->assertRedirect(route('partner.login'));
    $this->assertGuest('partner');
});

test('a removed partner loses an active session', function () {
    $partner = configuredPartner();
    partnerPasswordStep($partner);
    $this->post(route('partner.two-factor.verify'), ['code' => partnerOtp($partner)]);

    $partner->forceFill(['removed_at' => now()])->save();
    auth()->forgetGuards();

    $this->get(route('partner.dashboard'))->assertRedirect(route('partner.login'));
    $this->assertGuest('partner');
});

test('a partner can reset their password through the partners broker', function () {
    $partner = configuredPartner();

    $token = Password::broker('partners')->createToken($partner);

    $this->post(route('partner.password.update'), [
        'token' => $token,
        'email' => $partner->email,
        'password' => 'a-much-longer-passphrase-1',
        'password_confirmation' => 'a-much-longer-passphrase-1',
    ])->assertSessionHasNoErrors();

    partnerPasswordStep($partner, 'a-much-longer-passphrase-1')
        ->assertRedirect(route('partner.two-factor.challenge'));
});

test('opening the logout address directly goes to sign-in, not a 405', function () {
    $this->get('/partner/logout')->assertRedirect(route('partner.login'));
});

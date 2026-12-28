<?php

use App\Mail\PartnerUserInviteMail;
use App\Models\AuditLog;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use Illuminate\Support\Facades\Mail;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function teamSignIn(PartnerFirm $firm, array $attributes = []): PartnerUser
{
    $partner = PartnerUser::factory()->create(array_merge(['partner_firm_id' => $firm->getKey()], $attributes));
    app(EnableTwoFactorAuthentication::class)($partner);
    $partner->forceFill(['two_factor_confirmed_at' => now()])->save();
    $partner->refresh();

    test()->post(route('partner.login.store'), ['email' => $partner->email, 'password' => 'password']);
    $secret = Fortify::currentEncrypter()->decrypt($partner->two_factor_secret);
    test()->post(route('partner.two-factor.verify'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    return $partner;
}

test('lawyers cannot see or use the team screens', function () {
    $firm = PartnerFirm::factory()->create();
    teamSignIn($firm);

    $this->get(route('partner.team.index'))->assertForbidden();
    $this->post(route('partner.team.store'), ['name' => 'X', 'email' => 'x@y.test', 'is_supervising_lawyer' => false])->assertForbidden();
});

test('a firm admin lists only their own firm', function () {
    $firm = PartnerFirm::factory()->create();
    PartnerUser::factory()->count(2)->create(['partner_firm_id' => $firm->getKey()]);
    PartnerUser::factory()->count(3)->create(['partner_firm_id' => PartnerFirm::factory()->create()->getKey()]);
    teamSignIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->get(route('partner.team.index'))->assertInertia(fn ($page) => $page
        ->component('Partner/Team/Index')
        ->has('members', 3));
});

test('a firm admin adds a lawyer who is invited by link and sees the audit trail', function () {
    Mail::fake();
    $firm = PartnerFirm::factory()->create();
    $admin = teamSignIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->post(route('partner.team.store'), [
        'name' => 'Tunde Lawyer', 'email' => 'Tunde@Firm.test', 'is_supervising_lawyer' => true,
        'role' => 'firm_admin', // must be ignored
    ])->assertSessionHasNoErrors()->assertRedirect();

    $member = $firm->users()->firstWhere('email', 'tunde@firm.test');
    expect($member->role)->toBe(PartnerUser::ROLE_LAWYER)
        ->and($member->is_supervising_lawyer)->toBeTrue()
        ->and($member->partner_firm_id)->toBe($firm->getKey());

    Mail::assertSent(PartnerUserInviteMail::class, fn ($m) => $m->hasTo('tunde@firm.test'));
    expect(AuditLog::where('event', 'partner.team_member_added')->where('actor_id', $admin->getKey())->exists())->toBeTrue();
});

test('duplicate emails are rejected', function () {
    $firm = PartnerFirm::factory()->create();
    $existing = PartnerUser::factory()->create();
    teamSignIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->post(route('partner.team.store'), ['name' => 'A', 'email' => $existing->email, 'is_supervising_lawyer' => false])
        ->assertSessionHasErrors('email');
});

test('a firm admin edits, re-invites, resets mfa for and removes a lawyer', function () {
    Mail::fake();
    $firm = PartnerFirm::factory()->create();
    teamSignIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);
    $lawyer = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);

    $this->patch(route('partner.team.update', $lawyer->id), [
        'name' => 'Renamed', 'email' => $lawyer->email, 'is_supervising_lawyer' => true,
    ])->assertSessionHasNoErrors()->assertRedirect();
    expect($lawyer->fresh()->name)->toBe('Renamed')->and($lawyer->fresh()->is_supervising_lawyer)->toBeTrue();

    $this->post(route('partner.team.resend-invite', $lawyer->id))->assertSessionHasNoErrors()->assertRedirect();
    Mail::assertSent(PartnerUserInviteMail::class, 1);

    app(EnableTwoFactorAuthentication::class)($lawyer);
    $lawyer->forceFill(['two_factor_confirmed_at' => now()])->save();
    $this->delete(route('partner.team.two-factor.destroy', $lawyer->id));
    expect($lawyer->fresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $this->delete(route('partner.team.destroy', $lawyer->id));
    expect($lawyer->fresh()->isRemoved())->toBeTrue();
});

test('a firm admin cannot touch other firms, other admins or themselves', function () {
    $firm = PartnerFirm::factory()->create();
    $admin = teamSignIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);
    $otherAdmin = PartnerUser::factory()->firmAdmin()->create(['partner_firm_id' => $firm->getKey()]);
    $foreign = PartnerUser::factory()->create(['partner_firm_id' => PartnerFirm::factory()->create()->getKey()]);

    $this->delete(route('partner.team.destroy', $foreign->id))->assertNotFound();
    $this->delete(route('partner.team.destroy', $otherAdmin->id))->assertNotFound();
    $this->delete(route('partner.team.destroy', $admin->id))->assertNotFound();
    $this->patch(route('partner.team.update', $foreign->id), ['name' => 'Hack', 'email' => 'h@x.test', 'is_supervising_lawyer' => false])->assertNotFound();

    expect($foreign->fresh()->isRemoved())->toBeFalse()
        ->and($otherAdmin->fresh()->isRemoved())->toBeFalse()
        ->and($admin->fresh()->isRemoved())->toBeFalse();
});

test('a removed lawyer is signed out and cannot sign back in', function () {
    $firm = PartnerFirm::factory()->create();
    $lawyer = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);
    teamSignIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->delete(route('partner.team.destroy', $lawyer->id));
    $this->post(route('partner.logout'));

    $this->post(route('partner.login.store'), ['email' => $lawyer->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
});

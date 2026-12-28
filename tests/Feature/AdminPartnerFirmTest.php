<?php

use App\Mail\PartnerUserInviteMail;
use App\Models\AuditLog;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

function superadmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

test('only superadmins can reach the partner firm screens', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('admin.partner-firms.index'))
        ->assertForbidden();
})->with(['analyst', 'compliance', 'investor_relations']);

test('a superadmin sees the firm list', function () {
    PartnerFirm::factory()->count(2)->create();

    $this->actingAs(superadmin())->get(route('admin.partner-firms.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Admin/PartnerFirms/Index')->has('firms', 2));
});

test('creating a firm creates its admin and emails a set-password link, never a password', function () {
    Mail::fake();

    $this->actingAs(superadmin())->post(route('admin.partner-firms.store'), [
        'name' => 'Okafor & Partners',
        'contact_email' => 'office@okafor.test',
        'is_related_party' => false,
        'admin_name' => 'Ada Okafor',
        'admin_email' => 'Ada@Okafor.test',
    ])->assertRedirect();

    $firm = PartnerFirm::firstWhere('name', 'Okafor & Partners');
    $admin = $firm->users()->first();

    expect($admin->email)->toBe('ada@okafor.test')
        ->and($admin->role)->toBe(PartnerUser::ROLE_FIRM_ADMIN)
        ->and($admin->invited_at)->not->toBeNull();

    Mail::assertSent(PartnerUserInviteMail::class, fn ($mail) => $mail->hasTo('ada@okafor.test')
        && str_contains($mail->setPasswordUrl, '/partner/reset-password/'));

    expect(AuditLog::where('event', 'admin.partner_firm.created')->exists())->toBeTrue();
});

test('a related party firm needs a note', function () {
    $this->actingAs(superadmin())->post(route('admin.partner-firms.store'), [
        'name' => 'Sister LLP',
        'contact_email' => 'x@sister.test',
        'is_related_party' => true,
        'admin_name' => 'A',
        'admin_email' => 'a@sister.test',
    ])->assertSessionHasErrors('related_party_note');
});

test('a user invited from the email link can set a password and sign in flow starts', function () {
    $firm = PartnerFirm::factory()->create();
    $member = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);
    $token = Password::broker('partners')->createToken($member);

    $this->post(route('partner.password.update'), [
        'token' => $token,
        'email' => $member->email,
        'password' => 'a-much-longer-passphrase-1',
        'password_confirmation' => 'a-much-longer-passphrase-1',
    ])->assertRedirect(route('partner.login'));
});

test('users can be added, edited, removed and re-invited', function () {
    Mail::fake();
    $admin = superadmin();
    $firm = PartnerFirm::factory()->create();

    $this->actingAs($admin)->post(route('admin.partner-firms.users.store', $firm), [
        'name' => 'Bola Lawyer', 'email' => 'bola@firm.test', 'role' => 'lawyer', 'is_supervising_lawyer' => true,
    ])->assertSessionHasNoErrors();

    $member = $firm->users()->firstWhere('email', 'bola@firm.test');
    expect($member->is_supervising_lawyer)->toBeTrue();

    $this->patch(route('admin.partner-firms.users.update', [$firm, $member]), [
        'name' => 'Bola Updated', 'email' => 'bola@firm.test', 'role' => 'firm_admin', 'is_supervising_lawyer' => false,
    ])->assertSessionHasNoErrors();
    expect($member->fresh()->role)->toBe('firm_admin');

    $this->post(route('admin.partner-firms.users.resend-invite', [$firm, $member]))->assertSessionHasNoErrors();
    Mail::assertSent(PartnerUserInviteMail::class, 2);

    $this->delete(route('admin.partner-firms.users.destroy', [$firm, $member]));
    expect($member->fresh()->isRemoved())->toBeTrue();
});

test('a user cannot be managed through another firm', function () {
    $firm = PartnerFirm::factory()->create();
    $other = PartnerFirm::factory()->create();
    $member = PartnerUser::factory()->create(['partner_firm_id' => $other->getKey()]);

    $this->actingAs(superadmin())
        ->delete(route('admin.partner-firms.users.destroy', [$firm, $member]))
        ->assertNotFound();
});

test('suspending a firm blocks its users and reactivating restores them', function () {
    $admin = superadmin();
    $firm = PartnerFirm::factory()->create();
    $member = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);

    $this->actingAs($admin)->post(route('admin.partner-firms.suspend', $firm));
    expect($member->fresh()->canSignIn())->toBeFalse();

    $this->post(route('admin.partner-firms.reactivate', $firm));
    expect($member->fresh()->canSignIn())->toBeTrue();
});

test('two-factor can be reset for a firm user', function () {
    $firm = PartnerFirm::factory()->create();
    $member = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);
    app(EnableTwoFactorAuthentication::class)($member);
    $member->forceFill(['two_factor_confirmed_at' => now()])->save();

    $this->actingAs(superadmin())->delete(route('admin.partner-firms.users.two-factor.destroy', [$firm, $member]));

    expect($member->fresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();
});

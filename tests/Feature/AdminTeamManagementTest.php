<?php

use App\Mail\TeamMemberInviteMail;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => config(['auth.admin_two_factor_enabled' => false]));

test('superadmin creates a member, who is invited and flagged for a forced password change', function () {
    Mail::fake();
    $ceo = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($ceo)->post(route('admin.users.store'), [
        'name' => 'Tola CTO',
        'email' => 'Tola@Example.com',
        'role' => 'superadmin',
        'password' => 'TempPass123',
        'password_confirmation' => 'TempPass123',
    ])->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

    $member = User::where('email', 'tola@example.com')->firstOrFail();
    expect($member->must_change_password)->toBeTrue()
        ->and($member->invited_at)->not->toBeNull()
        ->and(Hash::check('TempPass123', $member->password))->toBeTrue();

    Mail::assertSent(TeamMemberInviteMail::class, fn ($m) => $m->hasTo('tola@example.com') && $m->temporaryPassword === 'TempPass123');
    expect(AuditLog::where('event', 'admin.team.created')->count())->toBe(1);
});

test('account is still created when the invite email fails', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('smtp down'));
    $ceo = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($ceo)->post(route('admin.users.store'), [
        'name' => 'Ada', 'email' => 'ada@example.com', 'role' => 'analyst',
        'password' => 'TempPass123', 'password_confirmation' => 'TempPass123',
    ])->assertSessionHas('error');

    expect(User::where('email', 'ada@example.com')->exists())->toBeTrue();
});

test('non-superadmins cannot manage the team', function () {
    $analyst = User::factory()->create(['role' => 'analyst']);

    $this->actingAs($analyst)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($analyst)->post(route('admin.users.store'), [])->assertForbidden();
    expect(User::count())->toBe(1);
});

test('a member with a temporary password is redirected to change it, then released', function () {
    $member = User::factory()->create(['role' => 'superadmin', 'must_change_password' => true, 'password' => 'TempPass123']);

    $this->actingAs($member)->get(route('admin.dashboard'))->assertRedirect(route('admin.password.edit'));
    $this->actingAs($member)->get(route('admin.password.edit'))->assertOk();

    $this->actingAs($member)->put(route('admin.password.update'), [
        'current_password' => 'TempPass123',
        'password' => 'TempPass123',
        'password_confirmation' => 'TempPass123',
    ])->assertSessionHasErrors('password');

    $this->actingAs($member)->put(route('admin.password.update'), [
        'current_password' => 'TempPass123',
        'password' => 'BrandNewPass99',
        'password_confirmation' => 'BrandNewPass99',
    ])->assertRedirect();

    $member->refresh();
    expect($member->must_change_password)->toBeFalse()
        ->and(Hash::check('BrandNewPass99', $member->password))->toBeTrue();
    $this->actingAs($member)->get(route('admin.dashboard'))->assertOk();
});

test('resend invite issues a new temporary password only for members who never signed in', function () {
    Mail::fake();
    $ceo = User::factory()->create(['role' => 'superadmin']);
    $pending = User::factory()->create(['role' => 'analyst', 'invited_at' => now(), 'last_login_at' => null]);
    $legacy = User::factory()->create(['role' => 'analyst', 'invited_at' => null, 'last_login_at' => null]);
    $active = User::factory()->create(['role' => 'analyst', 'last_login_at' => now()]);
    $oldHash = $pending->password;

    $this->actingAs($ceo)->post(route('admin.users.resend-invite', $pending))->assertSessionHas('success');
    $pending->refresh();
    expect($pending->password)->not->toBe($oldHash)->and($pending->must_change_password)->toBeTrue();
    Mail::assertSent(TeamMemberInviteMail::class, 1);

    $this->actingAs($ceo)->post(route('admin.users.resend-invite', $active))->assertSessionHasErrors('general');
    Mail::assertSent(TeamMemberInviteMail::class, 1);

    $legacyHash = $legacy->password;
    $this->actingAs($ceo)->post(route('admin.users.resend-invite', $legacy))->assertSessionHasErrors('general');
    expect($legacy->fresh()->password)->toBe($legacyHash);
});

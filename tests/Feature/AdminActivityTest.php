<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AdminActivity;

beforeEach(fn () => config(['auth.admin_two_factor_enabled' => false]));

test('successful staff write actions are logged without storing request bodies', function () {
    $ceo = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($ceo)->patch(route('admin.settings.update'), ['diagnostic_cooldown_days' => 30, 'note' => 'hunter2']);

    $log = AuditLog::where('event', 'like', 'staff.settings.%')->first();
    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe((string) $ceo->id)
        ->and(json_encode($log->metadata))->not->toContain('hunter2');
});

test('read-only page views and failed validations are not logged', function () {
    $ceo = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($ceo)->get(route('admin.users.index'))->assertOk();
    $this->actingAs($ceo)->post(route('admin.users.store'), ['name' => ''])->assertSessionHasErrors();

    expect(AuditLog::where('event', 'like', 'staff.%')->count())->toBe(0);
});

test('superadmin sees the activity feed with filters; others are forbidden', function () {
    $ceo = User::factory()->create(['role' => 'superadmin', 'name' => 'Chief']);
    $analyst = User::factory()->create(['role' => 'analyst']);

    $this->actingAs($ceo);
    AdminActivity::record(request()->setUserResolver(fn () => $ceo), 'staff.assessments.review');
    AdminActivity::record(request()->setUserResolver(fn () => $analyst), 'staff.login');

    $this->get(route('admin.activity.index'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('Admin/Activity/Index')->has('logs.data', 2));

    $this->get(route('admin.activity.index', ['member' => $analyst->id]))
        ->assertInertia(fn ($p) => $p->has('logs.data', 1)->where('logs.data.0.label', 'Signed in'));

    $this->get(route('admin.activity.index', ['area' => 'assessments']))
        ->assertInertia(fn ($p) => $p->has('logs.data', 1)->where('logs.data.0.actor', 'Chief'));

    $this->actingAs($analyst)->get(route('admin.activity.index'))->assertForbidden();
});

test('signing in records a login event for staff', function () {
    $ceo = User::factory()->create(['role' => 'superadmin', 'password' => 'password']);

    $this->post(route('admin.login.store'), ['email' => $ceo->email, 'password' => 'password']);

    expect(AuditLog::where('event', 'staff.login')->where('actor_id', (string) $ceo->id)->count())->toBe(1)
        ->and($ceo->fresh()->last_login_at)->not->toBeNull();
});

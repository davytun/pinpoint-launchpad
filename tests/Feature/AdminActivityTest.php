<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AdminActivity;
use Illuminate\Support\Facades\Mail;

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

test('team management actions are logged once, with readable wording', function () {
    Mail::fake();
    $ceo = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($ceo)->post(route('admin.users.store'), [
        'name' => 'Ada Obi', 'email' => 'ada@example.com', 'role' => 'analyst', 'password' => 'TempPass123',
    ]);

    expect(AuditLog::where('event', 'like', 'staff.users.%')->count())->toBe(0)
        ->and(AuditLog::where('event', 'admin.team.created')->count())->toBe(1);

    $this->get(route('admin.activity.index'))->assertInertia(fn ($p) => $p
        ->has('logs.data', 1)
        ->where('logs.data.0.label', 'Added a team member')
        ->where('logs.data.0.area', 'team'));
});

test('subjects read naturally without code class names', function () {
    $ceo = User::factory()->create(['role' => 'superadmin']);
    $member = User::factory()->create(['name' => 'Founder Desk Admin']);

    AdminActivity::record(request()->setUserResolver(fn () => $ceo), 'staff.founders.assign', $member);

    expect(AuditLog::where('event', 'staff.founders.assign')->first()->metadata['subject'])->toBe('Founder Desk Admin');
});

test('audit log searches, filters by date and reports headline counts', function () {
    $ceo = User::factory()->create(['role' => 'superadmin', 'name' => 'Chief']);
    $other = User::factory()->create(['role' => 'analyst', 'name' => 'Zainab Bello']);

    AuditLog::create(['event' => 'staff.login', 'actor_type' => User::class, 'actor_id' => $other->id, 'ip_address' => '10.9.8.7']);
    AuditLog::create(['event' => 'admin.team.created', 'actor_type' => User::class, 'actor_id' => $ceo->id, 'ip_address' => '1.1.1.1']);
    $old = AuditLog::create(['event' => 'staff.assessments.review', 'actor_type' => User::class, 'actor_id' => $ceo->id, 'ip_address' => '1.1.1.1']);
    $old->forceFill(['created_at' => now()->subDays(40)])->save();

    $this->actingAs($ceo);

    $this->get(route('admin.activity.index', ['q' => '10.9.8']))
        ->assertInertia(fn ($p) => $p->has('logs.data', 1)->where('logs.data.0.actor', 'Zainab Bello'));
    $this->get(route('admin.activity.index', ['q' => 'Zainab']))
        ->assertInertia(fn ($p) => $p->has('logs.data', 1));
    $this->get(route('admin.activity.index', ['from' => now()->subDays(2)->toDateString()]))
        ->assertInertia(fn ($p) => $p->has('logs.data', 2));
    $this->get(route('admin.activity.index', ['to' => now()->subDays(30)->toDateString()]))
        ->assertInertia(fn ($p) => $p->has('logs.data', 1)->where('logs.data.0.area', 'assessments'));

    $this->get(route('admin.activity.index'))->assertInertia(fn ($p) => $p
        ->where('kpis.total', 3)->where('kpis.today', 2)->where('kpis.week', 2)->where('kpis.sensitive_week', 1));
});

<?php

use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Founder;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Models\User;
use App\Support\AdminActivity;

beforeEach(fn () => config(['auth.admin_two_factor_enabled' => false]));

test('superadmin sees month-to-date business metrics compared with last month', function () {
    $ceo = User::factory()->create(['role' => 'superadmin', 'last_login_at' => now()]);

    ContactMessage::create(['name' => 'A', 'email' => 'a@x.com', 'message' => 'hi']);
    ContactMessage::create(['name' => 'B', 'email' => 'b@x.com', 'message' => 'hi'])
        ->forceFill(['created_at' => now()->subMonthNoOverflow()])->save();

    $make = fn (string $source, string $email) => PiaApplication::forceCreate([
        'name' => 'N', 'email' => $email, 'source' => $source, 'status' => 'pending',
    ]);
    $make('assessment_page', 'one@x.com');
    $make('assessment_page', 'two@x.com');
    $make('diagnostic_tier_selection', 'three@x.com');

    Founder::factory()->create(['last_login_at' => now()->subDays(3)]);
    Founder::factory()->create(['last_login_at' => now()->subDays(60)]);

    $this->actingAs($ceo)->get(route('admin.dashboard'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/Dashboard')
        ->where('ceo_overview.inquiries.current', 2)
        ->where('ceo_overview.inquiries.previous', 1)
        ->where('ceo_overview.inquiries.change_pct', 100)
        ->where('ceo_overview.assessments.current', 2)
        ->where('ceo_overview.assessments.change_pct', null)
        ->where('ceo_overview.active_users.founders', 1)
        ->where('ceo_overview.active_users.staff', 1));
});

test('revenue stays split by currency and only counts paid payments this month', function () {
    $ceo = User::factory()->create(['role' => 'superadmin']);

    foreach ([['NGN', 'paid', 500000], ['USD', 'paid', 300], ['NGN', 'failed', 999999]] as [$currency, $status, $amount]) {
        $payment = Payment::create([
            'user_id' => $ceo->id, 'customer_email' => 'c@x.com', 'tier' => 'foundation',
            'tier_base_amount' => $amount, 'total_amount' => $amount, 'currency' => $currency, 'paid_at' => now(),
        ]);
        $payment->status = $status;
        $payment->save();
    }

    $this->actingAs($ceo)->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page
        ->where('ceo_overview.revenue.NGN.current', 500000)
        ->where('ceo_overview.revenue.USD.current', 300));
});

test('team activity lists recent staff actions without logins', function () {
    $ceo = User::factory()->create(['role' => 'superadmin', 'name' => 'Chief']);
    $this->actingAs($ceo);
    AdminActivity::record(request()->setUserResolver(fn () => $ceo), 'staff.login');
    AdminActivity::record(request()->setUserResolver(fn () => $ceo), 'staff.assessments.review');

    $this->get(route('admin.dashboard'))->assertInertia(fn ($page) => $page
        ->has('ceo_overview.team_activity', 1)
        ->where('ceo_overview.team_activity.0.actor', 'Chief'));
    expect(AuditLog::count())->toBe(2);
});

test('other desks and roles do not receive the CEO overview', function () {
    $analyst = User::factory()->create(['role' => 'analyst']);
    $ceo = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($analyst)->get(route('admin.founder.dashboard'))->assertInertia(fn ($page) => $page->where('ceo_overview', null));
    $this->actingAs($ceo)->get(route('admin.founder.dashboard'))->assertInertia(fn ($page) => $page->where('ceo_overview', null));
});

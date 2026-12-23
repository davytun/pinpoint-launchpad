<?php

use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\Investor;
use App\Models\NewsletterSubscriber;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('superadmin can view growth analytics with accurate metrics and chart series', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $payingUser = User::factory()->create();

    Founder::factory()->create();
    Investor::factory()->create(['kyc_status' => Investor::KYC_STATUS_APPROVED]);
    NewsletterSubscriber::create(['email' => 'subscriber@example.com']);
    ContactMessage::create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'company_name' => 'Acme Ltd',
        'message' => 'Interested in Pinpoint.',
    ]);
    PiaApplication::create([
        'name' => 'John Founder',
        'email' => 'john@example.com',
        'company' => 'Beta Co',
        'country' => 'Nigeria',
        'stage' => 'seed',
        'raise_target' => '$500k–$2m',
        'status' => 'contacted',
        'source' => 'assessment_page',
    ]);
    DiagnosticSession::create([
        'email' => 'diag@example.com',
        'answers' => [],
        'score' => 88,
        'score_band' => 'high',
        'pillar_scores' => [],
        'completed_at' => now(),
        'sector' => 'Fintech',
        'country' => 'Nigeria',
        'contacted_at' => now(),
    ]);

    $payment = Payment::create([
        'user_id' => $payingUser->id,
        'customer_email' => $payingUser->email,
        'tier' => 'growth',
        'tier_base_amount' => 2090000,
        'total_amount' => 2090000,
        'currency' => 'NGN',
        'paid_at' => now(),
    ]);
    $payment->status = 'paid';
    $payment->audit_status = 'complete';
    $payment->save();

    $this->actingAs($superadmin)
        ->get('/admin/growth?date_range=30d&currency=NGN')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Growth')
            ->where('date_range', '30d')
            ->where('currency', 'NGN')
            ->where('ribbon.signups.total', 3)
            ->where('ribbon.paid.total', 1)
            ->where('ribbon.revenue.total', 2090000)
            ->where('ribbon.contacted.total', 2)
            ->has('trajectory', 6)
            ->has('funnel', 6)
            ->has('plan_mix', 3)
            ->has('outreach_breakdown', 3)
            ->has('ecosystem_mix', 4)
            ->has('score_bands', 4)
        );
});

test('non-superadmin staff cannot access growth analytics or exports', function () {
    $analyst = User::factory()->create(['role' => 'analyst']);

    $this->actingAs($analyst)->get('/admin/growth')->assertForbidden();
    $this->actingAs($analyst)->get('/admin/growth/export?dataset=summary')->assertForbidden();
});

test('superadmin can export all growth csv datasets and activity is logged', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    Founder::factory()->create(['full_name' => '=MaliciousFormula']);

    foreach (['summary', 'founders', 'payments', 'outreach', 'investors'] as $dataset) {
        $response = $this->actingAs($superadmin)
            ->get("/admin/growth/export?dataset={$dataset}&date_range=all&currency=NGN");

        $response->assertOk();
        expect($response->headers->get('content-type'))->toContain('text/csv');

        $content = $response->streamedContent();
        if ($dataset === 'founders') {
            expect($content)->toContain("'=MaliciousFormula");
        }
    }

    expect(AuditLog::where('event', 'staff.growth.export')->count())->toBe(5);
});

test('superadmin can export executive growth report as pdf', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    Founder::factory()->create();

    foreach (['summary', 'founders', 'payments', 'outreach', 'investors'] as $dataset) {
        $response = $this->actingAs($superadmin)
            ->get("/admin/growth/export-pdf?dataset={$dataset}&date_range=all&currency=NGN");

        $response->assertOk();
        expect($response->headers->get('content-type'))->toContain('application/pdf');
        expect($response->getContent())->toStartWith('%PDF');
    }
});

test('superadmin can access all analytics pages and export excel', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    foreach ([
        '/admin/analytics/growth' => 'Admin/Growth',
        '/admin/analytics/users' => 'Admin/Analytics/Users',
        '/admin/analytics/financial' => 'Admin/Analytics/Financial',
        '/admin/analytics/founders' => 'Admin/Analytics/Founders',
        '/admin/analytics/outreach' => 'Admin/Analytics/Outreach',
        '/admin/analytics/exports' => 'Admin/Analytics/Exports',
    ] as $url => $component) {
        $this->actingAs($superadmin)
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    }

    $excel = $this->actingAs($superadmin)->get('/admin/growth/export-excel?dataset=summary&currency=NGN');
    $excel->assertOk();
    expect($excel->headers->get('content-type'))->toContain('application/vnd.ms-excel');
    expect($excel->streamedContent())->toContain('<Workbook');
});

<?php

use App\Mail\SelfScanFounderMail;
use App\Models\DiagnosticQuestion;
use App\Models\DiagnosticSession;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('superadmin and analyst can access self-scans index and detail while investor_relations is forbidden', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $analyst = User::factory()->create(['role' => 'analyst']);
    $ir = User::factory()->create(['role' => 'investor_relations']);

    $question = DiagnosticQuestion::create([
        'pillar' => 'potential',
        'question_text' => 'How clear is your target market?',
        'options' => [
            ['letter' => 'A', 'label' => 'Unclear', 'points' => 1],
            ['letter' => 'D', 'label' => 'Very clear', 'points' => 5],
        ],
        'order' => 1,
        'is_active' => true,
    ]);

    $session = DiagnosticSession::create([
        'email' => 'founder@example.com',
        'name' => 'Ada Lovelace',
        'role' => 'CEO',
        'company_name' => 'Analytical Engines',
        'country' => 'Nigeria',
        'sector' => 'Fintech',
        'growth_stage' => 'Seed',
        'describe_you' => 'First-time founder',
        'looking_to_raise' => '$500k',
        'answers' => [['question_id' => $question->id, 'answer' => 'D', 'points_awarded' => 5]],
        'score' => 82,
        'score_band' => 'mid_high',
        'pillar_scores' => ['potential' => 85],
        'completed_at' => now(),
    ]);

    $this->actingAs($superadmin)
        ->get(route('admin.self-scans.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/SelfScans/Index')
            ->has('sessions.data', 1)
            ->where('sessions.data.0.id', $session->id));

    $this->actingAs($analyst)
        ->get(route('admin.self-scans.show', $session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/SelfScans/Show')
            ->where('scan.id', $session->id)
            ->where('scan.answers_detail.0.selected_letter', 'D')
            ->where('scan.answers_detail.0.selected_label', 'Very clear'));

    $this->actingAs($ir)
        ->get(route('admin.self-scans.index'))
        ->assertRedirect('/admin/investors');
});

test('admin can mark a self-scan valid or invalid and toggle contacted status', function () {
    $analyst = User::factory()->create(['role' => 'analyst']);

    $session = DiagnosticSession::create([
        'email' => 'test@example.com',
        'name' => 'Grace Hopper',
        'company_name' => 'Compiler Co',
        'answers' => [],
        'score' => 62,
        'score_band' => 'mid_low',
        'pillar_scores' => ['potential' => 60],
        'cooldown_until' => now()->addDays(14),
        'completed_at' => now(),
    ]);

    $this->actingAs($analyst)
        ->patch(route('admin.self-scans.validity', $session), [
            'validity_status' => 'invalid',
            'validity_note' => 'Duplicate test submission',
        ])
        ->assertRedirect();

    $session->refresh();
    expect($session->validity_status)->toBe('invalid')
        ->and($session->validity_note)->toBe('Duplicate test submission')
        ->and($session->validated_by)->toBe($analyst->id)
        ->and($session->validated_at)->not->toBeNull();

    $this->actingAs($analyst)
        ->patch(route('admin.self-scans.contacted', $session), [
            'contacted' => true,
        ])
        ->assertRedirect();

    $session->refresh();
    expect($session->contacted_at)->not->toBeNull()
        ->and($session->contacted_by)->toBe($analyst->id);

    $this->actingAs($analyst)
        ->patch(route('admin.self-scans.contacted', $session), [
            'contacted' => false,
        ])
        ->assertRedirect();

    $session->refresh();
    expect($session->contacted_at)->toBeNull();
});

test('self-scan detail reports cooldown days for low score and payment status for qualified score', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $cooldownScan = DiagnosticSession::create([
        'email' => 'cooldown@example.com',
        'answers' => [],
        'score' => 55,
        'score_band' => 'low',
        'pillar_scores' => ['potential' => 50],
        'cooldown_until' => now()->addDays(12)->addHours(2),
        'completed_at' => now(),
    ]);

    $this->actingAs($superadmin)
        ->get(route('admin.self-scans.show', $cooldownScan))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('scan.qualifies_for_assessment', false)
            ->where('scan.cooldown.is_on_cooldown', true)
            ->where('scan.cooldown.days_remaining', 12));

    $paidScan = DiagnosticSession::create([
        'email' => 'paid@example.com',
        'answers' => [],
        'score' => 88,
        'score_band' => 'high',
        'pillar_scores' => ['potential' => 90],
        'completed_at' => now(),
    ]);

    $payment = Payment::create([
        'diagnostic_session_id' => $paidScan->id,
        'customer_email' => 'paid@example.com',
        'paystack_reference' => 'ref_paid_123',
        'tier' => 'institutional',
        'tier_base_amount' => 100000,
        'total_amount' => 100000,
        'currency' => 'USD',
        'paid_at' => now(),
    ]);
    $payment->status = 'paid';
    $payment->save();

    $this->actingAs($superadmin)
        ->get(route('admin.self-scans.show', $paidScan))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('scan.qualifies_for_assessment', true)
            ->where('scan.payment.state', 'paid')
            ->where('scan.payment.tier', 'institutional'));

    $piaScan = DiagnosticSession::create([
        'email' => 'pia@example.com',
        'answers' => [],
        'score' => 79,
        'score_band' => 'mid_high',
        'pillar_scores' => ['potential' => 80],
        'completed_at' => now(),
    ]);

    PiaApplication::create([
        'source' => 'diagnostic_tier_selection',
        'name' => 'PIA Founder',
        'email' => 'pia@example.com',
        'company' => 'PIA Startup',
        'country' => 'Kenya',
        'stage' => 'Seed',
        'raise_target' => '$300k',
        'selected_tier' => 'growth',
        'status' => 'pending',
    ]);

    $this->actingAs($superadmin)
        ->get(route('admin.self-scans.show', $piaScan))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('scan.qualifies_for_assessment', true)
            ->where('scan.payment.state', 'pia_pending'));
});

test('admin can email founder from self-scan detail and dashboard links directly to it', function () {
    Mail::fake();
    $superadmin = User::factory()->create(['role' => 'superadmin']);

    $session = DiagnosticSession::create([
        'email' => 'reachout@example.com',
        'name' => 'Alan Turing',
        'company_name' => 'Bletchley Labs',
        'answers' => [],
        'score' => 81,
        'score_band' => 'mid_high',
        'pillar_scores' => ['potential' => 82],
        'completed_at' => now(),
    ]);

    $this->actingAs($superadmin)
        ->post(route('admin.self-scans.email', $session), [
            'subject' => 'Following up on your Self-Scan',
            'body' => 'We reviewed your PARAGON Self-Scan and would love to chat.',
        ])
        ->assertRedirect();

    Mail::assertQueued(SelfScanFounderMail::class, function (SelfScanFounderMail $mail) use ($session) {
        return $mail->hasTo($session->email)
            && $mail->emailSubject === 'Following up on your Self-Scan';
    });

    $session->refresh();
    expect($session->contacted_at)->not->toBeNull();

    $this->actingAs($superadmin)
        ->get(route('admin.founder.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('recent_activity.0.href', "/admin/founder/self-scans/{$session->id}"));
});

<?php

use App\Mail\AssessmentApplicationUpdateMail;
use App\Mail\PiaAgreementInviteMail;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function assessmentApplication(array $overrides = []): PiaApplication
{
    return PiaApplication::create(array_merge([
        'name' => 'Ada Founder',
        'email' => 'ada@startup.test',
        'company' => 'Startup Co',
        'country' => 'Nigeria',
        'stage' => 'seed',
        'raise_target' => '$100k-$500k',
        'message' => 'We are raising this quarter.',
        'source' => 'assessment_page',
        'status' => 'pending',
    ], $overrides));
}

test('assessment applications stay off the payment requests list', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    assessmentApplication();
    PiaApplication::create([
        'name' => 'Payment Founder',
        'email' => 'pay@startup.test',
        'company' => 'Pay Co',
        'country' => 'Nigeria',
        'stage' => 'seed',
        'raise_target' => '$100k-$500k',
        'source' => 'diagnostic_tier_selection',
        'selected_tier' => 'foundation',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.founder.pia-requests.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('applications.data', 1)
            ->where('applications.data.0.company', 'Pay Co'));

    $this->actingAs($admin)
        ->get(route('admin.founder.assessments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Assessments/Index')
            ->where('desk', 'founder')
            ->has('applications.data', 1)
            ->where('applications.data.0.company', 'Startup Co')
            ->where('statusCounts.pending', 1));
});

test('confirming payment is refused for an assessment application', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $application = assessmentApplication();

    $this->actingAs($admin)
        ->post(route('admin.founder.pia-requests.payment-received', $application), [
            'amount' => 2090000,
            'currency' => 'NGN',
            'selected_tier' => 'growth',
        ])
        ->assertNotFound();

    expect(Payment::query()->count())->toBe(0)
        ->and($application->fresh()->status)->toBe('pending');
});

test('an analyst reviews an assessment and marks scope and fee as sent', function () {
    $analyst = User::factory()->create(['role' => 'analyst']);
    $application = assessmentApplication();

    $this->actingAs($analyst)
        ->patch(route('admin.founder.assessments.scope-sent', $application))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($application->fresh()->status)->toBe('pending');

    $this->actingAs($analyst)
        ->patch(route('admin.founder.assessments.review', $application))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($application->fresh()->status)->toBe('contacted');

    $this->actingAs($analyst)
        ->patch(route('admin.founder.assessments.scope-sent', $application))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($application->fresh()->status)->toBe('replied');
    expect(Payment::query()->count())->toBe(0);
});

test('a diagnostic payment request cannot be opened as an assessment', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $application = PiaApplication::create([
        'name' => 'Payment Founder',
        'email' => 'pay@startup.test',
        'company' => 'Pay Co',
        'country' => 'Nigeria',
        'stage' => 'seed',
        'raise_target' => '$100k-$500k',
        'source' => 'diagnostic_tier_selection',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.assessments.review', $application))
        ->assertNotFound();

    expect($application->fresh()->status)->toBe('pending');
});

test('the founder dashboard separates open assessments from payment requests', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    assessmentApplication();

    $this->actingAs($admin)
        ->get(route('admin.founder.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('metrics.pending_pia_count', 0)
            ->where('needs_attention.0.id', 'open_assessments')
            ->where('needs_attention.0.count', 1)
            ->where('needs_attention.0.action_url', '/admin/founder/assessments'));
});

test('assessment application lifecycle immediately sends applicant emails', function () {
    Mail::fake();
    $analyst = User::factory()->create(['role' => 'analyst']);

    $this->post('/assessment/apply', [
        'name' => 'David Akintunde',
        'email' => 'david@startup.test',
        'company' => 'Davytun',
        'country' => 'Nigeria',
        'stage' => 'concept',
        'raise_target' => '$100k-$500k',
        'message' => 'Looking to get assessed.',
    ])->assertRedirect(route('assessment'));

    $application = PiaApplication::query()->where('email', 'david@startup.test')->firstOrFail();

    Mail::assertSent(AssessmentApplicationUpdateMail::class, fn (AssessmentApplicationUpdateMail $mail) => $mail->hasTo('david@startup.test') && $mail->stage === 'received');

    $this->actingAs($analyst)
        ->patch(route('admin.founder.assessments.review', $application))
        ->assertRedirect();

    Mail::assertSent(AssessmentApplicationUpdateMail::class, fn (AssessmentApplicationUpdateMail $mail) => $mail->hasTo('david@startup.test') && $mail->stage === 'in_review');

    $this->actingAs($analyst)
        ->patch(route('admin.founder.assessments.scope-sent', $application), [
            'subject' => 'Custom scope for Davytun',
            'body' => 'Here is your scope and fee.',
            'amount' => 500,
            'currency' => 'USD',
            'attach_invoice' => true,
        ])
        ->assertRedirect();

    Mail::assertSent(AssessmentApplicationUpdateMail::class, function (AssessmentApplicationUpdateMail $mail) {
        return $mail->hasTo('david@startup.test')
            && $mail->stage === 'scope_sent'
            && $mail->customSubject === 'Custom scope for Davytun'
            && $mail->attachInvoice === true
            && $mail->invoiceAmount === 500
            && count($mail->attachments()) === 1;
    });

    $this->actingAs($analyst)
        ->post(route('admin.founder.assessments.email', $application), [
            'subject' => 'Quick follow-up',
            'body' => 'Checking in on your scope.',
        ])
        ->assertRedirect();

    Mail::assertSent(AssessmentApplicationUpdateMail::class, fn (AssessmentApplicationUpdateMail $mail) => $mail->hasTo('david@startup.test')
        && $mail->customSubject === 'Quick follow-up');
});

test('confirming payment on a replied assessment creates payment and sends agreement invite', function () {
    Mail::fake();
    $admin = User::factory()->create(['role' => 'superadmin']);
    $application = assessmentApplication([
        'email' => 'convert@startup.test',
        'company' => 'Convert Co',
        'status' => 'replied',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.founder.assessments.payment-received', $application), [
            'selected_tier' => 'growth',
            'currency' => 'USD',
            'amount' => 1500,
        ])
        ->assertRedirect()
        ->assertSessionHas('success')
        ->assertSessionHas('agreement_url');

    $application->refresh();
    expect($application->status)->toBe('converted')
        ->and($application->selected_tier)->toBe('growth');

    $payment = Payment::query()->where('paystack_reference', 'offline-pia-'.$application->id)->first();
    expect($payment)->not->toBeNull()
        ->and($payment->status)->toBe('paid')
        ->and($payment->total_amount)->toBe(1500)
        ->and($payment->currency)->toBe('USD');

    Mail::assertSent(PiaAgreementInviteMail::class, fn (PiaAgreementInviteMail $mail) => $mail->hasTo('convert@startup.test'));
});

test('assessment submission uses dedicated flash key separate from admin success flash', function () {
    Mail::fake();

    $this->post('/assessment/apply', [
        'name' => 'Flash Test',
        'email' => 'flash@startup.test',
        'company' => 'Flash Co',
        'country' => 'Nigeria',
        'stage' => 'seed',
        'raise_target' => '$100k-$500k',
    ])->assertRedirect(route('assessment'))
        ->assertSessionHas('assessment_submitted')
        ->assertSessionMissing('success');
});

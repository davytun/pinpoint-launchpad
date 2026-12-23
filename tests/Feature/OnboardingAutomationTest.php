<?php

use App\Models\DiagnosticSession;
use App\Models\Payment;
use App\Services\BoldSignService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

test('pia agreement invite link remains reusable across clicks and auto-prepares boldsign when details are known', function () {
    $session = DiagnosticSession::create([
        'email' => 'david@example.com',
        'name' => 'David Akintunde',
        'company_name' => 'Pinpoint Test Co',
        'answers' => [],
        'score' => 86,
        'score_band' => 'high',
        'pillar_scores' => ['potential' => 88],
        'completed_at' => now(),
    ]);

    $payment = Payment::create([
        'diagnostic_session_id' => $session->id,
        'customer_email' => 'david@example.com',
        'paystack_reference' => 'offline-pia-test-1',
        'tier' => 'growth',
        'tier_base_amount' => 50000,
        'total_amount' => 50000,
        'currency' => 'USD',
        'paid_at' => now(),
    ]);
    $payment->status = 'paid';
    $payment->save();

    $token = Str::random(64);
    Cache::put('pia_agreement_invite_'.$token, [
        'payment_id' => $payment->id,
        'pia_application_id' => 99,
    ], now()->addDays(7));

    $mockBoldSign = Mockery::mock(BoldSignService::class);
    $mockBoldSign->shouldReceive('createDocumentFromTemplate')
        ->once()
        ->withArgs(fn (array $args) => $args['founder_name'] === 'David Akintunde' && $args['company_name'] === 'Pinpoint Test Co')
        ->andReturn(['document_id' => 'bs_doc_123']);
    $mockBoldSign->shouldReceive('getEmbeddedSignUrl')
        ->once()
        ->with('bs_doc_123', 'david@example.com')
        ->andReturn([
            'url' => 'https://app.boldsign.com/sign/bs_doc_123',
            'expires_at' => now()->addHours(2),
        ]);
    $this->app->instance(BoldSignService::class, $mockBoldSign);

    // First click (e.g. email scanner or initial open)
    $this->get(route('onboarding.continue', ['token' => $token]))
        ->assertRedirect(route('onboarding.sign'));

    // Second click still works (token was not destroyed on first GET)
    $this->get(route('onboarding.continue', ['token' => $token]))
        ->assertRedirect(route('onboarding.sign'));

    // Sign route auto-prepares BoldSign and skips ConfirmDetails
    $this->get(route('onboarding.sign'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Onboarding/Sign')
            ->where('document_id', 'bs_doc_123')
            ->where('embed_url', 'https://app.boldsign.com/sign/bs_doc_123'));
});

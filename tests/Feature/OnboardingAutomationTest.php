<?php

use App\Models\DiagnosticSession;
use App\Models\Payment;
use App\Services\BoldSignService;
use App\Support\FounderAgreement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

test('pia agreement invite link remains reusable across clicks and prepares the order form agreement once details are confirmed', function () {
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
        ->withArgs(fn (array $args) => $args['founder_name'] === 'David Akintunde'
            && $args['company_name'] === 'Pinpoint Test Co'
            && $args['rc_number'] === 'RC 1234567'
            && $args['authorized_position'] === 'CEO'
            && $args['tier_selected'] === 'Assessment: Seed/Early Traction'
            && $args['fee'] === 'US$50,000.00 USD')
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

    // Order Form details (RC number, position, jurisdictions) are always collected first
    $this->get(route('onboarding.sign'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Onboarding/ConfirmDetails'));

    // Authority confirmation is mandatory
    $this->post(route('onboarding.confirm-details'), [
        'full_name' => 'David Akintunde', 'company_name' => 'Pinpoint Test Co', 'rc_number' => 'RC 1234567',
        'position' => 'CEO', 'country' => 'Nigeria', 'jurisdictions' => 'Nigeria',
    ])->assertSessionHasErrors('authority_confirmed');

    $this->post(route('onboarding.confirm-details'), [
        'full_name' => 'David Akintunde', 'company_name' => 'Pinpoint Test Co', 'rc_number' => 'RC 1234567',
        'position' => 'CEO', 'country' => 'Nigeria', 'jurisdictions' => 'Nigeria', 'authority_confirmed' => true,
    ])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Onboarding/Sign')
            ->where('document_id', 'bs_doc_123')
            ->where('embed_url', 'https://app.boldsign.com/sign/bs_doc_123'));

    $signature = $payment->fresh()->signature;
    expect($signature->rc_number)->toBe('RC 1234567')
        ->and($signature->agreement_version)->toBe(config('legal.founder_agreement_version'));
});

test('founder services agreement renders from the markdown source', function () {
    $this->get(route('founder-agreement'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('FounderServicesAgreement')
            ->where('version', config('legal.founder_agreement_version'))
            ->where('html', fn ($html) => str_contains($html, 'Part 1 — Definitions')
                && str_contains($html, 'Schedule 2 — Order Form')));
});

test('boldsign payload field ids match the generated agreement template', function () {
    config(['services.boldsign.api_key' => 'key', 'services.boldsign.template_id' => 'tpl', 'services.boldsign.base_url' => 'https://api.boldsign.test']);
    Http::fake(['*' => Http::response(['documentId' => 'doc_1'])]);

    (new BoldSignService)->createDocumentFromTemplate([
        'email' => 'a@example.test', 'name' => 'A Founder', 'founder_name' => 'A Founder', 'company_name' => 'Acme Ltd',
        'tier_selected' => 'Assessment: Concept/Pre-seed', 'rc_number' => 'RC 1', 'country' => 'Nigeria',
        'authorized_position' => 'CEO', 'jurisdictions' => 'Nigeria', 'fee' => '₦600,000.00 NGN', 'date' => '24 Dec 2026',
    ]);

    Http::assertSent(function ($request) {
        $ids = collect($request['roles'][0]['existingFormFields'])->pluck('id')->sort()->values()->all();
        $expected = collect(array_keys(FounderAgreement::FIELDS))->sort()->values()->all();

        return $ids === $expected && str_contains($request['title'], 'Founder Services Agreement');
    });
});

test('chat widget loads on public pages only and can be switched off', function () {
    config(['services.chatling.id' => '1952514156']);

    $this->get('/')->assertOk()->assertSee('chatling.ai/js/embed.js', false)->assertSee('1952514156', false);
    $this->get('/founder/login')->assertOk()->assertDontSee('chatling.ai/js/embed.js', false);
    $this->get('/investor/login')->assertOk()->assertDontSee('chatling.ai/js/embed.js', false);

    config(['services.chatling.id' => null]);
    $this->get('/')->assertOk()->assertDontSee('chatling.ai/js/embed.js', false);
});

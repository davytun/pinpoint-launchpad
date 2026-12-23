<?php

namespace App\Http\Controllers;

use App\Mail\AssessmentApplicationUpdateMail;
use App\Mail\PaymentAdminNotificationMail;
use App\Mail\PaymentConfirmationMail;
use App\Mail\PiaApplicationAdminMail;
use App\Models\Founder;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Services\DiagnosticProgress;
use App\Services\PaystackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    private function getTiers(bool $isNaira): array
    {
        return [
            [
                'key' => 'foundation',
                'label' => $isNaira ? 'Domestic & Local Founders' : 'Diaspora & International',
                'tagline' => $isNaira
                    ? 'Domestic founders in Nigeria pay ₦350,000 ($250) for the full PARAGON assessment.'
                    : 'Diaspora and international founders pay $500 for the full PARAGON assessment.',
                'base_price' => $isNaira ? 350000 : 500,
                'total' => $isNaira ? 350000 : 500,
                'naira_equivalent' => 350000,
                'features' => [
                    'Full PARAGON scan (weighted to Potential)',
                    '1 founder interview (60 min)',
                    'Analyst-delivered 12–15 page structured report',
                    '1 debrief call',
                    '10–12 hours',
                    'Turnaround 7 working days.',
                ],
                'is_featured' => false,
                'redeemable' => false,
            ],
            [
                'key' => 'growth',
                'label' => 'Seed / Early Traction',
                'tagline' => 'Working model, ARR under $500k, ready for a first institutional cheque.',
                'base_price' => $isNaira ? 2090000 : 1500,
                'total' => $isNaira ? 2090000 : 1500,
                'naira_equivalent' => 2090000,
                'features' => [
                    'Everything in Stage 01',
                    'Financial review (up to 24 months)',
                    'Unit-economics and LTV: CAC build',
                    'Cap table and founding-document review',
                    '3 interviews',
                    'Analyst + associate, partner-reviewed 25–30 page report',
                    'Investor-readiness gap list',
                    '25–30 hours',
                    'Turnaround 12 working days.',
                ],
                'is_featured' => true,
                'redeemable' => false,
            ],
            [
                'key' => 'institutional',
                'label' => 'Seed+ / Growth',
                'tagline' => 'ARR above $500k, established processes, larger round or growth equity.',
                'base_price' => $isNaira ? 4850000 : 3500,
                'total' => $isNaira ? 4850000 : 3500,
                'naira_equivalent' => 4850000,
                'features' => [
                    'Everything in Stage 02',
                    'Full data-room review',
                    'Corporate and governance structure analysis',
                    'Material contract and IP review',
                    'Management-team assessment',
                    '5+ interviews',
                    '40+ page report',
                    'Board-ready presentation',
                    'Partner-led',
                    '60+ hours',
                    'Turnaround 20 working days.',
                    'Scope confirmed and quoted before invoice.',
                ],
                'is_featured' => false,
                'redeemable' => true,
                'redeemable_tooltip' => 'Our Success Guarantee: Upon the close of a funding round via the PIN Network, your assessment fee is fully credited toward your 2% success fee, effectively making this professional audit free.',
            ],
        ];
    }

    public function index(Request $request, DiagnosticProgress $progress): Response|RedirectResponse
    {
        $diagnosticSession = $progress->resolve($request);

        if (! $diagnosticSession) {
            return redirect()->route('diagnostic.index')
                ->with('error', 'Please complete the PARAGON Diagnostic first.');
        }

        $progress->remember($request, $diagnosticSession);
        $sessionId = $diagnosticSession->id;

        if (Founder::query()->where('email', $diagnosticSession->email)->exists()) {
            return redirect()->route('founder.login')
                ->with('info', 'An account already exists for this email. Log in to continue your application.');
        }

        if (in_array($diagnosticSession->score_band, ['low', 'mid_low'])) {
            return redirect()->route('diagnostic.result')
                ->with('error', 'Your current score does not qualify for the audit programme.');
        }

        // Check by session ID first, then by email — covers session regeneration
        $paid = Payment::paid()
            ->where(function ($q) use ($sessionId, $diagnosticSession) {
                $q->where('diagnostic_session_id', $sessionId)
                    ->orWhere('customer_email', $diagnosticSession->email);
            })
            ->first();

        if ($paid) {
            $request->session()->put('payment_id', $paid->id);

            return redirect()->route('onboarding.sign');
        }

        $gatewayCurrency = strtoupper(config('services.paystack.currency', 'NGN'));
        $isNairaUser = strcasecmp(trim((string) $diagnosticSession->country), 'Nigeria') === 0;

        $displayAsUsd = ! $isNairaUser;
        $currencySymbol = $displayAsUsd ? '$' : '₦';

        if ($gatewayCurrency === 'NGN') {
            $paymentCurrency = 'NGN';
            $billingCurrencySymbol = '₦';
            $billingNgnFallback = ! $isNairaUser;
        } else {
            $paymentCurrency = $isNairaUser ? 'NGN' : 'USD';
            $billingCurrencySymbol = $isNairaUser ? '₦' : '$';
            $billingNgnFallback = false;
        }

        // The PIA request is a persisted workflow state, not a browser-session state.
        // A Founder must still see it after a session expires or they return later.
        $piaRequest = PiaApplication::query()
            ->where('email', $diagnosticSession->email)
            ->where('source', 'diagnostic_tier_selection')
            ->latest()
            ->first();

        $requestSubmitted = $piaRequest !== null
            && in_array($piaRequest->status, ['pending', 'contacted'], true);

        $submittedTier = $requestSubmitted ? $piaRequest->selected_tier : null;

        return Inertia::render('Checkout/Index', [
            'score' => $diagnosticSession->score,
            'score_band' => $diagnosticSession->score_band,
            'tiers' => $this->getTiers(! $displayAsUsd),
            'diagnostic_session_id' => $sessionId,
            'customer_email' => $diagnosticSession->email,
            'currency' => $paymentCurrency,
            'currency_symbol' => $currencySymbol,
            'billing_currency_symbol' => $billingCurrencySymbol,
            'billing_ngn_fallback' => $billingNgnFallback,
            'request_submitted' => $requestSubmitted,
            'submitted_tier' => $submittedTier,
        ]);
    }

    public function submitDiagnosticPiaRequest(Request $request, DiagnosticProgress $progress): RedirectResponse
    {
        $validated = $request->validate([
            'tier' => ['required', 'in:foundation,growth,institutional'],
            'diagnostic_session_id' => ['required', 'integer', 'exists:diagnostic_sessions,id'],
        ]);

        $diagnosticSession = $progress->resolve($request);

        if (! $diagnosticSession || $diagnosticSession->id !== (int) $validated['diagnostic_session_id']) {
            abort(403, 'Session mismatch.');
        }

        $progress->remember($request, $diagnosticSession);

        if (in_array($diagnosticSession->score_band, ['low', 'mid_low'])) {
            return redirect()->route('diagnostic.result')
                ->with('error', 'Your current score does not qualify for the audit programme.');
        }

        $stage = str_starts_with(strtolower((string) $diagnosticSession->growth_stage), 'concept')
            ? 'concept'
            : (str_starts_with(strtolower((string) $diagnosticSession->growth_stage), 'growth') ? 'growth' : 'seed');

        $application = PiaApplication::firstOrCreate(
            [
                'email' => $diagnosticSession->email,
                'source' => 'diagnostic_tier_selection',
            ],
            [
                'name' => $diagnosticSession->name,
                'company' => $diagnosticSession->company_name ?: 'Not provided',
                'country' => $diagnosticSession->country ?: 'Not provided',
                'stage' => $stage,
                'raise_target' => $diagnosticSession->looking_to_raise ?: 'Not provided',
                'message' => null,
                'selected_tier' => $validated['tier'],
                'status' => 'pending',
            ],
        );

        if ($application->wasRecentlyCreated) {
            try {
                Mail::to(config('mail.admin_address', config('mail.from.address')))
                    ->queue(new PiaApplicationAdminMail($application));
            } catch (\Throwable $e) {
                Log::error('Failed to queue diagnostic PIA request notification', [
                    'application_id' => $application->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('checkout.index')
            ->with('success', 'Your PIA request has been received. Pinpoint will contact you to confirm the scope and arrange payment.');
    }

    public function assessment(Request $request): Response
    {
        $gatewayCurrency = strtoupper(config('services.paystack.currency', 'NGN'));
        $isNaira = $gatewayCurrency === 'NGN';
        $currencySymbol = $isNaira ? '₦' : '$';

        return Inertia::render('Checkout/Assessment', [
            'tiers' => $this->getTiers($isNaira),
            'currency' => $gatewayCurrency,
            'currency_symbol' => $currencySymbol,
            'billing_ngn_fallback' => false,
        ]);
    }

    public function applyAssessment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:200'],
            'company' => ['required', 'string', 'max:200'],
            'country' => ['required', 'string', 'max:100'],
            'stage' => ['required', 'in:concept,seed,growth'],
            'raise_target' => ['required', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $application = PiaApplication::create([
            ...$validated,
            'source' => 'assessment_page',
            'status' => 'pending',
        ]);

        try {
            $adminEmail = config('mail.admin_address', config('mail.from.address'));
            Mail::to($adminEmail)->queue(new PiaApplicationAdminMail($application));
        } catch (\Throwable $e) {
            Log::error('Failed to queue PIA application admin notification', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            Mail::to($application->email)->send(new AssessmentApplicationUpdateMail($application, 'received'));
        } catch (\Throwable $e) {
            Log::error('Failed to send assessment applicant confirmation', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()->route('assessment')
            ->with('assessment_submitted', 'Application received. A member of our team will be in touch within 48 hours.');
    }

    /**
     * Legacy Paystack return URL. Primary checkout is offline PIA (`/checkout/request`).
     * Kept so historical Paystack references can still complete verification.
     */
    public function success(Request $request, PaystackService $paystack): Response|RedirectResponse
    {
        $reference = $request->query('reference');

        if (! $reference) {
            return redirect()->route('checkout.index')
                ->with('error', 'Invalid payment reference.');
        }

        // Find payment in OUR database first
        $payment = Payment::where('paystack_reference', $reference)->first();

        if (! $payment) {
            Log::warning('Success page hit with unknown reference', [
                'reference' => $reference,
                'ip' => $request->ip(),
            ]);

            return redirect()->route('checkout.index')
                ->with('error', 'Payment record not found.');
        }

        // Cross-check against session pending reference — must exist AND match.
        // Skip this guard when:
        //   (a) the payment is already marked paid (webhook fired before redirect landed), or
        //   (b) the session already holds a matching payment_id (page refresh after success), or
        //   (c) the session reference is missing but the payment exists and is still pending —
        //       this covers vault/saved-card flows where Paystack's redirect may arrive on a
        //       new session (cross-origin redirect drops the session cookie on some hosts).
        //       In that case we fall through to Paystack's own verifyTransaction() API call,
        //       which is the authoritative check.
        $sessionReference = $request->session()->get('pending_payment_reference');
        $sessionPaymentId = $request->session()->get('payment_id');

        $alreadyVerified = $payment->status === 'paid'
            || (int) $sessionPaymentId === (int) $payment->id;

        $sessionMissing = ! $sessionReference || $sessionReference !== $reference;

        if (! $alreadyVerified && $sessionMissing) {
            // If payment is still pending, allow through to verifyTransaction() below —
            // the Paystack API call will confirm or reject it.
            if ($payment->status !== 'pending') {
                Log::warning('Payment reference mismatch on success page for non-pending payment', [
                    'session_ref' => $sessionReference ?? '(none)',
                    'url_ref' => $reference,
                    'payment_status' => $payment->status,
                    'ip' => $request->ip(),
                ]);

                return redirect()->route('checkout.index')
                    ->with('error', 'Session expired. Please try again.');
            }

            Log::info('Success page: session reference missing for pending payment — falling through to Paystack verification', [
                'reference' => $reference,
                'ip' => $request->ip(),
            ]);
        }

        // Already paid — skip Paystack API call entirely and go straight to render
        if ($payment->status === 'paid') {
            $request->session()->put('payment_id', $payment->id);
            $request->session()->forget('pending_payment_reference');

            return Inertia::render('Checkout/Success', [
                'tier_label' => ucfirst($payment->tier),
                'total_amount' => $payment->total_amount,
                'email' => $payment->customer_email,
                'currency' => $payment->currency ? strtoupper($payment->currency) : 'USD',
                'currency_symbol' => $payment->currency && strtoupper($payment->currency) === 'NGN' ? '₦' : '$',
            ]);
        }

        $payment->log('verification_attempted');

        // Verify with Paystack API directly — do not trust URL params alone
        try {
            $verification = $paystack->verifyTransaction($reference);
            $paystackStatus = $verification['status'] ?? null;
            $amountPaid = isset($verification['amount']) ? ($verification['amount'] / 100) : $payment->total_amount;
            $currency = isset($verification['currency']) ? strtolower($verification['currency']) : $payment->currency;

            if ($paystackStatus !== 'success') {
                Log::warning('Paystack verification returned non-success status', [
                    'reference' => $reference,
                    'status' => $paystackStatus,
                ]);

                return redirect()->route('checkout.cancel')
                    ->with('error', 'Payment was not completed successfully.');
            }
        } catch (\Throwable $e) {
            Log::error('Paystack verification exception on success page', [
                'reference' => $reference,
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return redirect()->route('checkout.cancel')
                ->with('error', 'Payment verification failed. Please contact support.');
        }

        // Atomic update — only proceeds if the row is still in non-paid state
        // This prevents duplicate emails when the webhook fires concurrently
        $affected = Payment::where('id', $payment->id)
            ->where('status', '!=', 'paid')
            ->update([
                'status' => 'paid',
                'paid_at' => now(),
                'total_amount' => $amountPaid,
                'currency' => $currency,
            ]);

        if ($affected === 1) {
            $payment->refresh();
            $payment->log('paid', ['source' => 'success_page']);

            try {
                Mail::to($payment->customer_email)->send(new PaymentConfirmationMail($payment));
                Mail::to(config('mail.admin_address'))->send(new PaymentAdminNotificationMail($payment));
            } catch (\Throwable $e) {
                Log::error('Failed to send payment confirmation emails', [
                    'payment_id' => $payment->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $request->session()->put('payment_id', $payment->id);
        $request->session()->forget('pending_payment_reference');

        return Inertia::render('Checkout/Success', [
            'tier_label' => ucfirst($payment->tier),
            'total_amount' => $payment->total_amount,
            'email' => $payment->customer_email,
            'currency' => $payment->currency ? strtoupper($payment->currency) : 'USD',
            'currency_symbol' => $payment->currency && strtoupper($payment->currency) === 'NGN' ? '₦' : '$',
        ]);
    }

    public function cancel(): Response
    {
        return Inertia::render('Checkout/Cancel');
    }

    /**
     * Legacy Paystack webhook. Offline PIA confirm is the primary payment path;
     * keep this for historical Paystack-originated payments.
     */
    public function webhook(Request $request, PaystackService $paystack): JsonResponse
    {
        try {
            $paystack->handleWebhook($request);
        } catch (\Throwable $e) {
            Log::error('Paystack webhook processing failed', [
                'error' => $e->getMessage(),
                'ip' => $request->ip(),
                'payload_length' => strlen($request->getContent()),
            ]);
        }

        // Always return 200 so Paystack does not retry indefinitely
        return response()->json(['status' => 'ok'], 200);
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\FounderSetupInviteMail;
use App\Models\Founder;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Models\Signature;
use App\Services\BoldSignService;
use App\Support\FounderAgreement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;

class OnboardingController extends Controller
{
    public function __construct(private BoldSignService $boldSign) {}

    public function continueFromInvite(Request $request): mixed
    {
        $token = $request->query('token');
        $invite = is_string($token) ? Cache::get('pia_agreement_invite_'.$token) : null;

        if (! is_array($invite) || empty($invite['payment_id'])) {
            return redirect()->route('assessment')
                ->with('error', 'This agreement link is invalid or has expired. Please contact Pinpoint for a new link.');
        }

        $payment = Payment::query()->find($invite['payment_id']);
        if (! $payment || $payment->status !== 'paid') {
            return redirect()->route('assessment')
                ->with('error', 'Your payment could not be confirmed. Please contact Pinpoint.');
        }

        $request->session()->put('payment_id', $payment->id);
        if (! empty($invite['pia_application_id'])) {
            $request->session()->put('pia_application_id', $invite['pia_application_id']);
        }
        if ($payment->diagnostic_session_id) {
            $request->session()->put('diagnostic_session_id', $payment->diagnostic_session_id);
        }

        return redirect()->route('onboarding.sign');
    }

    public function sign(Request $request): mixed
    {
        $paymentId = $request->session()->get('payment_id');

        if (! $paymentId) {
            return redirect()->route('checkout.index')
                ->with('error', 'Please complete payment first.');
        }

        $payment = Payment::with(['signature', 'diagnosticSession'])->find($paymentId);

        if (! $payment) {
            return redirect()->route('checkout.index')
                ->with('error', 'Please complete payment first.');
        }

        // Already signed — go straight to dashboard
        if ($payment->signature && $payment->signature->isSigned()) {
            return redirect()->route('founder.dashboard');
        }

        // Declined — reset so the founder can start fresh
        if ($payment->signature && $payment->signature->status === 'declined') {
            $payment->signature->update([
                'status' => 'pending',
                'boldsign_document_id' => null,
                'embed_url' => null,
                'embed_url_expires_at' => null,
                'details_confirmed' => false,
            ]);

            return redirect()->route('onboarding.sign')
                ->with('info', 'You declined the previous agreement. Please review your details and sign to proceed with your assessment.');
        }

        $tierLabel = $payment->tier_label;

        // Existing document with confirmed details — show iframe
        if ($payment->signature && $payment->signature->details_confirmed && $payment->signature->boldsign_document_id) {
            $request->session()->put('signature_id', $payment->signature->id);

            try {
                $embedResult = $this->resolveEmbedUrl($payment->signature);
            } catch (\RuntimeException $e) {
                if (str_contains($e->getMessage(), 'already been completed') || str_contains($e->getMessage(), 'already completed')) {
                    $payment->signature->update(['status' => 'signed', 'signed_at' => now()]);

                    return redirect()->route('founder.setup');
                }
                throw $e;
            }

            return Inertia::render('Onboarding/Sign', [
                'embed_url' => $embedResult,
                'signer_email' => $payment->signature->signer_email,
                'tier_label' => $tierLabel,
                'document_id' => $payment->signature->boldsign_document_id,
            ]);
        }

        // Resolve known founder & company details from DiagnosticSession or PIA application
        [$knownName, $knownCompany] = $this->resolveKnownFounderDetails($request, $payment);

        // The Order Form (Schedule 2) needs RC number, position and jurisdictions,
        // which we never hold up front — so details are always confirmed before signing.

        // Fallback when details are incomplete — show pre-filled confirmation form
        return Inertia::render('Onboarding/ConfirmDetails', [
            'email' => $payment->customer_email,
            'tier_label' => $tierLabel,
            'default_full_name' => $knownName,
            'default_company_name' => $knownCompany,
            'default_country' => $payment->diagnosticSession?->country ?? '',
            'info' => session('info'),
        ]);
    }

    public function confirmDetails(Request $request): mixed
    {
        $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
            'company_name' => ['required', 'string', 'min:2', 'max:150'],
            'rc_number' => ['required', 'string', 'min:3', 'max:50'],
            'position' => ['required', 'string', 'min:2', 'max:100'],
            'country' => ['required', 'string', 'min:2', 'max:100'],
            'jurisdictions' => ['required', 'string', 'min:2', 'max:255'],
            'authority_confirmed' => ['accepted'],
        ], [
            'authority_confirmed.accepted' => 'Please confirm that you are authorized to bind the company.',
        ]);

        $paymentId = $request->session()->get('payment_id');
        $payment = Payment::with('signature')->find($paymentId);

        if (! $payment) {
            return redirect()->route('checkout.index')
                ->with('error', 'Please complete payment first.');
        }

        return $this->prepareSignatureAndRender(
            $request,
            $payment,
            trim((string) $request->full_name),
            trim((string) $request->company_name),
            [
                'rc_number' => trim((string) $request->rc_number),
                'position' => trim((string) $request->position),
                'country' => trim((string) $request->country),
                'jurisdictions' => trim((string) $request->jurisdictions),
            ],
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveKnownFounderDetails(Request $request, Payment $payment): array
    {
        $name = trim((string) ($payment->diagnosticSession?->name ?? ''));
        $company = trim((string) ($payment->diagnosticSession?->company_name ?? ''));

        if ($name === '' || $company === '') {
            $piaId = $request->session()->get('pia_application_id');
            $pia = $piaId
                ? PiaApplication::query()->find($piaId)
                : PiaApplication::query()
                    ->whereRaw('LOWER(email) = ?', [strtolower((string) $payment->customer_email)])
                    ->latest('id')
                    ->first();

            if ($pia) {
                $name = $name !== '' ? $name : trim((string) $pia->name);
                $company = $company !== '' ? $company : trim((string) $pia->company);
            }
        }

        return [$name, $company];
    }

    private function prepareSignatureAndRender(Request $request, Payment $payment, string $fullName, string $company, array $order): mixed
    {
        $email = $payment->customer_email;
        $tierLabel = $payment->tier_label;
        $agreementTier = FounderAgreement::tierName($payment->tier);
        $symbol = $payment->currency === 'NGN' ? '₦' : 'US$';

        $result = $this->boldSign->createDocumentFromTemplate([
            'email' => $email,
            'name' => $fullName,
            'founder_name' => $fullName,
            'company_name' => $company,
            'tier_selected' => $agreementTier,
            'rc_number' => $order['rc_number'],
            'country' => $order['country'],
            'authorized_position' => $order['position'],
            'jurisdictions' => $order['jurisdictions'],
            'fee' => $symbol.number_format($payment->total_amount, 2).' '.($payment->currency ?: 'USD'),
            'date' => now()->format('d M Y'),
        ]);

        $embedResult = $this->boldSign->getEmbeddedSignUrl($result['document_id'], $email);

        $signature = $payment->signature ?? new Signature(['payment_id' => $payment->id]);

        $signature->fill([
            'payment_id' => $payment->id,
            'diagnostic_session_id' => $payment->diagnostic_session_id,
            'boldsign_document_id' => $result['document_id'],
            'boldsign_template_id' => config('services.boldsign.template_id'),
            'status' => 'sent',
            'signer_email' => $email,
            'signer_name' => $fullName,
            'signer_full_name' => $fullName,
            'signer_company_name' => $company,
            'details_confirmed' => true,
            'rc_number' => $order['rc_number'],
            'signer_position' => $order['position'],
            'country' => $order['country'],
            'jurisdictions' => $order['jurisdictions'],
            'agreement_version' => FounderAgreement::version(),
            'accepted_ip' => $request->ip(),
            'accepted_user_agent' => substr((string) $request->userAgent(), 0, 500),
            'embed_url' => $embedResult['url'],
            'embed_url_expires_at' => $embedResult['expires_at'],
            'metadata' => [
                'tier' => $payment->tier,
                'amount' => $payment->total_amount,
                'company_name' => $company,
            ],
        ])->save();

        $signature->log('document_created', ['document_id' => $result['document_id']]);
        $signature->log('embed_url_generated');

        $request->session()->put('signature_id', $signature->id);
        $request->session()->put('signer_full_name', $fullName);
        $request->session()->put('signer_company_name', $company);

        return Inertia::render('Onboarding/Sign', [
            'embed_url' => $embedResult['url'],
            'signer_email' => $email,
            'tier_label' => $tierLabel,
            'document_id' => $result['document_id'],
        ]);
    }

    public function complete(Request $request): mixed
    {
        $signature = null;
        $signatureId = $request->session()->get('signature_id');

        if ($signatureId) {
            $signature = Signature::query()->find($signatureId);
        }

        if (! $signature && $request->session()->has('payment_id')) {
            $payment = Payment::query()->with('signature')->find($request->session()->get('payment_id'));
            $signature = $payment?->signature;

            if ($signature) {
                $request->session()->put('signature_id', $signature->id);
            }
        }

        if (! $signature) {
            return redirect()->route('onboarding.sign');
        }

        // Webhooks are the primary path. This lightweight, throttled provider check
        // keeps a founder moving if a local tunnel or webhook delivery is interrupted.
        if (! $signature->isSigned() && Cache::add("boldsign_status_check_{$signature->id}", true, now()->addSeconds(10))) {
            $this->boldSign->reconcileDocumentStatus($signature);
        }

        $signature->refresh();

        // Once BoldSign confirms, skip the celebration page and continue the flow.
        if ($signature->isSigned()) {
            $founder = Founder::query()->where('email', $signature->signer_email)->first();

            if ($founder?->hasSetupAccount()) {
                return redirect()->route('founder.login');
            }

            $setupToken = Cache::get('founder_setup_token_'.$signature->signer_email);
            if (! $setupToken) {
                $setupToken = Str::random(64);
                Cache::put(
                    'founder_setup_token_'.$signature->signer_email,
                    $setupToken,
                    now()->addHours(48)
                );
            }

            return redirect()->route('founder.setup', [
                'token' => $setupToken,
                'email' => $signature->signer_email,
            ]);
        }

        return Inertia::render('Onboarding/Verifying', [
            'signature_verified' => false,
            'signer_email' => $signature->signer_email,
        ]);
    }

    public function resendInvite(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $signature = Signature::query()->where('signer_email', $request->input('email'))
            ->where('status', 'signed')
            ->latest()
            ->first();

        if (! $signature) {
            // Try session fallback
            $signatureId = $request->session()->get('signature_id');
            $signature = $signatureId ? Signature::query()->find($signatureId) : null;

            if (! $signature && $request->session()->has('payment_id')) {
                $payment = Payment::query()->with('signature')->find($request->session()->get('payment_id'));
                $signature = $payment?->signature;
            }
        }

        if (! $signature || ! $signature->isSigned()) {
            return response()->json(['message' => 'Signature not found or not yet complete.'], 422);
        }

        $setupToken = Str::random(64);
        Cache::put(
            'founder_setup_token_'.$signature->signer_email,
            $setupToken,
            now()->addHours(48)
        );

        $setupUrl = route('founder.setup').'?token='.$setupToken.'&email='.urlencode($signature->signer_email);

        Mail::to($signature->signer_email)
            ->queue(new FounderSetupInviteMail($signature->signer_email, $setupUrl));

        return response()->json(['message' => 'Invite resent.']);
    }

    public function webhook(Request $request): JsonResponse
    {
        $this->boldSign->handleWebhook($request);

        return response()->json(['status' => 'ok'], 200);
    }

    // Returns a valid embed URL string, refreshing if expired or missing.
    private function resolveEmbedUrl(Signature $signature): string
    {
        if ($signature->isEmbedUrlValid()) {
            return $signature->embed_url;
        }

        $embedResult = $this->boldSign->getEmbeddedSignUrl(
            $signature->boldsign_document_id,
            $signature->signer_email,
        );

        $signature->update([
            'embed_url' => $embedResult['url'],
            'embed_url_expires_at' => $embedResult['expires_at'],
        ]);

        $signature->log('embed_url_refreshed');

        return $embedResult['url'];
    }
}

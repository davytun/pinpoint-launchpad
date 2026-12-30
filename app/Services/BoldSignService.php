<?php

namespace App\Services;

use App\Mail\SignatureAdminNotificationMail;
use App\Mail\SignatureCompleteMail;
use App\Models\Payment;
use App\Models\Signature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BoldSignService
{
    private string $baseUrl;

    private string $apiKey;

    private string $templateId;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.boldsign.base_url'), '/');
        $this->apiKey = config('services.boldsign.api_key');
        $this->templateId = config('services.boldsign.template_id');
    }

    public function createDocumentFromTemplate(array $data): array
    {
        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post("{$this->baseUrl}/v1/template/send?templateId={$this->templateId}", [
            'title' => "Pinpoint Founder Services Agreement — {$data['company_name']}",
            'message' => 'Please review and sign the Pinpoint Founder Services Agreement and Order Form to begin your Pinpoint Investment Assessment.',
            'roles' => [
                [
                    'roleIndex' => 1,
                    'signerName' => $data['name'],
                    'signerEmail' => $data['email'],
                    'signerType' => 'Signer',
                    // Ids must match FounderAgreement::FIELDS (Schedule 2 Order Form).
                    'existingFormFields' => [
                        ['id' => 'client_name',          'value' => $data['company_name'],        'isReadOnly' => true],
                        ['id' => 'rc_number',            'value' => $data['rc_number'],           'isReadOnly' => true],
                        ['id' => 'country',              'value' => $data['country'],             'isReadOnly' => true],
                        ['id' => 'authorized_user',      'value' => $data['founder_name'],        'isReadOnly' => true],
                        ['id' => 'authorized_position',  'value' => $data['authorized_position'], 'isReadOnly' => true],
                        ['id' => 'tier_selected',        'value' => $data['tier_selected'],       'isReadOnly' => true],
                        ['id' => 'jurisdictions',        'value' => $data['jurisdictions'],       'isReadOnly' => true],
                        ['id' => 'fee',                  'value' => $data['fee'],                 'isReadOnly' => true],
                        ['id' => 'date',                 'value' => $data['date'],                'isReadOnly' => true],
                        ['id' => 'paid_by_name',         'value' => $data['company_name'],        'isReadOnly' => true],
                        ['id' => 'signer_name',          'value' => $data['founder_name'],        'isReadOnly' => true],
                        ['id' => 'signer_position',      'value' => $data['authorized_position'], 'isReadOnly' => true],
                        ['id' => 'signer_date',          'value' => $data['date'],                'isReadOnly' => true],
                    ],
                ],
            ],
            'enableSigningOrder' => false,
            'reminderSettings' => [
                'enableAutoReminder' => true,
                'reminderDays' => 2,
                'reminderCount' => 3,
            ],
        ]);

        if (! $response->successful()) {
            Log::error('BoldSign createDocumentFromTemplate failed', [
                'status' => $response->status(),
                'body' => $response->body(),
                'email' => $data['email'],
            ]);
            throw new \RuntimeException('BoldSign API error: '.$response->body());
        }

        return [
            'document_id' => $response->json('documentId'),
            'status' => 'sent',
        ];
    }

    // Returns ['url' => string, 'expires_at' => Carbon] — BoldSign URLs are valid ~30 min.
    public function getEmbeddedSignUrl(string $documentId, string $signerEmail): array
    {
        $response = Http::withHeaders([
            'X-API-KEY' => $this->apiKey,
            'Accept' => 'application/json',
        ])->get("{$this->baseUrl}/v1/document/getEmbeddedSignLink", [
            'documentId' => $documentId,
            'signerEmail' => $signerEmail,
            'redirectUrl' => route('onboarding.complete'),
        ]);

        if (! $response->successful()) {
            Log::error('BoldSign getEmbeddedSignUrl failed', [
                'status' => $response->status(),
                'body' => $response->body(),
                'documentId' => $documentId,
            ]);
            throw new \RuntimeException('BoldSign embed URL error: '.$response->body());
        }

        return [
            'url' => $response->json('signLink'),
            'expires_at' => now()->addMinutes(30),
        ];
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $secret = config('services.boldsign.webhook_secret');

        // No secret = reject everything — never allow unsigned webhooks
        if (empty($secret)) {
            Log::critical('BOLDSIGN_WEBHOOK_SECRET is not configured. All webhooks will be rejected. Set this value immediately.', [
                'ip' => $request->ip(),
            ]);

            return false;
        }

        // BoldSign header format: "t=<timestamp>, s0=<hmac_hex>"
        // HMAC is computed over "<timestamp>.<raw_body>"
        $header = $request->header('X-BoldSign-Signature') ?? '';

        if (empty($header)) {
            Log::warning('BoldSign webhook missing signature header', ['ip' => $request->ip()]);

            return false;
        }

        $timestamp = null;
        $signature = null;

        foreach (explode(',', $header) as $part) {
            $parts = explode('=', trim($part), 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$key, $value] = array_map('trim', $parts);
            if ($key === 't') {
                $timestamp = $value;
            }
            if ($key === 's0') {
                $signature = $value;
            }
        }

        if (! $timestamp || ! $signature) {
            Log::warning('BoldSign webhook: could not parse signature header', ['header' => $header]);

            return false;
        }

        $payload = $request->getContent();
        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        return hash_equals($expected, $signature);
    }

    public function handleWebhook(Request $request): void
    {
        $payload = json_decode($request->getContent(), true) ?? [];
        $eventType = $payload['event']['eventType'] ?? ($payload['event'] ?? 'unknown');
        $documentId = $payload['data']['documentId'] ?? null;

        Log::info('BoldSign webhook received', [
            'eventType' => $eventType,
            'documentId' => $documentId,
            'ip' => $request->ip(),
            'timestamp' => now()->toISOString(),
        ]);

        if (! $this->verifyWebhookSignature($request)) {
            abort(400, 'Invalid webhook signature.');
        }

        match ($eventType) {
            // This agreement has one signer. Signed arrives before BoldSign generates the final PDF.
            'Signed' => $this->handleDocumentSigned($payload, downloadFinalPdf: false),
            'Completed' => $this->handleDocumentSigned($payload, downloadFinalPdf: true),
            'Declined' => $this->handleDocumentDeclined($payload),
            'Revoked' => $this->handleDocumentRevoked($payload),
            default => Log::info('BoldSign unhandled event', ['eventType' => $eventType]),
        };
    }

    /** Where the "simulate signed agreement" test button may run. Never production. */
    public static function canSimulate(): bool
    {
        return app()->environment('local', 'staging', 'testing');
    }

    /**
     * Test helper: runs the same code a real BoldSign "Signed" webhook runs, so the
     * founder gets the setup email without signing in BoldSign. Not available in production.
     */
    public function simulateSigned(Signature $signature): void
    {
        abort_unless(self::canSimulate() && filled($signature->boldsign_document_id), 403);

        $this->handleDocumentSigned(['data' => ['documentId' => $signature->boldsign_document_id]], downloadFinalPdf: false);
    }

    public function downloadSignedDocument(string $documentId): ?string
    {
        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
            ])->get("{$this->baseUrl}/v1/document/download", [
                'documentId' => $documentId,
            ]);

            if ($response->successful()) {
                // Provider document IDs are external input. A digest keeps the
                // storage filename deterministic without allowing path segments.
                $path = 'signatures/fsa_'.hash('sha256', $documentId).'.pdf';
                Storage::disk('local')->put($path, $response->body());

                return $path;
            }

            Log::warning('BoldSign downloadSignedDocument: non-200 response', [
                'status' => $response->status(),
                'documentId' => $documentId,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to download signed PDF', [
                'documentId' => $documentId,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Recover safely when a provider webhook is delayed or missed.
     * The signing provider remains the source of truth; this never trusts the browser.
     */
    public function reconcileDocumentStatus(Signature $signature): bool
    {
        if ($signature->isSigned() || ! $signature->boldsign_document_id) {
            return $signature->isSigned();
        }

        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $this->apiKey,
                'Accept' => 'application/json',
            ])->get("{$this->baseUrl}/v1/document/properties", [
                'documentId' => $signature->boldsign_document_id,
            ]);

            if (! $response->successful()) {
                Log::warning('BoldSign document-status check failed', [
                    'documentId' => $signature->boldsign_document_id,
                    'status' => $response->status(),
                ]);

                return false;
            }

            $status = strtolower((string) $response->json('status'));
            if ($status !== 'completed') {
                return false;
            }

            $this->handleDocumentSigned([
                'data' => ['documentId' => $signature->boldsign_document_id],
            ], downloadFinalPdf: true);

            return true;
        } catch (\Throwable $exception) {
            Log::warning('BoldSign document-status check failed', [
                'documentId' => $signature->boldsign_document_id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function handleDocumentSigned(array $payload, bool $downloadFinalPdf): void
    {
        $documentId = $payload['data']['documentId'] ?? null;

        $eventType = $downloadFinalPdf ? 'Completed' : 'Signed';

        if (! $documentId) {
            Log::warning('BoldSign signing event missing documentId', ['payload' => $payload]);

            return;
        }

        $signature = Signature::query()->where('boldsign_document_id', $documentId)->first();

        if (! $signature) {
            Log::warning('BoldSign signing event: no Signature record found', ['documentId' => $documentId]);

            return;
        }

        $signature->log('webhook_received', ['eventType' => $eventType]);

        // Idempotency — webhook may fire more than once
        $justSigned = ! $signature->isSigned();
        if ($justSigned) {
            $signature->update([
                'status' => 'signed',
                'signed_at' => now(),
            ]);

            $signature->log('signed');
        }

        $pdfPath = $signature->signed_pdf_path;
        if ($downloadFinalPdf && ! $pdfPath) {
            $pdfPath = $this->downloadSignedDocument($documentId);
            if ($pdfPath) {
                $signature->update(['signed_pdf_path' => $pdfPath]);
                $signature->log('pdf_downloaded', ['path' => $pdfPath]);
            }
        }

        // A later completion event may provide the final PDF, but must not resend setup emails.
        if (! $justSigned) {
            return;
        }

        $tierLabel = Payment::getTierLabel($signature->metadata['tier'] ?? 'foundation');

        // Generate a one-time setup token so the founder can create their dashboard account.
        // The token is validated in FounderAuthController::showSetup() and setup().
        $setupToken = Str::random(64);
        Cache::put(
            'founder_setup_token_'.$signature->signer_email,
            $setupToken,
            now()->addHours(48)
        );

        $setupUrl = route('founder.setup').'?token='.$setupToken.'&email='.urlencode($signature->signer_email);

        // Send consolidated signature completion email containing the setup link
        Mail::to($signature->signer_email)
            ->queue(new SignatureCompleteMail($signature, $tierLabel, $setupUrl));

        Mail::to(config('mail.admin_address'))
            ->queue(new SignatureAdminNotificationMail($signature, $tierLabel));

        Log::info('BoldSign document signed, PDF stored, consolidated setup email dispatched', [
            'documentId' => $documentId,
            'signer_email' => $signature->signer_email,
            'pdf_path' => $pdfPath,
        ]);
    }

    private function handleDocumentDeclined(array $payload): void
    {
        $documentId = $payload['data']['documentId'] ?? null;
        $signature = Signature::query()->where('boldsign_document_id', $documentId)->first();

        if ($signature) {
            $signature->update(['status' => 'declined']);
            $signature->log('webhook_received', ['eventType' => 'Declined']);
            Log::info('BoldSign document declined', ['documentId' => $documentId]);
        }
    }

    private function handleDocumentRevoked(array $payload): void
    {
        $documentId = $payload['data']['documentId'] ?? null;
        $signature = Signature::query()->where('boldsign_document_id', $documentId)->first();

        if ($signature) {
            $signature->update(['status' => 'revoked']);
            $signature->log('webhook_received', ['eventType' => 'Revoked']);
            Log::info('BoldSign document revoked', ['documentId' => $documentId]);
        }
    }
}

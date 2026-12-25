<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AssessmentApplicationUpdateMail;
use App\Mail\PiaAgreementInviteMail;
use App\Models\DiagnosticSession;
use App\Models\Payment;
use App\Models\PiaApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->value();

        $applications = $this->assessmentQuery()
            ->when(in_array($status, ['pending', 'contacted', 'replied', 'converted'], true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->through(fn (PiaApplication $application) => [
                'id' => $application->id,
                'name' => $application->name,
                'email' => $application->email,
                'company' => $application->company,
                'country' => $application->country,
                'stage' => $application->stage,
                'raise_target' => $application->raise_target,
                'message' => $application->message,
                'status' => $application->status,
                'selected_tier' => $application->selected_tier,
                'agreement_url' => $this->agreementUrlFor($application),
                'created_at' => $application->created_at->toIso8601String(),
            ]);

        $desk = str_starts_with($request->path(), 'admin/founder') ? 'founder' : 'platform';

        return Inertia::render('Admin/Assessments/Index', [
            'applications' => $applications,
            'activeStatus' => in_array($status, ['pending', 'contacted', 'replied', 'converted'], true) ? $status : 'all',
            'statusCounts' => [
                'all' => $this->assessmentQuery()->count(),
                'pending' => $this->assessmentQuery()->where('status', 'pending')->count(),
                'contacted' => $this->assessmentQuery()->where('status', 'contacted')->count(),
                'replied' => $this->assessmentQuery()->where('status', 'replied')->count(),
                'converted' => $this->assessmentQuery()->where('status', 'converted')->count(),
            ],
            'desk' => $desk,
        ]);
    }

    public function markInReview(PiaApplication $application): RedirectResponse
    {
        $this->ensureAssessment($application);

        if ($application->status === 'pending') {
            $application->update(['status' => 'contacted']);

            try {
                Mail::to($application->email)->send(
                    new AssessmentApplicationUpdateMail(
                        $application,
                        'in_review',
                        senderName: Auth::user()?->name,
                    )
                );
            } catch (\Throwable $e) {
                Log::error('Failed to send assessment in-review email', [
                    'application_id' => $application->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return back()->with('success', "{$application->company} is in review and the applicant has been emailed.");
    }

    public function markScopeSent(Request $request, PiaApplication $application): RedirectResponse
    {
        $this->ensureAssessment($application);

        if ($application->status === 'replied') {
            return back()->with('info', 'Scope and fee were already marked as sent.');
        }

        if ($application->status !== 'contacted') {
            return back()->with('error', 'Mark the application in review before sending scope and fee.');
        }

        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:5000'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'currency' => ['nullable', 'in:USD,NGN'],
            'attach_invoice' => ['nullable', 'boolean'],
        ]);

        $attachInvoice = $request->boolean('attach_invoice', true);
        $currency = $validated['currency'] ?? 'USD';
        $amount = isset($validated['amount'])
            ? (int) $validated['amount']
            : match ($application->stage) {
                'seed' => 1750,
                'growth' => 3500,
                default => 600,
            };

        $selectedTier = match ($application->stage) {
            'seed' => 'growth',
            'growth' => 'institutional',
            default => 'foundation',
        };

        try {
            Mail::to($application->email)->send(
                new AssessmentApplicationUpdateMail(
                    $application,
                    'scope_sent',
                    customSubject: $validated['subject'] ?? null,
                    customBody: $validated['body'] ?? null,
                    senderName: Auth::user()?->name,
                    invoiceAmount: $amount,
                    invoiceCurrency: $currency,
                    attachInvoice: $attachInvoice,
                )
            );
        } catch (\Throwable $e) {
            Log::error('Failed to send assessment scope-sent email', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not send email right now. Please check mail settings and try again.');
        }

        $application->update([
            'status' => 'replied',
            'selected_tier' => $application->selected_tier ?: $selectedTier,
        ]);

        return back()->with(
            'success',
            $attachInvoice
                ? "Scope, fee & PDF invoice sent to {$application->email} and {$application->company} marked as replied."
                : "Scope and fee email sent to {$application->email} and {$application->company} marked as replied."
        );
    }

    public function sendEmail(Request $request, PiaApplication $application): RedirectResponse
    {
        $this->ensureAssessment($application);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        try {
            Mail::to($application->email)->send(
                new AssessmentApplicationUpdateMail(
                    $application,
                    'scope_sent',
                    customSubject: $validated['subject'],
                    customBody: $validated['body'],
                    senderName: Auth::user()?->name,
                )
            );
        } catch (\Throwable $e) {
            Log::error('Failed to send assessment follow-up email', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not send email right now. Please check mail settings and try again.');
        }

        return back()->with('success', "Email sent to {$application->email}.");
    }

    public function confirmPaymentReceived(Request $request, PiaApplication $application): RedirectResponse
    {
        $this->ensureAssessment($application);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'in:NGN,USD'],
            'selected_tier' => ['required', 'in:foundation,growth,institutional'],
        ]);

        if ($application->status === 'converted') {
            return back()
                ->with('info', 'Payment was already confirmed for this assessment.')
                ->with('agreement_url', $this->agreementUrlFor($application));
        }

        if ($application->status !== 'replied') {
            return back()->with('error', 'Send scope and fee before confirming payment.');
        }

        $payment = DB::transaction(function () use ($application, $validated) {
            $diagnostic = DiagnosticSession::query()
                ->whereRaw('LOWER(email) = ?', [strtolower((string) $application->email)])
                ->latest('id')
                ->first();

            $reference = 'offline-pia-'.$application->id;

            $payment = Payment::query()->firstOrCreate(
                ['paystack_reference' => $reference],
                [
                    'user_id' => $diagnostic ? null : request()->user()?->id,
                    'diagnostic_session_id' => $diagnostic?->id,
                    'tier' => $validated['selected_tier'],
                    'tier_base_amount' => $validated['amount'],
                    'total_amount' => $validated['amount'],
                    'currency' => $validated['currency'],
                    'customer_email' => $application->email,
                ],
            );

            if ($payment->status !== 'paid') {
                $payment->status = 'paid';
                $payment->audit_status = 'pending';
                $payment->paid_at = now();
                $payment->save();
                $payment->log('offline_payment_recorded', [
                    'pia_application_id' => $application->id,
                    'source' => 'assessment_page',
                    'recorded_by' => request()->user()?->id,
                ]);
            }

            $application->update([
                'selected_tier' => $validated['selected_tier'],
                'status' => 'converted',
            ]);

            return $payment;
        });

        $agreementUrl = $this->issueAgreementInvite($application, $payment);
        $mailed = $this->sendAgreementInvite($application, $agreementUrl);

        return back()
            ->with(
                'success',
                $mailed
                    ? "Payment confirmed. PIA agreement link emailed to {$application->email}."
                    : "Payment confirmed. Email could not be sent — copy the agreement link and send it to {$application->email}."
            )
            ->with('agreement_url', $agreementUrl);
    }

    public function resendAgreement(PiaApplication $application): RedirectResponse
    {
        $this->ensureAssessment($application);

        if ($application->status !== 'converted') {
            return back()->with('error', 'Confirm payment before resending an agreement link.');
        }

        $payment = Payment::query()->where('paystack_reference', 'offline-pia-'.$application->id)->first();
        if (! $payment) {
            return back()->with('error', 'No payment record found for this assessment.');
        }

        $agreementUrl = $this->issueAgreementInvite($application, $payment);
        $mailed = $this->sendAgreementInvite($application, $agreementUrl);

        return back()
            ->with(
                'success',
                $mailed
                    ? "Agreement link emailed again to {$application->email}."
                    : "Email could not be sent — copy the agreement link and send it to {$application->email}."
            )
            ->with('agreement_url', $agreementUrl);
    }

    private function issueAgreementInvite(PiaApplication $application, Payment $payment): string
    {
        $token = Str::random(64);

        Cache::put('pia_agreement_invite_'.$token, [
            'payment_id' => $payment->id,
            'pia_application_id' => $application->id,
        ], now()->addDays(7));

        Cache::put('pia_agreement_app_'.$application->id, $token, now()->addDays(7));

        return route('onboarding.continue', ['token' => $token]);
    }

    private function agreementUrlFor(PiaApplication $application): ?string
    {
        if ($application->status !== 'converted') {
            return null;
        }

        $token = Cache::get('pia_agreement_app_'.$application->id);
        if (! is_string($token) || $token === '') {
            return null;
        }

        return route('onboarding.continue', ['token' => $token]);
    }

    private function sendAgreementInvite(PiaApplication $application, string $agreementUrl): bool
    {
        try {
            Mail::to($application->email)->send(new PiaAgreementInviteMail($application->name, $agreementUrl));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    private function assessmentQuery()
    {
        return PiaApplication::query()->where('source', 'assessment_page');
    }

    private function ensureAssessment(PiaApplication $application): void
    {
        abort_unless($application->source === 'assessment_page', 404);
    }
}

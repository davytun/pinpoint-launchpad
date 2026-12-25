<?php

namespace App\Mail;

use App\Models\PiaApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AssessmentApplicationUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PiaApplication $application,
        public readonly string $stage = 'received',
        public readonly ?string $customSubject = null,
        public readonly ?string $customBody = null,
        public readonly ?string $senderName = null,
        public readonly ?int $invoiceAmount = null,
        public readonly string $invoiceCurrency = 'USD',
        public readonly bool $attachInvoice = false,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->customSubject ?: match ($this->stage) {
            'in_review' => "Your assessment application is in review — {$this->application->company}",
            'scope_sent' => "Assessment scope and fee — {$this->application->company}",
            default => "We received your assessment application — {$this->application->company}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $stageLabel = ucfirst((string) $this->application->stage);
        $feeLabel = match ($this->application->stage) {
            'concept' => '$600 (fixed fee)',
            'seed' => '$1,750 (fixed fee)',
            'growth' => '$3,500 for one market, plus $1,350 for each extra market (fixed fee)',
            default => 'to be confirmed (USD)',
        };

        $defaultBody = match ($this->stage) {
            'in_review' => "An analyst on our team has started reviewing your PARAGON Investment Assessment application for {$this->application->company} ({$stageLabel} stage, raising {$this->application->raise_target}).\n\nWe will follow up shortly with the confirmed scope, turnaround timeline, and fee details.",
            'scope_sent' => "Thank you for your interest in the PARAGON Investment Assessment for {$this->application->company} ({$stageLabel} stage, raising {$this->application->raise_target}).\n\nWe have reviewed your application. The fee for your stage is {$feeLabel}.\n\nSimply reply to this email if you have any questions or would like to confirm and move straight to onboarding.",
            default => "Thank you for applying for the PARAGON Investment Assessment for {$this->application->company}.\n\nWe have received your details ({$stageLabel} stage, raising {$this->application->raise_target}). A member of our team will review your application and be in touch within 48 hours.",
        };

        return new Content(
            view: 'emails.assessment.applicant-update',
            with: [
                'stage' => $this->stage,
                'applicant_name' => $this->application->name ?: 'there',
                'company' => $this->application->company,
                'stage_label' => $stageLabel,
                'raise_target' => $this->application->raise_target,
                'email_subject' => $this->envelope()->subject,
                'email_body' => $this->customBody ?: $defaultBody,
                'sender_name' => $this->senderName ?: 'The Pinpoint Team',
                'heading' => match ($this->stage) {
                    'in_review' => 'Your application is in review',
                    'scope_sent' => 'Your assessment scope & fee',
                    default => 'Application received',
                },
                'recipient_email' => $this->application->email,
            ],
        );
    }

    public function attachments(): array
    {
        if (! $this->attachInvoice) {
            return [];
        }

        $currency = strtoupper($this->invoiceCurrency) === 'NGN' ? 'NGN' : 'USD';
        $symbol = $currency === 'NGN' ? '₦' : '$';
        $amount = $this->invoiceAmount ?? match ($this->application->stage) {
            'seed' => 1750,
            'growth' => 3500,
            default => 600,
        };

        $stageName = match ($this->application->stage) {
            'seed' => 'Seed / Early Traction (Stage 02)',
            'growth' => 'Seed+ / Growth (Stage 03)',
            default => 'Concept / Pre-Seed (Stage 01)',
        };

        $stageDescription = match ($this->application->stage) {
            'seed' => 'All 37 criteria, 3 founder sessions, full data room review, 3 customer reference calls, and 60-minute investor simulation panel.',
            'growth' => 'Scoped growth-stage PARAGON investment readiness assessment and board-ready report.',
            default => '21 core criteria, 90-minute founder session, corporate docs/cap table/bank statement review, written report, and debrief.',
        };

        $invoiceNumber = sprintf('INV-PIA-%s-%04d', now()->format('Y'), $this->application->id);
        $dueDays = (int) config('services.invoice.due_days', 7);

        $pdf = Pdf::loadView('pdfs.assessment-invoice', [
            'invoice_number' => $invoiceNumber,
            'issue_date' => now()->format('d M Y'),
            'due_date' => now()->addDays($dueDays)->format('d M Y'),
            'applicant_name' => $this->application->name,
            'company' => $this->application->company,
            'email' => $this->application->email,
            'country' => $this->application->country,
            'stage_name' => $stageName,
            'stage_description' => $stageDescription,
            'currency' => $currency,
            'formatted_amount' => $symbol.number_format($amount, 2),
            'support_email' => config('mail.admin_address', config('mail.from.address')),
            'bank_name' => config('services.invoice.bank_name'),
            'account_name' => config('services.invoice.account_name'),
            'account_number' => config('services.invoice.account_number'),
            'routing_or_swift' => config('services.invoice.routing_or_swift'),
            'instructions' => config('services.invoice.instructions'),
        ]);

        return [
            Attachment::fromData(fn () => $pdf->output(), "{$invoiceNumber}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}

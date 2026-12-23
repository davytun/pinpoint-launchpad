<?php

namespace App\Mail;

use App\Models\DiagnosticSession;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SelfScanFounderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly DiagnosticSession $diagnosticSession,
        public readonly string $emailSubject,
        public readonly string $emailBody,
        public readonly ?string $senderName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.diagnostic.admin-outreach',
            with: [
                'founder_name' => $this->diagnosticSession->name ?: 'there',
                'company_name' => $this->diagnosticSession->company_name,
                'email_subject' => $this->emailSubject,
                'email_body' => $this->emailBody,
                'sender_name' => $this->senderName ?: 'The Pinpoint Team',
                'score' => $this->diagnosticSession->score,
                'score_band_label' => $this->diagnosticSession->getScoreBandLabel(),
                'report_url' => $this->diagnosticSession->continueUrl('result'),
                'recipient_email' => $this->diagnosticSession->email,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

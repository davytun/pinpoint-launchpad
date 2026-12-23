<?php

namespace App\Mail;

use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\PiaApplication;
use App\Models\Signature;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FounderSetupInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $email,
        public readonly string $setupUrl,
        public readonly ?string $name = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Set Up Your Pinpoint Dashboard',
        );
    }

    public function content(): Content
    {
        $resolvedName = trim((string) $this->name);

        if ($resolvedName === '') {
            $emailLower = strtolower($this->email);
            $resolvedName = trim((string) (
                Founder::query()->whereRaw('LOWER(email) = ?', [$emailLower])->value('full_name')
                ?: Signature::query()->whereRaw('LOWER(signer_email) = ?', [$emailLower])->latest('id')->value('signer_full_name')
                ?: Signature::query()->whereRaw('LOWER(signer_email) = ?', [$emailLower])->latest('id')->value('signer_name')
                ?: DiagnosticSession::query()->whereRaw('LOWER(email) = ?', [$emailLower])->latest('id')->value('name')
                ?: PiaApplication::query()->whereRaw('LOWER(email) = ?', [$emailLower])->latest('id')->value('name')
                ?: ''
            ));
        }

        return new Content(
            view: 'emails.founder.setup-invite',
            with: [
                'setupUrl' => $this->setupUrl,
                'email' => $this->email,
                'name' => $resolvedName !== '' ? $resolvedName : null,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

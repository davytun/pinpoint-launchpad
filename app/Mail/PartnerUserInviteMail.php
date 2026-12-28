<?php

namespace App\Mail;

use App\Models\PartnerUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PartnerUserInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PartnerUser $member,
        public readonly string $setPasswordUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Pinpoint partner portal account');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.partner.invite',
            with: [
                'name' => $this->member->name,
                'email' => $this->member->email,
                'firmName' => $this->member->firm?->name,
                'setPasswordUrl' => $this->setPasswordUrl,
            ],
        );
    }
}

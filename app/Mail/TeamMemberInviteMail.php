<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamMemberInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $member,
        public readonly string $temporaryPassword,
        public readonly string $invitedBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You've been added to the Pinpoint admin team");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.team.invite',
            with: [
                'name' => $this->member->name,
                'email' => $this->member->email,
                'temporaryPassword' => $this->temporaryPassword,
                'loginUrl' => route('admin.login'),
                'invitedBy' => $this->invitedBy,
            ],
        );
    }
}

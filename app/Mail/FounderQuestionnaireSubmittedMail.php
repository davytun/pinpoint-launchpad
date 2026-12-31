<?php

namespace App\Mail;

use App\Models\Founder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FounderQuestionnaireSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Founder $founder) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Assessment questions answered — '.$this->founder->company_name);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.questionnaire.submitted',
            with: [
                'founder_name' => $this->founder->full_name,
                'company_name' => $this->founder->company_name,
                'submitted_at' => $this->founder->questionnaire_submitted_at?->format('d M Y, H:i').' UTC',
                'review_url' => url('/admin/founder/founders/'.$this->founder->id.'/assessment'),
            ],
        );
    }
}

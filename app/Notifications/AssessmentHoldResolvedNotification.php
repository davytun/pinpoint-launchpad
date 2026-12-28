<?php

namespace App\Notifications;

use App\Models\Assessment;
use App\Models\AssessmentHoldDecision;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells superadmins how a red-flag hold was decided. Names no company and no flag detail.
 */
class AssessmentHoldResolvedNotification extends Notification
{
    use Queueable;

    public function __construct(public Assessment $assessment, public string $decision) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function outcome(): string
    {
        return match ($this->decision) {
            AssessmentHoldDecision::PROCEED => 'The hold was lifted: the report can proceed.',
            AssessmentHoldDecision::ASK_FOUNDER => 'The decision is to ask the founder for more information. The hold stays and a new round of decisions is needed after the answer.',
            default => 'The decision is to close the engagement.',
        };
    }

    private function url(): string
    {
        return route('admin.founders.assessment.show', $this->assessment->founder_id);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Red-flag hold decided')->line($this->outcome())->action('Open the assessment', $this->url());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['type' => 'assessment_hold_resolved', 'title' => 'Red-flag hold decided', 'body' => $this->outcome(), 'destination_url' => $this->url(), 'assessment_id' => $this->assessment->getKey()];
    }
}

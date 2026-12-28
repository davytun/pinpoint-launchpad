<?php

namespace App\Notifications;

use App\Models\AssessmentOverride;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Asks the other superadmins to approve or reject a rating change. Carries no rating detail beyond the link.
 */
class AssessmentOverrideRequestedNotification extends Notification
{
    use Queueable;

    public function __construct(public AssessmentOverride $override, public string $founderId) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function url(): string
    {
        return route('admin.founders.assessment.show', $this->founderId);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('A rating change needs your approval')
            ->line('A change to an assessment rating has been requested and needs a second superadmin to approve or reject it.')
            ->action('Review the request', $this->url());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'assessment_override_requested',
            'title' => 'Rating change needs approval',
            'body' => 'A change to an assessment rating is waiting for a second superadmin.',
            'destination_url' => $this->url(),
            'override_id' => $this->override->getKey(),
        ];
    }
}

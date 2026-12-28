<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an investor a founder shared an assessment report with them. Names no company and no rating.
 */
class ReportSharedNotification extends Notification
{
    use Queueable;

    public function __construct(public Report $report) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('An assessment report was shared with you')->line('A founder you expressed interest in shared their assessment report with you.')
            ->action('Open the report', route('investor.reports.show', $this->report->report_number));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'report_shared', 'title' => 'An assessment report was shared with you', 'body' => 'A founder shared their assessment report with you.',
            'destination_url' => route('investor.reports.show', $this->report->report_number),
        ];
    }
}

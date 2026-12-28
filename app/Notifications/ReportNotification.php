<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One notification for report events. Founder copies are neutral: they name no firm, rating or flag.
 * Kinds: sent_to_founder, correction_raised, finalised.
 */
class ReportNotification extends Notification
{
    use Queueable;

    public function __construct(public Report $report, public string $kind) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function copy(): array
    {
        return match ($this->kind) {
            'sent_to_founder' => ['Your assessment report is ready to review', 'Your draft report is ready. You have 5 business days to read it and point out any factual errors.'],
            'correction_raised' => ['A founder raised a report correction', "A correction was raised on {$this->report->report_number}."],
            default => ['Your assessment report is final', 'Your report is now final.'],
        };
    }

    private function url(object $notifiable): string
    {
        return $this->kind === 'correction_raised'
            ? route('admin.reports.show', $this->report->getKey())
            : route('founder.report.show');
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $line] = $this->copy();

        return (new MailMessage)->subject($subject)->line($line)->action('Open', $this->url($notifiable));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        [$title, $body] = $this->copy();

        return ['type' => 'report_'.$this->kind, 'title' => $title, 'body' => $body, 'destination_url' => $this->url($notifiable), 'report_id' => $this->report->getKey()];
    }
}

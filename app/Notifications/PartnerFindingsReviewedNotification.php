<?php

namespace App\Notifications;

use App\Models\PartnerWorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a firm that Pinpoint accepted its findings or returned them. Carries no client detail.
 */
class PartnerFindingsReviewedNotification extends Notification
{
    use Queueable;

    public function __construct(public PartnerWorkOrder $order, public bool $accepted) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function line(): string
    {
        return $this->accepted
            ? "Pinpoint accepted your findings for {$this->order->reference}."
            : "Pinpoint returned your findings for {$this->order->reference} for changes.";
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->accepted ? "Findings accepted: {$this->order->reference}" : "Findings returned: {$this->order->reference}")
            ->line($this->line())
            ->line('Sign in to the partner portal for details.')
            ->action('Open the portal', route('partner.dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->accepted ? 'partner_findings_accepted' : 'partner_findings_returned',
            'title' => $this->accepted ? 'Findings accepted' : 'Findings returned',
            'body' => $this->line(),
            'destination_url' => route('partner.work-orders.findings.index', $this->order->getKey()),
            'work_order_id' => $this->order->getKey(),
        ];
    }
}

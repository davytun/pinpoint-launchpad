<?php

namespace App\Notifications;

use App\Models\PartnerWorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a firm a Work Order is waiting. Deliberately carries no client details: those stay inside the portal.
 */
class PartnerWorkOrderIssuedNotification extends Notification
{
    use Queueable;

    public function __construct(public PartnerWorkOrder $order) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("New Work Order {$this->order->reference}")
            ->line("A new Work Order ({$this->order->reference}) is waiting for your response in the Pinpoint partner portal.")
            ->line('For data-protection reasons the details are only available after you sign in.')
            ->action('Open the portal', route('partner.dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'partner_work_order_issued',
            'title' => 'New Work Order',
            'body' => "Work Order {$this->order->reference} is waiting for your response.",
            'destination_url' => route('partner.work-orders.show', $this->order->getKey()),
            'work_order_id' => $this->order->getKey(),
        ];
    }
}

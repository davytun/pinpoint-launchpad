<?php

namespace App\Notifications;

use App\Models\PartnerClarification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells one side of the thread that the other wrote. Carries no message text or client detail.
 */
class PartnerClarificationNotification extends Notification
{
    use Queueable;

    public function __construct(public PartnerClarification $message, public bool $toStaff) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function line(): string
    {
        $order = $this->message->workOrder;
        $kind = $this->message->is_information_request ? 'an information request' : 'a message';

        return $this->toStaff
            ? ($order->firm?->name ?? 'A partner firm')." sent {$kind} on {$order->reference}."
            : "Pinpoint replied on {$order->reference}.";
    }

    private function url(): string
    {
        $id = $this->message->partner_work_order_id;

        return $this->toStaff ? route('admin.partner-work-orders.show', $id) : route('partner.work-orders.show', $id);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Work Order '.$this->message->workOrder->reference.': new message')
            ->line($this->line())
            ->line('Open the portal to read it.')
            ->action('Open', $this->url());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->toStaff ? 'partner_clarification_received' : 'partner_clarification_reply',
            'title' => $this->message->is_information_request && $this->toStaff ? 'Information request from a firm' : 'New message on a Work Order',
            'body' => $this->line(),
            'destination_url' => $this->url(),
            'work_order_id' => $this->message->partner_work_order_id,
        ];
    }
}

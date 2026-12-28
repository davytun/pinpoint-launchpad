<?php

namespace App\Notifications;

use App\Models\PartnerWorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells superadmins that a founder asked for a different firm than the related-party one proposed.
 */
class PartnerRelatedPartyResponseNotification extends Notification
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

    private function line(): string
    {
        $client = $this->order->founder?->company_name ?? 'A founder';

        return "{$client} asked for a different firm than {$this->order->firm?->name} on {$this->order->reference}. Cancel the order and issue it to another firm.";
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Founder asked for a different firm: {$this->order->reference}")
            ->line($this->line())
            ->action('Open the Work Order', route('admin.partner-work-orders.show', $this->order->getKey()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'partner_related_party_different_firm',
            'title' => 'Founder asked for a different firm',
            'body' => $this->line(),
            'destination_url' => route('admin.partner-work-orders.show', $this->order->getKey()),
            'work_order_id' => $this->order->getKey(),
        ];
    }
}

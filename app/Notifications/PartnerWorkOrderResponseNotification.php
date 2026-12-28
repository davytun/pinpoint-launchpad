<?php

namespace App\Notifications;

use App\Models\PartnerWorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells superadmins that a firm accepted or declined a Work Order.
 */
class PartnerWorkOrderResponseNotification extends Notification
{
    use Queueable;

    public function __construct(public PartnerWorkOrder $order, public string $outcome) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function line(): string
    {
        $firm = $this->order->firm?->name ?? 'A partner firm';
        $verb = $this->outcome === PartnerWorkOrder::STATUS_ACCEPTED ? 'accepted' : 'declined';

        return "{$firm} {$verb} Work Order {$this->order->reference}.";
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Work Order {$this->order->reference} {$this->outcome}")
            ->line($this->line());

        if ($this->outcome === PartnerWorkOrder::STATUS_DECLINED && $this->order->decline_reason) {
            $mail->line("Reason given: {$this->order->decline_reason}");
        }

        return $mail->action('Open Work Order', route('admin.partner-work-orders.show', $this->order->getKey()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'partner_work_order_'.$this->outcome,
            'title' => $this->outcome === PartnerWorkOrder::STATUS_ACCEPTED ? 'Work Order accepted' : 'Work Order declined',
            'body' => $this->line(),
            'destination_url' => route('admin.partner-work-orders.show', $this->order->getKey()),
            'work_order_id' => $this->order->getKey(),
        ];
    }
}

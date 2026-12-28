<?php

namespace App\Notifications;

use App\Models\PartnerWorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PartnerFindingsSubmittedNotification extends Notification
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
        return ($this->order->firm?->name ?? 'A partner firm')." submitted its findings for {$this->order->reference}. Review is needed.";
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Findings submitted: {$this->order->reference}")
            ->line($this->line())
            ->action('Review findings', route('admin.partner-work-orders.show', $this->order->getKey()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'partner_findings_submitted',
            'title' => 'Findings submitted',
            'body' => $this->line(),
            'destination_url' => route('admin.partner-work-orders.show', $this->order->getKey()),
            'work_order_id' => $this->order->getKey(),
        ];
    }
}

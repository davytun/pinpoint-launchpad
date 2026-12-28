<?php

namespace App\Notifications;

use App\Models\PartnerRedFlag;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Immediate alert to every superadmin (the COO and CCO) when a partner firm raises a red flag.
 * Always sent synchronously (never queued) so the alert cannot sit behind a stalled queue worker.
 */
class PartnerRedFlagNotification extends Notification
{
    use Queueable;

    public function __construct(public PartnerRedFlag $flag) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function headline(): string
    {
        $order = $this->flag->workOrder;
        $restricted = $this->flag->is_restricted ? 'RESTRICTED red flag' : 'Red flag';

        return "{$restricted} on {$order->reference} ({$order->founder?->company_name})";
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->flag->workOrder;

        return (new MailMessage)
            ->subject('RED FLAG: '.$order->reference)
            ->line($this->headline())
            ->line('Raised by '.($this->flag->raiser?->name ?? 'a partner user').' at '.($order->firm?->name ?? 'a partner firm').' on '.$this->flag->raised_at->utc()->format('d M Y, H:i').' UTC.')
            ->line($this->flag->is_restricted ? 'The firm marked this as restricted (fraud, sanctions or AML). Handle it through compliance only.' : 'The report is on hold until you decide how to proceed.')
            ->action('Open the Work Order', route('admin.partner-work-orders.show', $order->getKey()));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'partner_red_flag',
            'title' => $this->flag->is_restricted ? 'Restricted red flag raised' : 'Red flag raised',
            'body' => $this->headline().' at '.$this->flag->raised_at->utc()->format('H:i').' UTC.',
            'destination_url' => route('admin.partner-work-orders.show', $this->flag->partner_work_order_id),
            'work_order_id' => $this->flag->partner_work_order_id,
            'red_flag_id' => $this->flag->getKey(),
            'raised_at' => $this->flag->raised_at->toIso8601String(),
        ];
    }
}

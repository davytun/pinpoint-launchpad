<?php

namespace App\Notifications;

use App\Models\PartnerWorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a founder that the law firm on their legal review is related to Pinpoint. Information only.
 * The email itself names no firm: the details are shown after sign-in.
 */
class FounderRelatedPartyNotice extends Notification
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
            ->subject('A note about your legal review')
            ->line('Your assessment includes a review of legal documents by a law firm. The firm doing yours is related to Pinpoint, and we want you to know that.')
            ->line('You do not need to do anything. The details are on your dashboard.')
            ->action('Open your dashboard', route('founder.dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'founder_related_party_notice',
            'title' => 'A note about your legal review',
            'body' => 'The law firm reviewing your legal documents is related to Pinpoint. The details are on your dashboard.',
            'destination_url' => route('founder.dashboard'),
            'work_order_id' => $this->order->getKey(),
        ];
    }
}

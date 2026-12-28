<?php

namespace App\Notifications;

use App\Models\PartnerWorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a founder that a legal review firm related to Pinpoint is proposed, and that they can respond.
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
            ->subject('Action needed: a note about your legal review')
            ->line('Your assessment includes a review of legal documents by an independent law firm. We have a disclosure to share with you about the firm proposed, and you can choose how to proceed.')
            ->line('Please sign in to read it and respond. If we do not hear from you within three business days, we will go ahead as planned.')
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
            'body' => 'We have a disclosure about the law firm proposed for your assessment. You can respond on your dashboard.',
            'destination_url' => route('founder.dashboard'),
            'work_order_id' => $this->order->getKey(),
        ];
    }
}

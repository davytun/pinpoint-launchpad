<?php

namespace App\Services;

use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Notifications\FounderRelatedPartyNotice;
use App\Notifications\PartnerWorkOrderIssuedNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Work Orders go straight to the firm. When the firm is related to Pinpoint, the founder is told so, once per firm
 * (clause 7.3 of the Founder Services Agreement). It is information only: no answer, no hold, no wait.
 * Firms that are not related are never named to the founder.
 */
class RelatedPartyDisclosure
{
    public function disclose(PartnerWorkOrder $order): void
    {
        $toldAt = PartnerWorkOrder::query()
            ->where('founder_id', $order->founder_id)
            ->where('partner_firm_id', $order->partner_firm_id)
            ->whereKeyNot($order->getKey())
            ->whereNotNull('founder_notified_at')
            ->min('founder_notified_at');

        $order->update(['founder_notified_at' => $toldAt ?? now()]);

        if ($toldAt !== null) {
            return;
        }

        try {
            $order->loadMissing('founder');
            $order->founder?->notify(new FounderRelatedPartyNotice($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function notifyFirm(PartnerWorkOrder $order): void
    {
        $recipients = PartnerUser::where('partner_firm_id', $order->partner_firm_id)
            ->whereNull('removed_at')
            ->where(fn ($q) => $q->where('role', PartnerUser::ROLE_FIRM_ADMIN)->orWhere('is_supervising_lawyer', true))
            ->get();

        try {
            Notification::send($recipients, new PartnerWorkOrderIssuedNotification($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

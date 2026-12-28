<?php

namespace App\Services;

use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\FounderRelatedPartyNotice;
use App\Notifications\PartnerRelatedPartyResponseNotification;
use App\Notifications\PartnerWorkOrderIssuedNotification;
use App\Support\BusinessDays;
use Illuminate\Support\Facades\Notification;

/**
 * Work Orders for a firm related to Pinpoint are held while the founder is told the firm's name and the relationship.
 * The founder may carry on, or ask for a different firm. Silence for 3 business days means carry on.
 * Firms that are not related are never named to the founder.
 */
class RelatedPartyDisclosure
{
    public const WINDOW_BUSINESS_DAYS = 3;

    public const PROCEED = 'proceed';

    public const DIFFERENT_FIRM = 'different_firm';

    public function disclose(PartnerWorkOrder $order): void
    {
        $order->update([
            'founder_notified_at' => now(),
            'release_after' => BusinessDays::add(now(), self::WINDOW_BUSINESS_DAYS),
        ]);

        try {
            $order->loadMissing('founder');
            $order->founder?->notify(new FounderRelatedPartyNotice($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Records the founder's answer. Carrying on releases the order straight away.
     */
    public function respond(PartnerWorkOrder $order, string $response, ?string $note): void
    {
        $order->update([
            'founder_response' => $response,
            'founder_responded_at' => now(),
            'founder_response_note' => $note,
        ]);

        if ($response === self::PROCEED) {
            $this->release($order, 'founder_proceeded');

            return;
        }

        try {
            Notification::send(User::where('role', 'superadmin')->get(), new PartnerRelatedPartyResponseNotification($order->load('firm:id,name', 'founder:id,company_name')));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Releases a held order to the firm and tells the firm. $via records how it happened.
     */
    public function release(PartnerWorkOrder $order, string $via): bool
    {
        // Atomic: only the request that actually flips held -> issued notifies the firm, so concurrent loads cannot double-send.
        $flipped = PartnerWorkOrder::query()
            ->whereKey($order->getKey())
            ->where('status', PartnerWorkOrder::STATUS_HELD)
            ->update([
                'status' => PartnerWorkOrder::STATUS_ISSUED,
                'released_at' => now(),
                'issued_at' => now(),
                'released_via' => $via,
            ]);

        if ($flipped === 0) {
            return false;
        }

        $order->refresh();
        $this->notifyFirm($order);

        return true;
    }

    /**
     * Releases every held order whose window has passed without an answer. Orders where the founder asked for a
     * different firm are never released automatically.
     */
    public function releaseDue(): int
    {
        $due = PartnerWorkOrder::query()
            ->where('status', PartnerWorkOrder::STATUS_HELD)
            ->whereNull('founder_response')
            ->whereHas('firm', fn ($q) => $q->where('status', PartnerFirm::STATUS_ACTIVE))
            ->whereNotNull('release_after')
            ->where('release_after', '<=', now())
            ->get();

        $released = 0;

        foreach ($due as $order) {
            if ($this->release($order, 'window_elapsed')) {
                $released++;
            }
        }

        return $released;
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

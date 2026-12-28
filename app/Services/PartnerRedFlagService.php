<?php

namespace App\Services;

use App\Models\PartnerFinding;
use App\Models\PartnerRedFlag;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\PartnerRedFlagNotification;
use Illuminate\Support\Facades\Notification;

class PartnerRedFlagService
{
    /**
     * Records a red flag and alerts every superadmin straight away (email and in-app, sent now, not queued).
     * The flag is saved first, so a mail failure can never lose it; `alert_delivered` shows whether the email went out.
     */
    public function raise(
        PartnerWorkOrder $order,
        PartnerUser $by,
        string $summary,
        bool $restricted = false,
        ?PartnerFinding $finding = null,
        ?string $matterKey = null,
    ): PartnerRedFlag {
        $flag = PartnerRedFlag::create([
            'partner_work_order_id' => $order->getKey(),
            'partner_finding_id' => $finding?->getKey(),
            'matter_key' => $finding?->matter_key ?? $matterKey,
            'raised_by' => $by->getKey(),
            'raised_at' => now(),
            'summary' => $summary,
            'is_restricted' => $restricted,
            'status' => PartnerRedFlag::STATUS_OPEN,
        ]);

        $flag->setRelation('workOrder', $order->loadMissing('firm:id,name', 'founder:id,company_name'));
        $flag->setRelation('raiser', $by);

        $delivered = true;

        foreach (User::where('role', 'superadmin')->get() as $admin) {
            try {
                Notification::sendNow($admin, new PartnerRedFlagNotification($flag));
            } catch (\Throwable $e) {
                $delivered = false;
                report($e);
            }
        }

        $flag->update(['alert_delivered' => $delivered]);

        // Put the founder's assessment on hold. After the alert, so a failure here can never delay it.
        try {
            $assessments = app(AssessmentService::class);
            $assessments->recalculate($assessments->forFounder($order->founder));
        } catch (\Throwable $e) {
            report($e);
        }

        return $flag;
    }
}

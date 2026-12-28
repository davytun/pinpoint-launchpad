<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartnerDashboardController extends Controller
{
    /**
     * The partner landing page: the firm's Work Order inbox.
     */
    public function index(Request $request): Response
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        // A held order whose founder window has passed reaches the firm without waiting for the hourly job.
        app(\App\Services\RelatedPartyDisclosure::class)->releaseDue();

        return Inertia::render('Partner/Dashboard', [
            'firm' => ['name' => $user->firm->name],
            'work_orders' => PartnerWorkOrder::query()
                ->visibleToFirm($user->firm)
                ->with('founder:id,company_name')
                ->orderByRaw("case status when 'issued' then 0 when 'accepted' then 1 else 2 end")
                ->latest('issued_at')
                ->get()
                ->map(fn (PartnerWorkOrder $o) => $o->toFirmArray())
                ->values(),
        ]);
    }
}

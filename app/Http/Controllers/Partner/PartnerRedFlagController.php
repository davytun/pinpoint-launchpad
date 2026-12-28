<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Services\PartnerRedFlagService;
use App\Support\LegalMatters;
use App\Support\PartnerAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartnerRedFlagController extends Controller
{
    public function __construct(private readonly PartnerRedFlagService $redFlags) {}

    public function store(Request $request, string $workOrder): RedirectResponse
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        // Any user at the firm may raise a flag on any accepted order of the firm, even after findings are submitted.
        $order = PartnerWorkOrder::query()->visibleToFirm($user->firm)
            ->where('status', PartnerWorkOrder::STATUS_ACCEPTED)->whereKey($workOrder)->firstOrFail();

        $data = $request->validate([
            'summary' => ['required', 'string', 'min:10', 'max:1000'],
            'restricted' => ['nullable', 'boolean'],
            'matter_key' => ['nullable', 'string', Rule::in(collect(LegalMatters::forStage($order->stage))->pluck('key')->all())],
        ]);

        $flag = $this->redFlags->raise($order, $user, $data['summary'], (bool) ($data['restricted'] ?? false), null, $data['matter_key'] ?? null);

        PartnerAudit::record($request, 'partner.red_flag_raised', $user, $order, ['via' => 'button', 'restricted' => $flag->is_restricted]);

        return back()->with('success', 'Red flag raised. Pinpoint leadership has been alerted.');
    }
}

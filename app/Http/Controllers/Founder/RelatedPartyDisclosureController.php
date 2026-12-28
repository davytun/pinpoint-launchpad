<?php

namespace App\Http\Controllers\Founder;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Founder;
use App\Models\PartnerWorkOrder;
use App\Services\RelatedPartyDisclosure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RelatedPartyDisclosureController extends Controller
{
    public function respond(Request $request, string $order, RelatedPartyDisclosure $disclosure): RedirectResponse
    {
        /** @var Founder $founder */
        $founder = Auth::guard('founder')->user();

        // Only this founder's own held order, for a related-party firm they have been told about, and not yet answered.
        $workOrder = PartnerWorkOrder::query()
            ->where('founder_id', $founder->getKey())
            ->where('status', PartnerWorkOrder::STATUS_HELD)
            ->whereNotNull('founder_notified_at')
            ->whereNull('founder_response')
            ->whereKey($order)
            ->firstOrFail();

        $data = $request->validate([
            'response' => ['required', Rule::in([RelatedPartyDisclosure::PROCEED, RelatedPartyDisclosure::DIFFERENT_FIRM])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $disclosure->respond($workOrder, $data['response'], $data['note'] ?? null);

        AuditLog::create([
            'event' => 'founder.legal_review_disclosure_answered',
            'actor_type' => Founder::class,
            'actor_id' => (string) $founder->getKey(),
            'auditable_type' => PartnerWorkOrder::class,
            'auditable_id' => (string) $workOrder->getKey(),
            'metadata' => ['response' => $data['response']],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        return back()->with('success', $data['response'] === RelatedPartyDisclosure::PROCEED
            ? 'Thank you. The legal review will go ahead.'
            : 'Understood. We will arrange a different firm and update you.');
    }
}

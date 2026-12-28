<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerClarification;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Notifications\PartnerClarificationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class PartnerClarificationController extends Controller
{
    public function store(Request $request, PartnerWorkOrder $partnerWorkOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);
        abort_if($partnerWorkOrder->status === PartnerWorkOrder::STATUS_HELD, 409, 'The firm cannot see a held order yet.');

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'resolve_requests' => ['nullable', 'boolean'],
        ]);

        $message = $partnerWorkOrder->clarifications()->create([
            'author_type' => PartnerClarification::AUTHOR_STAFF,
            'staff_id' => $request->user()->getKey(),
            'body' => trim($data['body']),
        ]);

        $resolved = 0;
        if ($data['resolve_requests'] ?? false) {
            $resolved = $this->resolveOpen($partnerWorkOrder, $request);
        }

        PartnerFirmController::audit($request, 'admin.partner_clarification.replied', $partnerWorkOrder, ['reference' => $partnerWorkOrder->reference, 'resolved_requests' => $resolved]);

        $recipients = PartnerUser::where('partner_firm_id', $partnerWorkOrder->partner_firm_id)->whereNull('removed_at')->get();

        try {
            Notification::send($recipients, new PartnerClarificationNotification($message->load('workOrder.firm:id,name'), false));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', $resolved > 0 ? "Reply sent. {$resolved} information request(s) marked provided, so the firm's clock is running again." : 'Reply sent to the firm.');
    }

    public function resolve(Request $request, PartnerWorkOrder $partnerWorkOrder, string $clarification): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $row = $partnerWorkOrder->clarifications()->where('is_information_request', true)->whereKey($clarification)->firstOrFail();

        if ($row->resolved_at !== null) {
            return back()->withErrors(['general' => 'That request is already marked provided.']);
        }

        $row->update(['resolved_at' => now(), 'resolved_by' => $request->user()->getKey()]);

        PartnerFirmController::audit($request, 'admin.partner_clarification.resolved', $partnerWorkOrder, ['reference' => $partnerWorkOrder->reference]);

        return back()->with('success', "Marked provided. The firm's turnaround clock is running again.");
    }

    private function resolveOpen(PartnerWorkOrder $order, Request $request): int
    {
        return $order->clarifications()->where('is_information_request', true)->whereNull('resolved_at')
            ->update(['resolved_at' => now(), 'resolved_by' => $request->user()->getKey()]);
    }
}

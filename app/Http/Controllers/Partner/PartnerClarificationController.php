<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerClarification;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\PartnerClarificationNotification;
use App\Support\PartnerAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class PartnerClarificationController extends Controller
{
    public function store(Request $request, string $workOrder): RedirectResponse
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        $order = PartnerWorkOrder::query()->visibleToFirm($user->firm)->whereKey($workOrder)->firstOrFail();
        abort_unless($order->threadOpen(), 409, 'This Work Order is closed, so messages can no longer be sent.');

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'is_information_request' => ['nullable', 'boolean'],
        ]);

        // Only a running clock can be paused: an information request on an order not yet accepted is an ordinary message.
        $isRequest = (bool) ($data['is_information_request'] ?? false) && $order->status === PartnerWorkOrder::STATUS_ACCEPTED && $order->findings_submitted_at === null;

        $message = $order->clarifications()->create([
            'author_type' => PartnerClarification::AUTHOR_PARTNER,
            'partner_user_id' => $user->getKey(),
            'body' => trim($data['body']),
            'is_information_request' => $isRequest,
        ]);

        PartnerAudit::record($request, 'partner.clarification_sent', $user, $order, ['information_request' => $isRequest]);

        try {
            Notification::send(User::where('role', 'superadmin')->get(), new PartnerClarificationNotification($message->load('workOrder.firm:id,name'), true));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', $isRequest ? 'Sent. Your turnaround clock is paused until Pinpoint provides the information.' : 'Message sent to Pinpoint.');
    }
}

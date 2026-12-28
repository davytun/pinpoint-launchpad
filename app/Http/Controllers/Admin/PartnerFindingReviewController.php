<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Notifications\PartnerFindingsReviewedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class PartnerFindingReviewController extends Controller
{
    /**
     * Accepting the findings starts the 30-day document access window and locks the findings.
     */
    public function accept(Request $request, PartnerWorkOrder $partnerWorkOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        if ($partnerWorkOrder->reviewState() !== 'submitted') {
            return back()->withErrors(['general' => 'Only submitted findings can be accepted.']);
        }

        $partnerWorkOrder->update(['findings_accepted_at' => now(), 'findings_return_note' => null]);

        // The accepted ratings now count towards the founder's assessment scores.
        app(\App\Services\AssessmentService::class)->syncLegal($partnerWorkOrder->loadMissing('founder'));

        PartnerFirmController::audit($request, 'admin.partner_findings.accepted', $partnerWorkOrder, ['reference' => $partnerWorkOrder->reference]);
        $this->notifyFirm($partnerWorkOrder, true);

        return back()->with('success', 'Findings accepted. The firm keeps document access for 30 days.');
    }

    /**
     * Returning reopens the findings for the firm and withdraws every sign-off so each is signed again.
     */
    public function return(Request $request, PartnerWorkOrder $partnerWorkOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        if ($partnerWorkOrder->reviewState() !== 'submitted') {
            return back()->withErrors(['general' => 'Only submitted findings can be returned.']);
        }

        // The time Pinpoint spent reviewing is not the firm's: bank it so the clock does not count it.
        $reviewSeconds = max(0, (int) $partnerWorkOrder->findings_submitted_at->diffInSeconds(now(), true));

        $partnerWorkOrder->update(['clock_review_seconds' => $partnerWorkOrder->clock_review_seconds + $reviewSeconds, 'findings_submitted_at' => null, 'findings_submitted_by' => null, 'findings_return_note' => $data['note']]);
        $partnerWorkOrder->findings()->update(['signed_off_by' => null, 'signed_off_at' => null]);

        PartnerFirmController::audit($request, 'admin.partner_findings.returned', $partnerWorkOrder, ['reference' => $partnerWorkOrder->reference, 'note' => $data['note']]);
        $this->notifyFirm($partnerWorkOrder, false);

        return back()->with('success', 'Findings returned to the firm with your note.');
    }

    private function notifyFirm(PartnerWorkOrder $order, bool $accepted): void
    {
        $recipients = PartnerUser::where('partner_firm_id', $order->partner_firm_id)->whereNull('removed_at')
            ->where(fn ($q) => $q->where('role', PartnerUser::ROLE_FIRM_ADMIN)->orWhere('is_supervising_lawyer', true))->get();

        try {
            Notification::send($recipients, new PartnerFindingsReviewedNotification($order, $accepted));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

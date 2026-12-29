<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Support\LegalMatters;
use App\Notifications\PartnerWorkOrderResponseNotification;
use App\Support\PartnerAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class PartnerWorkOrderController extends Controller
{
    public function show(Request $request, string $workOrder): Response
    {
        $order = $this->resolve($request, $workOrder);

        return Inertia::render('Partner/WorkOrders/Show', [
            'order' => $order->load('founder:id,company_name', 'responder:id,name')->toFirmArray(),
            'documents' => $order->grantsDocumentAccess()
                ? $order->documents()->with('document')->get()
                    ->filter(fn ($row) => $row->document !== null)
                    ->map(fn ($row) => [
                        'id' => $row->id,
                        'name' => $row->document->original_filename,
                        'category' => $row->document->categoryLabel(),
                        'page_count' => $row->page_count,
                        'viewable' => $row->isViewable(),
                    ])->values()
                : [],
            // What the firm can judge the work by before accepting. Counts only: no file names, no contents.
            'matters' => collect(LegalMatters::forStage($order->stage))->map(fn (array $m) => ['name' => $m['name'], 'stage' => $m['stage']])->values(),
            'document_summary' => [
                'count' => $order->documents()->count(),
                'pages' => (int) $order->documents()->sum('page_count'),
            ],
            'memo' => $order->memoStatus(),
            'invoice' => [
                'status' => $order->invoice_status,
                'label' => PartnerWorkOrder::INVOICE_STATUSES[$order->invoice_status] ?? $order->invoice_status,
                'reference' => $order->invoice_reference,
                'updated_at' => $order->invoice_updated_at?->toIso8601String(),
            ],
            'thread' => $order->clarifications()->with('partnerUser:id,name')->oldest()->get()->map(fn ($m) => $m->toThreadArray(false))->values(),
            'thread_open' => $order->threadOpen(),
            'access_ends_at' => $order->accessEndsAt()?->toIso8601String(),
            'access_closed' => $order->status === PartnerWorkOrder::STATUS_ACCEPTED && ! $order->grantsDocumentAccess(),
            'can_respond' => $this->canRespond($request->user('partner')) && $order->isAwaitingResponse(),
        ]);
    }

    public function accept(Request $request, string $workOrder): RedirectResponse
    {
        $order = $this->resolveRespondable($request, $workOrder);

        $request->validate(['conflict_check' => ['accepted']], [
            'conflict_check.accepted' => 'Confirm that you have run your conflict check before accepting.',
        ]);

        $order->update([
            'status' => PartnerWorkOrder::STATUS_ACCEPTED,
            'responded_by' => $request->user('partner')->getKey(),
            'responded_at' => now(),
            'accepted_at' => now(),
            'conflict_confirmed_at' => now(),
        ]);

        PartnerAudit::record($request, 'partner.work_order_accepted', $request->user('partner'), $order, ['reference' => $order->reference]);
        $this->notifyStaff($order, PartnerWorkOrder::STATUS_ACCEPTED);

        return back()->with('success', 'Work Order accepted. Your turnaround clock has started.');
    }

    public function decline(Request $request, string $workOrder): RedirectResponse
    {
        $order = $this->resolveRespondable($request, $workOrder);

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $order->update([
            'status' => PartnerWorkOrder::STATUS_DECLINED,
            'responded_by' => $request->user('partner')->getKey(),
            'responded_at' => now(),
            'decline_reason' => $data['reason'],
        ]);

        PartnerAudit::record($request, 'partner.work_order_declined', $request->user('partner'), $order, ['reference' => $order->reference]);
        $this->notifyStaff($order, PartnerWorkOrder::STATUS_DECLINED);

        return back()->with('success', 'Work Order declined. Pinpoint has been told.');
    }

    /**
     * Always resolved through the signed-in firm: another firm's order, or a held one, is a plain 404.
     */
    private function resolve(Request $request, string $id): PartnerWorkOrder
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        return PartnerWorkOrder::query()->visibleToFirm($user->firm)->whereKey($id)->firstOrFail();
    }

    private function resolveRespondable(Request $request, string $id): PartnerWorkOrder
    {
        abort_unless($this->canRespond($request->user('partner')), 403);

        $order = $this->resolve($request, $id);
        abort_unless($order->isAwaitingResponse(), 409, 'This Work Order has already been answered or closed.');

        return $order;
    }

    /** Accepting commits the firm, so it is limited to firm admins and supervising lawyers. */
    private function canRespond(PartnerUser $user): bool
    {
        return $user->isFirmAdmin() || $user->is_supervising_lawyer;
    }

    private function notifyStaff(PartnerWorkOrder $order, string $outcome): void
    {
        try {
            Notification::send(User::where('role', 'superadmin')->get(), new PartnerWorkOrderResponseNotification($order->load('firm:id,name'), $outcome));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}

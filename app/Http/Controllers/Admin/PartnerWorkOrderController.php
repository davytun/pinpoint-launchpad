<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartnerWorkOrderRequest;
use App\Models\Founder;
use App\Models\FounderDocument;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Notifications\PartnerWorkOrderIssuedNotification;
use App\Services\RelatedPartyDisclosure;
use App\Support\LegalMatters;
use App\Support\TurnaroundClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PartnerWorkOrderController extends Controller
{
    public function __construct(private readonly RelatedPartyDisclosure $disclosure) {}

    public function index(Request $request): Response
    {
        $this->disclosure->releaseDue();

        $status = $request->query('status');

        $orders = PartnerWorkOrder::with(['firm:id,name', 'founder:id,company_name'])
            ->when(is_string($status) && $status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (PartnerWorkOrder $o) => $this->row($o));

        return Inertia::render('Admin/PartnerWorkOrders/Index', [
            'orders' => $orders,
            'status' => $status,
        ]);
    }

    public function create(Request $request): Response
    {
        $founders = Founder::query()
            ->whereNotNull('payment_id')
            ->whereNotNull('submission_completed_at')
            ->with('payment:id,tier')
            ->orderBy('company_name')
            ->get(['id', 'company_name', 'payment_id'])
            ->map(fn (Founder $f) => [
                'id' => $f->id,
                'company' => $f->company_name ?: 'Unnamed company',
                'stage' => PartnerWorkOrder::stageForTier($f->payment?->tier),
            ]);

        $firms = PartnerFirm::where('status', PartnerFirm::STATUS_ACTIVE)->orderBy('name')
            ->get(['id', 'name', 'is_related_party']);

        return Inertia::render('Admin/PartnerWorkOrders/Create', [
            'founders' => $founders,
            'firms' => $firms,
            'hours_guide' => PartnerWorkOrder::HOURS_GUIDE,
            'preselected_firm' => $request->query('firm'),
        ]);
    }

    public function store(PartnerWorkOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $firm = PartnerFirm::findOrFail($data['partner_firm_id']);

        // A related-party firm is not told about the client until the founder has been informed (released by an admin).
        $held = $firm->is_related_party;

        $order = PartnerWorkOrder::create([
            ...$data,
            'status' => $held ? PartnerWorkOrder::STATUS_HELD : PartnerWorkOrder::STATUS_ISSUED,
            'issued_by' => $request->user()->getKey(),
            'issued_at' => $held ? null : now(),
        ]);

        PartnerFirmController::audit($request, 'admin.partner_work_order.created', $order, [
            'reference' => $order->reference, 'firm' => $firm->name, 'held' => $held,
        ]);

        if ($held) {
            $this->disclosure->disclose($order);
        } else {
            $this->disclosure->notifyFirm($order);
        }

        return redirect()->route('admin.partner-work-orders.show', $order)->with(
            'success',
            $held
                ? "Work Order {$order->reference} created and held. {$firm->name} is a related party, so the founder has been told and has 3 business days to respond. The order goes to the firm when they do, or when the window passes."
                : "Work Order {$order->reference} issued to {$firm->name}.",
        );
    }

    public function show(PartnerWorkOrder $partnerWorkOrder): Response
    {
        $partnerWorkOrder->load(['firm:id,name,is_related_party', 'founder:id,company_name', 'issuer:id,name', 'responder:id,name', 'documents.document', 'findings.signer:id,name', 'findings.drafter:id,name', 'redFlags.raiser:id,name', 'clarifications.partnerUser:id,name', 'clarifications.staff:id,name']);

        $attachedIds = $partnerWorkOrder->documents->pluck('founder_document_id');
        $clientDocuments = FounderDocument::query()->where('founder_id', $partnerWorkOrder->founder_id)->latest()->get();

        return Inertia::render('Admin/PartnerWorkOrders/Show', [
            'order' => [
                ...$this->row($partnerWorkOrder),
                'scope' => $partnerWorkOrder->scope,
                'jurisdictions' => $partnerWorkOrder->jurisdictions,
                'hours_guide' => PartnerWorkOrder::HOURS_GUIDE[$partnerWorkOrder->stage] ?? null,
                'issued_by' => $partnerWorkOrder->issuer?->name,
                'is_related_party' => $partnerWorkOrder->firm?->is_related_party,
                'founder_notified_at' => $partnerWorkOrder->founder_notified_at?->format('d M Y, H:i'),
                'release_after' => $partnerWorkOrder->release_after?->format('d M Y'),
                'founder_response' => $partnerWorkOrder->founder_response,
                'founder_responded_at' => $partnerWorkOrder->founder_responded_at?->format('d M Y, H:i'),
                'founder_response_note' => $partnerWorkOrder->founder_response_note,
                'released_via' => $partnerWorkOrder->released_via,
                'responded_by' => $partnerWorkOrder->responder?->name,
                'responded_at' => $partnerWorkOrder->responded_at?->format('d M Y, H:i'),
                'conflict_confirmed_at' => $partnerWorkOrder->conflict_confirmed_at?->format('d M Y, H:i'),
                'decline_reason' => $partnerWorkOrder->decline_reason,
                'cancelled_at' => $partnerWorkOrder->cancelled_at?->format('d M Y, H:i'),
                'cancel_reason' => $partnerWorkOrder->cancel_reason,
                'is_open' => $partnerWorkOrder->isOpen(),
                'access_ends_at' => $partnerWorkOrder->accessEndsAt()?->format('d M Y'),
                'access_open' => $partnerWorkOrder->grantsDocumentAccess(),
                'review_state' => $partnerWorkOrder->reviewState(),
                'findings_return_note' => $partnerWorkOrder->findings_return_note,
                'findings_submitted_at' => $partnerWorkOrder->findings_submitted_at?->format('d M Y, H:i'),
                'findings_accepted_at' => $partnerWorkOrder->findings_accepted_at?->format('d M Y, H:i'),
            ],
            'clock' => TurnaroundClock::for($partnerWorkOrder),
            'memo' => $partnerWorkOrder->memoStatus(),
            'invoice' => [
                'status' => $partnerWorkOrder->invoice_status,
                'reference' => $partnerWorkOrder->invoice_reference,
                'updated_at' => $partnerWorkOrder->invoice_updated_at?->format('d M Y'),
                'options' => PartnerWorkOrder::INVOICE_STATUSES,
            ],
            'thread' => $partnerWorkOrder->clarifications->sortBy('created_at')->map(fn ($m) => $m->toThreadArray(true))->values(),
            'thread_open' => $partnerWorkOrder->status !== PartnerWorkOrder::STATUS_HELD,
            'findings' => collect(LegalMatters::forStage($partnerWorkOrder->stage))->map(function (array $matter) use ($partnerWorkOrder) {
                $f = $partnerWorkOrder->findings->firstWhere('matter_key', $matter['key']);

                return [
                    'name' => $matter['name'],
                    'dimension' => $matter['dimension'],
                    'rating' => $f?->rating,
                    'rating_label' => $f ? (LegalMatters::ratings()[$f->rating] ?? $f->rating) : null,
                    'finding' => $f?->finding,
                    'evidence' => $f?->evidence,
                    'drafted_by' => $f?->drafter?->name,
                    'signed_off_by' => $f?->signer?->name,
                    'signed_off_at' => $f?->signed_off_at?->format('d M Y, H:i'),
                ];
            })->values(),
            'red_flags' => $partnerWorkOrder->redFlags->sortByDesc('raised_at')->map(fn ($r) => [
                'id' => $r->id,
                'matter' => $r->matter_key ? (LegalMatters::find($r->matter_key)['name'] ?? null) : null,
                'summary' => $r->summary,
                'raised_by' => $r->raiser?->name,
                'raised_at' => $r->raised_at->utc()->format('d M Y, H:i:s').' UTC',
                'is_restricted' => $r->is_restricted,
                'alert_delivered' => $r->alert_delivered,
                'status' => $r->status,
            ])->values(),
            'attached_documents' => $partnerWorkOrder->documents->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->document?->original_filename ?? 'Deleted document',
                'category' => $row->document?->categoryLabel(),
                'size' => $row->document?->fileSizeForHumans(),
                'page_count' => $row->page_count,
                'status' => $row->preflight_status,
                'error' => $row->preflight_error,
                'has_firm_copy' => $row->firm_copy_path !== null,
            ])->values(),
            'available_documents' => $clientDocuments
                ->reject(fn ($d) => $attachedIds->contains($d->id))
                ->map(fn ($d) => [
                    'id' => $d->id,
                    'name' => $d->original_filename,
                    'category' => $d->categoryLabel(),
                    'size' => $d->fileSizeForHumans(),
                    'is_pdf' => $d->extension === 'pdf',
                ])->values(),
        ]);
    }

    public function release(Request $request, PartnerWorkOrder $partnerWorkOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        if ($partnerWorkOrder->status !== PartnerWorkOrder::STATUS_HELD) {
            return back()->withErrors(['general' => 'Only held Work Orders can be released.']);
        }

        if ($partnerWorkOrder->firm?->status !== PartnerFirm::STATUS_ACTIVE) {
            return back()->withErrors(['general' => 'This firm is suspended. Reactivate it, or cancel the order and issue it to another firm.']);
        }

        $override = $request->boolean('override');
        $needsOverride = $partnerWorkOrder->founder_response === RelatedPartyDisclosure::DIFFERENT_FIRM
            || ($partnerWorkOrder->founder_response === null && $partnerWorkOrder->release_after?->isFuture());

        if ($needsOverride && ! $override) {
            return back()->withErrors(['general' => $partnerWorkOrder->founder_response === RelatedPartyDisclosure::DIFFERENT_FIRM
                ? 'The founder asked for a different firm. Cancel this order and issue it to another firm, or release with override.'
                : 'The founder is still inside the 3 business day window. Wait for the answer, or release with override.']);
        }

        $this->disclosure->release($partnerWorkOrder, $needsOverride ? 'admin_override' : 'admin');

        PartnerFirmController::audit($request, 'admin.partner_work_order.released', $partnerWorkOrder, [
            'reference' => $partnerWorkOrder->reference, 'override' => $needsOverride, 'founder_response' => $partnerWorkOrder->founder_response,
        ]);

        return back()->with('success', 'Work Order released to the firm.');
    }

    public function updateInvoice(Request $request, PartnerWorkOrder $partnerWorkOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $data = $request->validate([
            'invoice_status' => ['required', Rule::in(array_keys(PartnerWorkOrder::INVOICE_STATUSES))],
            'invoice_reference' => ['nullable', 'string', 'max:60'],
        ]);

        $partnerWorkOrder->update([...$data, 'invoice_updated_at' => now()]);

        PartnerFirmController::audit($request, 'admin.partner_work_order.invoice_updated', $partnerWorkOrder, [
            'reference' => $partnerWorkOrder->reference, 'invoice_status' => $data['invoice_status'],
        ]);

        return back()->with('success', 'Invoice status updated. The firm can see it.');
    }

    public function cancel(Request $request, PartnerWorkOrder $partnerWorkOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        if (! $partnerWorkOrder->isOpen()) {
            return back()->withErrors(['general' => 'This Work Order is already closed.']);
        }

        $partnerWorkOrder->update([
            'status' => PartnerWorkOrder::STATUS_CANCELLED,
            'cancelled_by' => $request->user()->getKey(),
            'cancelled_at' => now(),
            'cancel_reason' => $data['reason'],
        ]);

        PartnerFirmController::audit($request, 'admin.partner_work_order.cancelled', $partnerWorkOrder, [
            'reference' => $partnerWorkOrder->reference, 'reason' => $data['reason'],
        ]);

        return back()->with('success', 'Work Order cancelled. The firm can no longer open it.');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(PartnerWorkOrder $o): array
    {
        return [
            'id' => $o->id,
            'reference' => $o->reference,
            'firm' => $o->firm?->name,
            'firm_id' => $o->partner_firm_id,
            'client' => $o->founder?->company_name ?? 'Unnamed company',
            'stage' => $o->stage,
            'stage_label' => $o->stageLabel(),
            'fee' => number_format($o->fee_amount).' '.$o->currency,
            'target_turnaround_days' => $o->target_turnaround_days,
            'status' => $o->status,
            'issued_at' => $o->issued_at?->format('d M Y'),
            'accepted_at' => $o->accepted_at?->format('d M Y'),
            'review_state' => $o->reviewState(),
        ];
    }
}

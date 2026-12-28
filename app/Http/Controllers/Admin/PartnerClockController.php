<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerFirm;
use App\Models\PartnerWorkOrder;
use App\Support\TurnaroundClock;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Turnaround clocks across every firm, most urgent first. Superadmin only.
 */
class PartnerClockController extends Controller
{
    private const URGENCY = ['overdue' => 0, 'due_soon' => 1, 'on_track' => 2, 'paused' => 3, 'submitted' => 4];

    public function index(Request $request): Response
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $firm = $request->query('firm');
        $state = $request->query('state');

        $rows = PartnerWorkOrder::query()
            ->where('status', PartnerWorkOrder::STATUS_ACCEPTED)
            ->when($firm, fn ($q, $v) => $q->where('partner_firm_id', $v))
            ->with(['firm:id,name', 'founder:id,company_name'])
            ->get()
            ->map(fn (PartnerWorkOrder $o) => [
                'id' => $o->id,
                'reference' => $o->reference,
                'firm' => $o->firm?->name,
                'client' => $o->founder?->company_name ?? 'Unnamed company',
                'stage_label' => $o->stageLabel(),
                'accepted_at' => $o->accepted_at?->format('d M Y'),
                'clock' => TurnaroundClock::for($o),
                'memo' => $o->memoStatus()['state'],
                'invoice' => PartnerWorkOrder::INVOICE_STATUSES[$o->invoice_status] ?? $o->invoice_status,
            ])
            ->filter(fn (array $r) => $r['clock'] !== null && (! $state || $r['clock']['state'] === $state))
            ->sortBy([
                fn ($a, $b) => self::URGENCY[$a['clock']['state']] <=> self::URGENCY[$b['clock']['state']],
                fn ($a, $b) => $a['clock']['days_remaining'] <=> $b['clock']['days_remaining'],
            ])
            ->values();

        return Inertia::render('Admin/PartnerClocks/Index', [
            'rows' => $rows,
            'firms' => PartnerFirm::orderBy('name')->get(['id', 'name']),
            'filters' => ['firm' => $firm, 'state' => $state],
        ]);
    }
}

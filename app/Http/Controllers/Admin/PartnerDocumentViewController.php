<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerDocumentView;
use App\Models\PartnerFirm;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The compliance view of who opened which client document and when. Superadmin only (the CCO).
 */
class PartnerDocumentViewController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $views = $this->query($request)->paginate(25)->withQueryString()->through(fn (PartnerDocumentView $v) => [
            'id' => $v->id,
            'viewed_at' => $v->viewed_at->format('d M Y, H:i:s'),
            'user' => $v->user_name,
            'firm' => $v->firm_name,
            'reference' => $v->reference,
            'client' => $v->client_name,
            'document' => $v->document_name,
            'ip_address' => $v->ip_address,
        ]);

        return Inertia::render('Admin/PartnerDocumentViews/Index', [
            'views' => $views,
            'firms' => PartnerFirm::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only(['firm', 'reference', 'user', 'from', 'to']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        PartnerFirmController::audit($request, 'admin.partner_document_views.exported', $request->user(), ['filters' => $request->only(['firm', 'reference', 'user', 'from', 'to'])]);

        $query = $this->query($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens names correctly
            fputcsv($out, ['Viewed at (UTC)', 'User', 'Firm', 'Work Order', 'Client', 'Document', 'IP address']);

            $query->reorder('viewed_at')->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $v) {
                    fputcsv($out, array_map([$this, 'safeCell'], [
                        $v->viewed_at->clone()->utc()->format('Y-m-d H:i:s'),
                        $v->user_name, $v->firm_name, $v->reference, $v->client_name, $v->document_name, $v->ip_address,
                    ]));
                }
            });

            fclose($out);
        }, 'partner-document-views-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<PartnerDocumentView>
     */
    private function query(Request $request): Builder
    {
        return PartnerDocumentView::query()
            ->when($request->query('firm'), fn ($q, $v) => $q->where('partner_firm_id', $v))
            ->when($request->query('reference'), fn ($q, $v) => $q->where('reference', 'like', '%'.trim((string) $v).'%'))
            ->when($request->query('user'), fn ($q, $v) => $q->where('user_name', 'like', '%'.trim((string) $v).'%'))
            ->when($request->query('from'), fn ($q, $v) => $q->where('viewed_at', '>=', $v.' 00:00:00'))
            ->when($request->query('to'), fn ($q, $v) => $q->where('viewed_at', '<=', $v.' 23:59:59'))
            ->orderByDesc('viewed_at');
    }

    /** Stops spreadsheet formula injection from document or user names. */
    private function safeCell(?string $value): ?string
    {
        if ($value !== null && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}

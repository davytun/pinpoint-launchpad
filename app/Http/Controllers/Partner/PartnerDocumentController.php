<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\PartnerDocumentView;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\PartnerWorkOrderDocument;
use App\Services\PartnerDocumentStamper;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Document access for partner firms. Every lookup starts from the signed-in user's firm and an accepted,
 * in-window Work Order, then the attached document. Anything else is a plain 404.
 */
class PartnerDocumentController extends Controller
{
    public function __construct(private readonly PartnerDocumentStamper $stamper) {}

    public function show(Request $request, string $workOrder, string $attachment): Response
    {
        [$order, $row] = $this->resolve($request, $workOrder, $attachment);

        return Inertia::render('Partner/Documents/Show', [
            'order' => ['id' => $order->id, 'reference' => $order->reference, 'client' => $order->founder?->company_name ?? 'Client'],
            'document' => [
                'id' => $row->id,
                'name' => $row->document->original_filename,
                'category' => $row->document->categoryLabel(),
                'page_count' => $row->page_count,
            ],
            'file_url' => route('partner.documents.file', ['workOrder' => $order->id, 'attachment' => $row->id]),
            'watermark' => $request->user('partner')->firm->name.' · '.$request->user('partner')->name,
        ]);
    }

    public function file(Request $request, string $workOrder, string $attachment): HttpResponse
    {
        [$order, $row] = $this->resolve($request, $workOrder, $attachment);

        /** @var PartnerUser $user */
        $user = $request->user('partner');

        $path = $row->firm_copy_path ?: $row->document->file_path;
        abort_unless(Storage::disk('local')->exists($path), 404);

        $view = PartnerDocumentView::create([
            'partner_user_id' => $user->getKey(),
            'partner_firm_id' => $user->partner_firm_id,
            'partner_work_order_id' => $order->getKey(),
            'founder_document_id' => $row->founder_document_id,
            'user_name' => $user->name,
            'firm_name' => $user->firm->name,
            'reference' => $order->reference,
            'client_name' => $order->founder?->company_name,
            'document_name' => $row->document->original_filename,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'viewed_at' => now(),
        ]);

        try {
            $bytes = $this->stamper->stamp((string) Storage::disk('local')->get($path), [
                'firm' => $user->firm->name,
                'user' => $user->name,
                'reference' => $order->reference,
                'viewed_at' => now()->utc()->format('Y-m-d H:i').' UTC',
                'view_id' => $view->getKey(),
            ]);
        } catch (\Throwable $e) {
            // Never fall back to the unstamped original.
            report($e);
            $view->delete();
            abort(503, 'This document could not be prepared. Pinpoint has been notified.');
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="document.pdf"',
            'Cache-Control' => 'no-store, private, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array{0: PartnerWorkOrder, 1: PartnerWorkOrderDocument}
     */
    private function resolve(Request $request, string $workOrderId, string $attachmentId): array
    {
        /** @var PartnerUser $user */
        $user = $request->user('partner');

        $order = PartnerWorkOrder::query()->visibleToFirm($user->firm)->whereKey($workOrderId)->firstOrFail();
        abort_unless($order->grantsDocumentAccess(), 404);

        $row = $order->documents()->with('document')->whereKey($attachmentId)->firstOrFail();
        abort_unless($row->isViewable() && $row->document !== null, 404);

        return [$order->load('founder:id,company_name'), $row];
    }
}

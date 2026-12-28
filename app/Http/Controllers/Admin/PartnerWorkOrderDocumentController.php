<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FounderDocument;
use App\Models\PartnerWorkOrder;
use App\Models\PartnerWorkOrderDocument;
use App\Services\PartnerDocumentStamper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PartnerWorkOrderDocumentController extends Controller
{
    public function __construct(private readonly PartnerDocumentStamper $stamper) {}

    public function store(Request $request, PartnerWorkOrder $partnerWorkOrder): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        if (! $partnerWorkOrder->isOpen()) {
            return back()->withErrors(['general' => 'Documents cannot be attached to a closed Work Order.']);
        }

        $data = $request->validate([
            'document_ids' => ['required', 'array', 'min:1', 'max:50'],
            'document_ids.*' => ['string'],
        ]);

        // Only PDFs that belong to this order's client can ever be attached.
        $documents = FounderDocument::query()
            ->where('founder_id', $partnerWorkOrder->founder_id)
            ->where('extension', 'pdf')
            ->whereIn('id', $data['document_ids'])
            ->whereNotIn('id', $partnerWorkOrder->documents()->pluck('founder_document_id'))
            ->get();

        $needsCopy = 0;
        $skipped = count($data['document_ids']) - $documents->count();

        foreach ($documents as $document) {
            [$status, $pages, $error] = $this->preflightStored($document->file_path);

            $partnerWorkOrder->documents()->create([
                'founder_document_id' => $document->id,
                'page_count' => $pages,
                'preflight_status' => $status,
                'preflight_error' => $error,
                'attached_by' => $request->user()->getKey(),
            ]);

            if ($status !== PartnerWorkOrderDocument::PREFLIGHT_OK) {
                $needsCopy++;
            }
        }

        PartnerFirmController::audit($request, 'admin.partner_work_order.documents_attached', $partnerWorkOrder, [
            'reference' => $partnerWorkOrder->reference, 'count' => $documents->count(),
        ]);

        $message = $documents->count().' document(s) attached.';
        if ($needsCopy > 0) {
            $message .= " {$needsCopy} could not be watermarked and need a firm copy before the firm can open them.";
        }
        if ($skipped > 0) {
            $message .= " {$skipped} skipped (not a PDF for this client, or already attached).";
        }

        return back()->with($needsCopy > 0 ? 'info' : 'success', $message);
    }

    public function destroy(Request $request, PartnerWorkOrder $partnerWorkOrder, string $attachment): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $row = $partnerWorkOrder->documents()->whereKey($attachment)->firstOrFail();

        if ($row->firm_copy_path) {
            Storage::disk('local')->delete($row->firm_copy_path);
        }
        $row->delete();

        PartnerFirmController::audit($request, 'admin.partner_work_order.document_detached', $partnerWorkOrder, [
            'reference' => $partnerWorkOrder->reference, 'founder_document_id' => $row->founder_document_id,
        ]);

        return back()->with('success', 'Document removed from this Work Order. The firm can no longer open it.');
    }

    public function firmCopy(Request $request, PartnerWorkOrder $partnerWorkOrder, string $attachment): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);

        $row = $partnerWorkOrder->documents()->whereKey($attachment)->firstOrFail();

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:25600'],
        ], ['file.max' => 'The firm copy must be 25 MB or smaller.']);

        $bytes = (string) file_get_contents($request->file('file')->getRealPath());

        try {
            $pages = $this->stamper->preflight($bytes);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'This copy cannot be watermarked either: '.Str::limit($e->getMessage(), 160).' Re-save it as a plain PDF (print to PDF) and try again.']);
        }

        $path = 'partner-firm-copies/'.$partnerWorkOrder->id.'/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, $bytes);

        if ($row->firm_copy_path) {
            Storage::disk('local')->delete($row->firm_copy_path);
        }

        $row->update([
            'firm_copy_path' => $path,
            'page_count' => $pages,
            'preflight_status' => PartnerWorkOrderDocument::PREFLIGHT_OK,
            'preflight_error' => null,
        ]);

        PartnerFirmController::audit($request, 'admin.partner_work_order.firm_copy_uploaded', $partnerWorkOrder, [
            'reference' => $partnerWorkOrder->reference, 'founder_document_id' => $row->founder_document_id,
        ]);

        return back()->with('success', 'Firm copy saved. The firm can now open this document.');
    }

    /**
     * @return array{0: string, 1: int|null, 2: string|null}
     */
    private function preflightStored(string $path): array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            return [PartnerWorkOrderDocument::PREFLIGHT_NEEDS_COPY, null, 'The original file is missing from storage.'];
        }

        if ($disk->size($path) > PartnerDocumentStamper::MAX_BYTES) {
            return [PartnerWorkOrderDocument::PREFLIGHT_NEEDS_COPY, null, 'The file is larger than 25 MB.'];
        }

        try {
            return [PartnerWorkOrderDocument::PREFLIGHT_OK, $this->stamper->preflight((string) $disk->get($path)), null];
        } catch (\Throwable $e) {
            return [PartnerWorkOrderDocument::PREFLIGHT_NEEDS_COPY, null, Str::limit($e->getMessage(), 240)];
        }
    }
}

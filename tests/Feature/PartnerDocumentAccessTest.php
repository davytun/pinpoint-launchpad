<?php

use App\Models\AuditLog;
use App\Models\Founder;
use App\Models\FounderDocument;
use App\Models\PartnerDocumentView;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\PartnerWorkOrderDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function docSamplePdf(int $pages = 2): string
{
    $pdf = new FPDF;
    for ($i = 1; $i <= $pages; $i++) {
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 14);
        $pdf->Cell(0, 10, "Confidential contract page {$i}");
    }

    return $pdf->Output('S');
}

function docFounderDocument(Founder $founder, string $name = 'contract.pdf', ?string $bytes = null, string $ext = 'pdf'): FounderDocument
{
    $path = 'founder-documents/'.$founder->id.'/'.uniqid().'.'.$ext;
    Storage::disk('local')->put($path, $bytes ?? docSamplePdf());

    return FounderDocument::create([
        'founder_id' => $founder->id,
        'category' => 'customer_contracts',
        'visibility' => 'data_room',
        'original_filename' => $name,
        'stored_filename' => basename($path),
        'file_path' => $path,
        'file_size' => 1000,
        'mime_type' => $ext === 'pdf' ? 'application/pdf' : 'application/octet-stream',
        'extension' => $ext,
    ]);
}

function docAttach(PartnerWorkOrder $order, FounderDocument $document, string $status = 'ok'): PartnerWorkOrderDocument
{
    return $order->documents()->create([
        'founder_document_id' => $document->id,
        'page_count' => 2,
        'preflight_status' => $status,
    ]);
}

function docSignIn(PartnerFirm $firm, array $attributes = []): PartnerUser
{
    $partner = PartnerUser::factory()->create(array_merge(['partner_firm_id' => $firm->getKey(), 'name' => 'Chinedu Okafor'], $attributes));
    app(EnableTwoFactorAuthentication::class)($partner);
    $partner->forceFill(['two_factor_confirmed_at' => now()])->save();
    $partner->refresh();

    test()->post(route('partner.login.store'), ['email' => $partner->email, 'password' => 'password']);
    $secret = Fortify::currentEncrypter()->decrypt($partner->two_factor_secret);
    test()->post(route('partner.two-factor.verify'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    return $partner;
}

beforeEach(function () {
    Storage::fake('local');
    config(['auth.admin_two_factor_enabled' => false]);
});

// ── Admin: attach and preflight ────────────────────────────────────────────────

test('attaching preflights each pdf and skips files that do not belong', function () {
    $order = PartnerWorkOrder::factory()->accepted()->create();
    $good = docFounderDocument($order->founder);
    $broken = docFounderDocument($order->founder, 'scan.pdf', "%PDF-1.5\n1 0 obj\n<< /Type /Catalog >>\nendobj\ngarbage");
    $word = docFounderDocument($order->founder, 'terms.docx', 'x', 'docx');
    $foreign = docFounderDocument(Founder::create(['email' => 'o@x.test', 'company_name' => 'Other']));

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.documents.store', $order), [
            'document_ids' => [$good->id, $broken->id, $word->id, $foreign->id],
        ])->assertSessionHasNoErrors();

    $rows = $order->documents()->get()->keyBy('founder_document_id');
    expect($rows)->toHaveCount(2)
        ->and($rows[$good->id]->preflight_status)->toBe('ok')
        ->and($rows[$good->id]->page_count)->toBe(2)
        ->and($rows[$broken->id]->preflight_status)->toBe('needs_copy')
        ->and($rows[$broken->id]->preflight_error)->not->toBeEmpty();

    expect(AuditLog::where('event', 'admin.partner_work_order.documents_attached')->exists())->toBeTrue();
});

test('a firm copy makes a failed document viewable and a broken copy is rejected', function () {
    $order = PartnerWorkOrder::factory()->accepted()->create();
    $row = docAttach($order, docFounderDocument($order->founder), 'needs_copy');
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)->post(route('admin.partner-work-orders.documents.firm-copy', [$order, $row->id]), [
        'file' => UploadedFile::fake()->createWithContent('bad.pdf', "%PDF-1.5\ngarbage"),
    ])->assertSessionHasErrors('file');
    expect($row->fresh()->preflight_status)->toBe('needs_copy');

    $this->post(route('admin.partner-work-orders.documents.firm-copy', [$order, $row->id]), [
        'file' => UploadedFile::fake()->createWithContent('clean.pdf', docSamplePdf(3)),
    ])->assertSessionHasNoErrors();

    $fresh = $row->fresh();
    expect($fresh->preflight_status)->toBe('ok')->and($fresh->page_count)->toBe(3)->and($fresh->firm_copy_path)->not->toBeNull();
    Storage::disk('local')->assertExists($fresh->firm_copy_path);
});

test('only superadmins manage attachments', function () {
    $order = PartnerWorkOrder::factory()->accepted()->create();

    $this->actingAs(User::factory()->create(['role' => 'analyst']))
        ->post(route('admin.partner-work-orders.documents.store', $order), ['document_ids' => ['x']])
        ->assertForbidden();
});

// ── Partner: access rules ──────────────────────────────────────────────────────

test('a firm opens an attached document on an accepted order and gets a stamped copy', function () {
    $firm = PartnerFirm::factory()->create(['name' => 'Adeyemi & Partners']);
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $document = docFounderDocument($order->founder, 'share-register.pdf');
    $row = docAttach($order, $document);
    $user = docSignIn($firm);

    $this->get(route('partner.work-orders.show', $order->id))->assertInertia(fn ($page) => $page
        ->has('documents', 1)
        ->where('documents.0.name', 'share-register.pdf')
        ->missing('documents.0.file_path'));

    $this->get(route('partner.work-orders.documents.show', [$order->id, $row->id]))->assertOk();

    $response = $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertOk();
    $body = $response->getContent();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and($body)->toStartWith('%PDF')
        ->and($body)->toContain('Viewed by Chinedu Okafor \\(Adeyemi & Partners\\)')
        ->and($body)->not->toBe(Storage::disk('local')->get($document->file_path));

    $view = PartnerDocumentView::first();
    expect($view->user_name)->toBe('Chinedu Okafor')
        ->and($view->firm_name)->toBe('Adeyemi & Partners')
        ->and($view->reference)->toBe($order->reference)
        ->and($view->document_name)->toBe('share-register.pdf')
        ->and($view->partner_user_id)->toBe($user->getKey())
        ->and($body)->toContain('view:'.$view->getKey());
});

test('every delivery is logged separately', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $row = docAttach($order, docFounderDocument($order->founder));
    docSignIn($firm);

    $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertOk();
    $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertOk();

    expect(PartnerDocumentView::count())->toBe(2);
});

test('access is refused for every case outside an accepted in-window order', function (string $case) {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $document = docFounderDocument($order->founder);
    $row = docAttach($order, $document);

    switch ($case) {
        case 'unaccepted':
            $order->update(['status' => 'issued', 'accepted_at' => null]);
            break;
        case 'cancelled':
            $order->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            break;
        case 'window-expired':
            $order->update(['findings_accepted_at' => now()->subDays(31)]);
            break;
        case 'needs-copy':
            $row->update(['preflight_status' => 'needs_copy']);
            break;
        case 'other-firm':
            $order->update(['partner_firm_id' => PartnerFirm::factory()->create()->getKey()]);
            break;
        case 'unattached':
            $row->delete();
            break;
    }

    docSignIn($firm);

    $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertNotFound();
    $this->get(route('partner.work-orders.documents.show', [$order->id, $row->id]))->assertNotFound();
    expect(PartnerDocumentView::count())->toBe(0);
})->with(['unaccepted', 'cancelled', 'window-expired', 'needs-copy', 'other-firm', 'unattached']);

test('access stays open inside the thirty day window and closes after it', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create(['findings_accepted_at' => now()->subDays(29)]);
    $row = docAttach($order, docFounderDocument($order->founder));
    docSignIn($firm);

    $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertOk();

    $order->update(['findings_accepted_at' => now()->subDays(31)]);
    $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertNotFound();
});

test('a document attached to another order of the same firm is not reachable through this one', function () {
    $firm = PartnerFirm::factory()->create();
    $orderA = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $orderB = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $rowB = docAttach($orderB, docFounderDocument($orderB->founder));
    docSignIn($firm);

    $this->get(route('partner.documents.file', [$orderA->id, $rowB->id]))->assertNotFound();
});

test('a missing stored file is a 404 and an unstampable file is never served raw', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    $document = docFounderDocument($order->founder, 'x.pdf', "%PDF-1.5\ngarbage");
    $row = docAttach($order, $document); // marked ok by mistake
    docSignIn($firm);

    $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertStatus(503);
    expect(PartnerDocumentView::count())->toBe(0);

    Storage::disk('local')->delete($document->file_path);
    $this->get(route('partner.documents.file', [$order->id, $row->id]))->assertNotFound();
});

// ── CCO log ────────────────────────────────────────────────────────────────────

test('superadmins see and export the view log and others cannot', function () {
    PartnerDocumentView::create([
        'partner_user_id' => 'u', 'partner_firm_id' => 'f', 'partner_work_order_id' => 'w', 'founder_document_id' => 'd',
        'user_name' => '=HYPERLINK("x")', 'firm_name' => 'Adeyemi LLP', 'reference' => 'WO-2026-0001',
        'client_name' => 'Acme', 'document_name' => 'contract.pdf', 'ip_address' => '1.2.3.4', 'viewed_at' => now(),
    ]);

    $this->actingAs(User::factory()->create(['role' => 'compliance']))
        ->get(route('admin.partner-document-views.index'))->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']));

    $this->get(route('admin.partner-document-views.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->has('views.data', 1));

    $csv = $this->get(route('admin.partner-document-views.export'))->assertOk()->streamedContent();
    expect($csv)->toContain('Adeyemi LLP')->toContain('WO-2026-0001')
        ->and($csv)->toContain("'=HYPERLINK");
    expect(AuditLog::where('event', 'admin.partner_document_views.exported')->exists())->toBeTrue();
});

test('the view log filters by firm and reference', function () {
    foreach ([['f1', 'WO-2026-0001'], ['f2', 'WO-2026-0002']] as [$firm, $ref]) {
        PartnerDocumentView::create([
            'partner_user_id' => 'u', 'partner_firm_id' => $firm, 'partner_work_order_id' => 'w', 'founder_document_id' => 'd',
            'user_name' => 'U', 'firm_name' => $firm, 'reference' => $ref, 'document_name' => 'a.pdf', 'viewed_at' => now(),
        ]);
    }

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get(route('admin.partner-document-views.index', ['reference' => '0002']))
        ->assertInertia(fn ($page) => $page->has('views.data', 1)->where('views.data.0.reference', 'WO-2026-0002'));
});

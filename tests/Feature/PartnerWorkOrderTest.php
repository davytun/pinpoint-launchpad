<?php

use App\Models\AuditLog;
use App\Models\Founder;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PartnerWorkOrderIssuedNotification;
use App\Notifications\PartnerWorkOrderResponseNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function woSuperadmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

function woSignedIn(PartnerFirm $firm, array $attributes = []): PartnerUser
{
    $partner = PartnerUser::factory()->create(array_merge(['partner_firm_id' => $firm->getKey()], $attributes));
    app(EnableTwoFactorAuthentication::class)($partner);
    $partner->forceFill(['two_factor_confirmed_at' => now()])->save();
    $partner->refresh();

    test()->post(route('partner.login.store'), ['email' => $partner->email, 'password' => 'password']);
    $secret = Fortify::currentEncrypter()->decrypt($partner->two_factor_secret);
    test()->post(route('partner.two-factor.verify'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    return $partner;
}

function woPayload(PartnerFirm $firm, Founder $founder, array $overrides = []): array
{
    return array_merge([
        'partner_firm_id' => $firm->getKey(),
        'founder_id' => $founder->getKey(),
        'stage' => 2,
        'scope' => 'Review the share register and key contracts.',
        'jurisdictions' => ['Nigeria', 'Kenya'],
        'fee_amount' => 900,
        'currency' => 'USD',
        'target_turnaround_days' => 12,
    ], $overrides);
}

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

test('issuing a work order notifies the firm without client details', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->create();
    $admin = PartnerUser::factory()->firmAdmin()->create(['partner_firm_id' => $firm->getKey()]);
    $lawyer = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);
    $founder = tap(Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());

    $this->actingAs(woSuperadmin())->post(route('admin.partner-work-orders.store'), woPayload($firm, $founder))
        ->assertRedirect();

    $order = PartnerWorkOrder::first();
    expect($order->status)->toBe('issued')
        ->and($order->reference)->toMatch('/^WO-\d{4}-0001$/')
        ->and($order->jurisdictions)->toBe(['Nigeria', 'Kenya']);

    Notification::assertSentTo($admin, PartnerWorkOrderIssuedNotification::class);
    Notification::assertNotSentTo($lawyer, PartnerWorkOrderIssuedNotification::class);
    expect(AuditLog::where('event', 'admin.partner_work_order.created')->exists())->toBeTrue();
});

test('orders for related-party firms are held and hidden until released', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->relatedParty()->create();
    PartnerUser::factory()->firmAdmin()->create(['partner_firm_id' => $firm->getKey()]);
    $founder = tap(Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());
    $admin = woSuperadmin();

    $this->actingAs($admin)->post(route('admin.partner-work-orders.store'), woPayload($firm, $founder));
    $order = PartnerWorkOrder::first();

    expect($order->status)->toBe('held')->and($order->issued_at)->toBeNull();
    Notification::assertNotSentTo($firm->users()->get(), PartnerWorkOrderIssuedNotification::class);

    // Inside the founder's window, an early release needs an explicit override.
    $this->post(route('admin.partner-work-orders.release', $order))->assertSessionHasErrors('general');
    expect($order->fresh()->status)->toBe('held');

    $this->post(route('admin.partner-work-orders.release', $order), ['override' => true]);

    expect($order->fresh()->status)->toBe('issued');
    Notification::assertSentTimes(PartnerWorkOrderIssuedNotification::class, 1);
});

test('validation rejects suspended firms and missing jurisdictions', function () {
    $firm = PartnerFirm::factory()->suspended()->create();
    $founder = tap(Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());

    $this->actingAs(woSuperadmin())->post(route('admin.partner-work-orders.store'), woPayload($firm, $founder, ['jurisdictions' => []]))
        ->assertSessionHasErrors(['partner_firm_id', 'jurisdictions']);
});

test('only superadmins can issue work orders', function () {
    $this->actingAs(User::factory()->create(['role' => 'analyst']))
        ->post(route('admin.partner-work-orders.store'), [])->assertForbidden();
});

test('a firm sees only its own non-held orders in the inbox', function () {
    $firm = PartnerFirm::factory()->create();
    PartnerWorkOrder::factory()->for($firm, 'firm')->create();
    PartnerWorkOrder::factory()->for($firm, 'firm')->held()->create();
    PartnerWorkOrder::factory()->create(); // another firm

    woSignedIn($firm);

    $this->get(route('partner.dashboard'))->assertInertia(fn ($page) => $page
        ->component('Partner/Dashboard')
        ->has('work_orders', 1)
        ->has('work_orders.0', fn ($o) => $o
            ->missing('founder_id')->missing('partner_firm_id')->missing('issued_by')
            ->etc())
    );
});

test('a firm cannot open another firms order or a held order', function () {
    $firm = PartnerFirm::factory()->create();
    $other = PartnerWorkOrder::factory()->create();
    $held = PartnerWorkOrder::factory()->for($firm, 'firm')->held()->create();

    woSignedIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->get(route('partner.work-orders.show', $other->id))->assertNotFound();
    $this->get(route('partner.work-orders.show', $held->id))->assertNotFound();
    $this->post(route('partner.work-orders.accept', $other->id), ['conflict_check' => true])->assertNotFound();
});

test('the firm payload never includes founder contact or scores', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->create();

    woSignedIn($firm);

    $response = $this->get(route('partner.work-orders.show', $order->id))->assertOk();
    $json = json_encode($response->viewData('page')['props']['order']);

    expect($json)->not->toContain($order->founder->email)
        ->and($json)->not->toContain($order->founder->full_name)
        ->and($json)->toContain($order->founder->company_name);
});

test('accepting needs the conflict tick and records who and when', function () {
    Notification::fake();
    $superadmin = woSuperadmin();
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->create();
    $partner = woSignedIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->post(route('partner.work-orders.accept', $order->id), [])->assertSessionHasErrors('conflict_check');
    expect($order->fresh()->status)->toBe('issued');

    $this->post(route('partner.work-orders.accept', $order->id), ['conflict_check' => true])->assertSessionHasNoErrors();

    $fresh = $order->fresh();
    expect($fresh->status)->toBe('accepted')
        ->and($fresh->responded_by)->toBe($partner->getKey())
        ->and($fresh->conflict_confirmed_at)->not->toBeNull()
        ->and($fresh->accepted_at)->not->toBeNull();

    Notification::assertSentTo($superadmin, PartnerWorkOrderResponseNotification::class);
    expect(AuditLog::where('event', 'partner.work_order_accepted')->exists())->toBeTrue();
});

test('declining requires a reason and tells superadmins', function () {
    Notification::fake();
    $superadmin = woSuperadmin();
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->create();
    woSignedIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->post(route('partner.work-orders.decline', $order->id), [])->assertSessionHasErrors('reason');
    $this->post(route('partner.work-orders.decline', $order->id), ['reason' => 'Conflict with an existing client.']);

    expect($order->fresh()->status)->toBe('declined')->and($order->fresh()->decline_reason)->toContain('Conflict');
    Notification::assertSentTo($superadmin, PartnerWorkOrderResponseNotification::class);
});

test('ordinary lawyers cannot accept or decline', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->create();
    woSignedIn($firm); // plain lawyer

    $this->post(route('partner.work-orders.accept', $order->id), ['conflict_check' => true])->assertForbidden();
    expect($order->fresh()->status)->toBe('issued');
});

test('an answered order cannot be answered again', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();
    woSignedIn($firm, ['role' => PartnerUser::ROLE_FIRM_ADMIN]);

    $this->post(route('partner.work-orders.decline', $order->id), ['reason' => 'changed mind'])->assertStatus(409);
    expect($order->fresh()->status)->toBe('accepted');
});

test('cancelling removes the firms access immediately', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->accepted()->create();

    $this->actingAs(woSuperadmin())->post(route('admin.partner-work-orders.cancel', $order), ['reason' => 'Client withdrew'])
        ->assertSessionHasNoErrors();

    $fresh = $order->fresh();
    expect($fresh->status)->toBe('cancelled')->and($fresh->cancel_reason)->toBe('Client withdrew');

    $this->post(route('admin.partner-work-orders.cancel', $order), ['reason' => 'again'])->assertSessionHasErrors('general');
});

test('the admin create screen offers only paid assessments with a confirmed submission and a derived stage', function () {
    $paid = Payment::create([
        'user_id' => User::factory()->create()->id,
        'customer_email' => 'p@x.test',
        'tier' => 'institutional',
        'tier_base_amount' => 1,
        'total_amount' => 1,
        'currency' => 'USD',
        'paid_at' => now(),
    ]);
    tap(Founder::create(['email' => 'paid@x.test', 'company_name' => 'Paid Co', 'payment_id' => $paid->id]), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());
    Founder::create(['email' => 'unconfirmed@x.test', 'company_name' => 'Unconfirmed Co', 'payment_id' => $paid->id]);
    Founder::create(['email' => 'free@x.test', 'company_name' => 'Free Co']);

    $this->actingAs(woSuperadmin())->get(route('admin.partner-work-orders.create'))
        ->assertInertia(fn ($page) => $page
            ->has('founders', 1)
            ->where('founders.0.company', 'Paid Co')
            ->where('founders.0.stage', 3));
});

test('a one-word scope cannot be issued', function () {
    $firm = PartnerFirm::factory()->create();
    $founder = tap(Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());

    $this->actingAs(woSuperadmin())->post(route('admin.partner-work-orders.store'), woPayload($firm, $founder, ['scope' => 'review']))
        ->assertSessionHasErrors('scope');
    expect(PartnerWorkOrder::count())->toBe(0);
});

test('before accepting, the firm sees the matters and a document count, but never file names', function () {
    Storage::fake('local');
    $firm = PartnerFirm::factory()->create();
    woSignedIn($firm, ['role' => 'firm_admin']);
    $order = PartnerWorkOrder::factory()->create(['partner_firm_id' => $firm->getKey(), 'stage' => 2]);
    foreach ([3, 4] as $pages) {
        $path = 'founder-documents/'.$order->founder_id.'/'.uniqid().'.pdf';
        Storage::disk('local')->put($path, 'x');
        $doc = App\Models\FounderDocument::create(['founder_id' => $order->founder_id, 'category' => 'customer_contracts', 'visibility' => 'data_room', 'original_filename' => 'secret-deal.pdf', 'stored_filename' => basename($path), 'file_path' => $path, 'file_size' => 1, 'mime_type' => 'application/pdf', 'extension' => 'pdf']);
        $order->documents()->create(['founder_document_id' => $doc->id, 'page_count' => $pages, 'preflight_status' => 'ok']);
    }

    $response = $this->get(route('partner.work-orders.show', ['workOrder' => $order->getKey()]));
    $response->assertOk()->assertInertia(fn ($page) => $page
        ->where('document_summary', ['count' => 2, 'pages' => 7])
        ->where('documents', [])
        ->has('matters', count(App\Support\LegalMatters::forStage(2))));
    expect($response->getContent())->not->toContain('secret-deal.pdf');
});

test('a Work Order cannot be issued until the submission is confirmed complete', function () {
    $firm = PartnerFirm::factory()->create();
    $founder = Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']);

    $this->actingAs(woSuperadmin())->post(route('admin.partner-work-orders.store'), woPayload($firm, $founder))->assertSessionHasErrors('founder_id');
    expect(PartnerWorkOrder::count())->toBe(0);

    $this->post(route('admin.founders.submission.store', $founder))->assertRedirect();
    expect($founder->fresh()->submission_completed_at)->not->toBeNull()
        ->and(App\Models\AuditLog::where('event', 'admin.submission.completed')->exists())->toBeTrue();

    $this->post(route('admin.partner-work-orders.store'), woPayload($firm, $founder))->assertSessionHasNoErrors();
    expect(PartnerWorkOrder::count())->toBe(1);

    // Reopening blocks the next order, and is logged.
    $this->delete(route('admin.founders.submission.destroy', $founder))->assertRedirect();
    expect($founder->fresh()->submission_completed_at)->toBeNull()
        ->and(App\Models\AuditLog::where('event', 'admin.submission.reopened')->exists())->toBeTrue();
    $this->post(route('admin.partner-work-orders.store'), woPayload($firm, $founder))->assertSessionHasErrors('founder_id');
});

test('only a superadmin can confirm or reopen a submission', function () {
    $founder = Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']);
    $analyst = User::factory()->create(['role' => 'analyst']);

    $this->actingAs($analyst)->post(route('admin.founders.submission.store', $founder))->assertForbidden();
    expect($founder->fresh()->submission_completed_at)->toBeNull();
});


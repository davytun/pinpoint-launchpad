<?php

use App\Models\AuditLog;
use App\Models\PartnerClarification;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\PartnerClarificationNotification;
use App\Support\TurnaroundClock;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

function clkSignIn(PartnerFirm $firm, array $attributes = []): PartnerUser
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

function clkOrder(array $attributes = [], ?PartnerFirm $firm = null): PartnerWorkOrder
{
    $factory = PartnerWorkOrder::factory()->accepted();
    if ($firm) {
        $factory = $factory->for($firm, 'firm');
    }

    return $factory->create(array_merge(['target_turnaround_days' => 10, 'accepted_at' => now()->subDays(3)], $attributes));
}

function clkRequest(PartnerWorkOrder $order, $from, $to = null): PartnerClarification
{
    $message = PartnerClarification::create([
        'partner_work_order_id' => $order->id, 'author_type' => 'partner', 'partner_user_id' => 'x', 'body' => 'Need the filing.',
        'is_information_request' => true, 'resolved_at' => $to,
    ]);
    $message->forceFill(['created_at' => $from, 'updated_at' => $from])->saveQuietly();

    return $message;
}

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

// ── Clock arithmetic ───────────────────────────────────────────────────────────

test('the clock counts calendar days from acceptance', function () {
    $clock = TurnaroundClock::for(clkOrder());

    expect($clock['state'])->toBe('on_track')->and($clock['days_remaining'])->toBe(7)->and($clock['elapsed_days'])->toBe(3.0);
});

test('it is due soon in the last two days and overdue after the target', function () {
    expect(TurnaroundClock::for(clkOrder(['accepted_at' => now()->subDays(8)->subHour()]))['state'])->toBe('due_soon');

    $late = TurnaroundClock::for(clkOrder(['accepted_at' => now()->subDays(12)]));
    expect($late['state'])->toBe('overdue')->and($late['days_remaining'])->toBe(-2);
});

test('an open information request pauses the clock and a resolved one excludes only its own time', function () {
    $order = clkOrder(['accepted_at' => now()->subDays(6)]);
    clkRequest($order, now()->subDays(4));

    $paused = TurnaroundClock::for($order->fresh());
    expect($paused['state'])->toBe('paused')->and($paused['elapsed_days'])->toBe(2.0)->and($paused['paused_days'])->toBe(4.0)->and($paused['due_at'])->toBeNull();

    $order->clarifications()->update(['resolved_at' => now()->subDays(2)]);
    $resumed = TurnaroundClock::for($order->fresh());
    expect($resumed['state'])->toBe('on_track')->and($resumed['elapsed_days'])->toBe(4.0)->and($resumed['paused_days'])->toBe(2.0);
});

test('overlapping requests are counted once and requests before acceptance are ignored', function () {
    $order = clkOrder(['accepted_at' => now()->subDays(6)]);
    clkRequest($order, now()->subDays(5), now()->subDays(3));
    clkRequest($order, now()->subDays(4), now()->subDays(2)); // overlaps: union is day -5 to -2 = 3 days
    clkRequest($order, now()->subDays(20), now()->subDays(10)); // before acceptance: ignored

    expect(TurnaroundClock::for($order->fresh())['paused_days'])->toBe(3.0);
});

test('the clock stops at submission and review time on returned findings is excluded', function () {
    $order = clkOrder(['accepted_at' => now()->subDays(8), 'findings_submitted_at' => now()->subDays(3)]);

    $stopped = TurnaroundClock::for($order);
    expect($stopped['state'])->toBe('submitted')->and($stopped['elapsed_days'])->toBe(5.0);

    $order->update(['findings_submitted_at' => null, 'clock_review_seconds' => 2 * 86400]);
    expect(TurnaroundClock::for($order->fresh())['elapsed_days'])->toBe(6.0);
});

test('only accepted orders have a clock', function () {
    expect(TurnaroundClock::for(PartnerWorkOrder::factory()->create()))->toBeNull();
    expect(TurnaroundClock::for(clkOrder(['status' => 'cancelled'])))->toBeNull();
});

test('returning findings banks pinpoints review time', function () {
    Notification::fake();
    $order = clkOrder(['accepted_at' => now()->subDays(5), 'findings_submitted_at' => now()->subDays(2)]);

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.findings.return', $order), ['note' => 'Please revise.']);

    expect($order->fresh()->clock_review_seconds)->toBeBetween(2 * 86400 - 5, 2 * 86400 + 5);
});

// ── Firm side thread ───────────────────────────────────────────────────────────

test('a firm message notifies superadmins and an information request pauses the clock', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => 'superadmin']);
    $firm = PartnerFirm::factory()->create();
    $order = clkOrder([], $firm);
    $user = clkSignIn($firm);

    $this->post(route('partner.work-orders.clarifications.store', $order->id), ['body' => 'Which entity signed?'])->assertSessionHasNoErrors();
    expect(TurnaroundClock::for($order->fresh())['state'])->toBe('on_track');

    $this->post(route('partner.work-orders.clarifications.store', $order->id), ['body' => 'Please obtain the 2023 return.', 'is_information_request' => true]);
    expect(TurnaroundClock::for($order->fresh())['state'])->toBe('paused');

    Notification::assertSentToTimes($admin, PartnerClarificationNotification::class, 2);
    expect(AuditLog::where('event', 'partner.clarification_sent')->where('actor_id', $user->getKey())->count())->toBe(2);
});

test('an information request on an order not yet accepted is only a message', function () {
    $firm = PartnerFirm::factory()->create();
    $order = PartnerWorkOrder::factory()->for($firm, 'firm')->create(); // issued
    clkSignIn($firm);

    $this->post(route('partner.work-orders.clarifications.store', $order->id), ['body' => 'Is the scope negotiable?', 'is_information_request' => true]);

    expect(PartnerClarification::first()->is_information_request)->toBeFalse();
});

test('the thread is closed for cancelled, declined and foreign orders', function () {
    $firm = PartnerFirm::factory()->create();
    $cancelled = clkOrder(['status' => 'cancelled'], $firm);
    $foreign = clkOrder();
    clkSignIn($firm);

    $this->post(route('partner.work-orders.clarifications.store', $cancelled->id), ['body' => 'Hello'])->assertStatus(409);
    $this->post(route('partner.work-orders.clarifications.store', $foreign->id), ['body' => 'Hello'])->assertNotFound();
});

test('the firm sees only its own thread, memo, invoice and clock and never staff names', function () {
    $firm = PartnerFirm::factory()->create();
    $order = clkOrder(['invoice_status' => 'approved', 'invoice_reference' => 'INV-77'], $firm);
    $staff = User::factory()->create(['role' => 'superadmin', 'name' => 'Secret Staffer']);
    PartnerClarification::create(['partner_work_order_id' => $order->id, 'author_type' => 'staff', 'staff_id' => $staff->id, 'body' => 'Noted.']);
    clkSignIn($firm);

    $response = $this->get(route('partner.work-orders.show', $order->id))->assertInertia(fn ($page) => $page
        ->where('invoice.label', 'Approved for payment')->where('invoice.reference', 'INV-77')
        ->where('memo.state', 'not_submitted')->where('order.clock.state', 'on_track')
        ->has('thread', 1)->where('thread.0.from', 'pinpoint')->where('thread.0.author', 'Pinpoint'));

    expect(json_encode($response->viewData('page')['props']))->not->toContain('Secret Staffer');
});

test('the dashboard rows carry the clock', function () {
    $firm = PartnerFirm::factory()->create();
    clkOrder([], $firm);
    clkSignIn($firm);

    $this->get(route('partner.dashboard'))->assertInertia(fn ($page) => $page->where('work_orders.0.clock.state', 'on_track'));
});

// ── Admin side ─────────────────────────────────────────────────────────────────

test('an admin reply notifies the firm and can restart the clock in one step', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->create();
    $user = PartnerUser::factory()->create(['partner_firm_id' => $firm->getKey()]);
    $removed = PartnerUser::factory()->removed()->create(['partner_firm_id' => $firm->getKey()]);
    $order = clkOrder(['accepted_at' => now()->subDays(6)], $firm);
    clkRequest($order, now()->subDays(2));

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.clarifications.store', $order), ['body' => 'Filing attached to the order.', 'resolve_requests' => true])
        ->assertSessionHasNoErrors();

    expect(TurnaroundClock::for($order->fresh())['state'])->not->toBe('paused');
    Notification::assertSentTo($user, PartnerClarificationNotification::class);
    Notification::assertNotSentTo($removed, PartnerClarificationNotification::class);
});

test('an information request can be marked provided on its own, once', function () {
    $order = clkOrder();
    $request = clkRequest($order, now()->subDay());

    $this->actingAs(User::factory()->create(['role' => 'superadmin']));
    $this->post(route('admin.partner-work-orders.clarifications.resolve', [$order, $request->id]))->assertSessionHasNoErrors();
    expect($request->fresh()->resolved_at)->not->toBeNull();

    $this->post(route('admin.partner-work-orders.clarifications.resolve', [$order, $request->id]))->assertSessionHasErrors('general');
});

test('replies to a held order are refused and only superadmins reply', function () {
    $held = PartnerWorkOrder::factory()->held()->create();
    $order = clkOrder();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.clarifications.store', $held), ['body' => 'Hi'])->assertStatus(409);

    $this->actingAs(User::factory()->create(['role' => 'analyst']))
        ->post(route('admin.partner-work-orders.clarifications.store', $order), ['body' => 'Hi'])->assertForbidden();
});

test('invoice status is set by pinpoint with validation', function () {
    $order = clkOrder();
    $this->actingAs(User::factory()->create(['role' => 'superadmin']));

    $this->patch(route('admin.partner-work-orders.invoice.update', $order), ['invoice_status' => 'bogus'])->assertSessionHasErrors('invoice_status');
    $this->patch(route('admin.partner-work-orders.invoice.update', $order), ['invoice_status' => 'paid', 'invoice_reference' => 'INV-9'])->assertSessionHasNoErrors();

    expect($order->fresh()->invoice_status)->toBe('paid')->and($order->fresh()->invoice_updated_at)->not->toBeNull();
    expect(AuditLog::where('event', 'admin.partner_work_order.invoice_updated')->exists())->toBeTrue();
});

test('the clocks list is superadmin only, ordered by urgency and filterable', function () {
    $firmA = PartnerFirm::factory()->create();
    clkOrder([], $firmA);
    $overdue = clkOrder(['accepted_at' => now()->subDays(15)]);
    $paused = clkOrder(['accepted_at' => now()->subDays(5)]);
    clkRequest($paused, now()->subDays(1));
    PartnerWorkOrder::factory()->create(); // issued: no clock

    $this->actingAs(User::factory()->create(['role' => 'compliance']))->get(route('admin.partner-clocks.index'))->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']));
    $this->get(route('admin.partner-clocks.index'))->assertInertia(fn ($page) => $page
        ->has('rows', 3)->where('rows.0.id', $overdue->id)->where('rows.0.clock.state', 'overdue')->where('rows.2.clock.state', 'paused'));

    $this->get(route('admin.partner-clocks.index', ['state' => 'paused']))->assertInertia(fn ($page) => $page->has('rows', 1));
    $this->get(route('admin.partner-clocks.index', ['firm' => $firmA->id]))->assertInertia(fn ($page) => $page->has('rows', 1));
});

test('the admin order page carries clock, memo, invoice and thread', function () {
    $order = clkOrder();
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get(route('admin.partner-work-orders.show', $order))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('clock.state', 'on_track')->where('memo.state', 'not_submitted')->has('invoice.options', 4)->where('thread_open', true));
});

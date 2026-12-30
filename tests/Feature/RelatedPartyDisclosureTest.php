<?php

use App\Models\Founder;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\FounderRelatedPartyNotice;
use App\Notifications\PartnerWorkOrderIssuedNotification;
use App\Support\BusinessDays;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

function rpFounder(): Founder
{
    return tap(Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());
}

function rpIssue(PartnerFirm $firm, Founder $founder): PartnerWorkOrder
{
    $before = PartnerWorkOrder::pluck('id');
    test()->actingAs(User::factory()->create(['role' => 'superadmin']))->post(route('admin.partner-work-orders.store'), [
        'partner_firm_id' => $firm->getKey(), 'founder_id' => $founder->getKey(), 'stage' => 2, 'scope' => 'Review the key contracts and the share register for this client.',
        'jurisdictions' => ['Nigeria'], 'fee_amount' => 900, 'currency' => 'USD', 'target_turnaround_days' => 12,
    ])->assertSessionHasNoErrors();
    auth()->forgetGuards();

    return PartnerWorkOrder::whereNotIn('id', $before)->firstOrFail();
}

test('business days skip weekends', function () {
    // Thursday + 3 business days = Tuesday.
    expect(BusinessDays::add(Carbon::parse('2026-12-24 10:00'), 3)->toDateString())->toBe('2026-12-29')
        ->and(BusinessDays::add(Carbon::parse('2026-12-28 10:00'), 3)->toDateString())->toBe('2026-12-31');
});

test('an order for a related firm goes straight to the firm and the founder is told', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->relatedParty()->create();
    $firmAdmin = PartnerUser::factory()->firmAdmin()->create(['partner_firm_id' => $firm->getKey()]);
    $founder = rpFounder();

    $order = rpIssue($firm, $founder);

    expect($order->status)->toBe('issued')->and($order->issued_at)->not->toBeNull()->and($order->founder_notified_at)->not->toBeNull();
    Notification::assertSentTo($firmAdmin, PartnerWorkOrderIssuedNotification::class);
    Notification::assertSentTo($founder, FounderRelatedPartyNotice::class);
});

test('an order for any other firm tells the founder nothing', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->create(['name' => 'Plain Firm LLP']);
    $founder = rpFounder();

    $order = rpIssue($firm, $founder);

    expect($order->status)->toBe('issued')->and($order->founder_notified_at)->toBeNull();
    Notification::assertNothingSentTo($founder);
    // Only the admin's own success message may name the firm; the founder signs in on a session of their own.
    expect(session('success'))->toContain('Plain Firm LLP');
    session()->flush();
    $page = $this->actingAs($founder, 'founder')->get(route('founder.dashboard'));
    $page->assertInertia(fn ($p) => $p->has('legal_review_notices', 0));
    expect($page->getContent())->not->toContain('Plain Firm LLP');
});

test('a second order with the same related firm does not tell the founder again', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->relatedParty()->create();
    $founder = rpFounder();

    rpIssue($firm, $founder);
    rpIssue($firm, $founder);

    Notification::assertSentToTimes($founder, FounderRelatedPartyNotice::class, 1);
    $this->actingAs($founder, 'founder')->get(route('founder.dashboard'))->assertInertia(fn ($p) => $p->has('legal_review_notices', 1));
});

test('the dashboard notice shows only the firm and relationship, to that founder, while the review runs', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->relatedParty('Common ownership only.')->create(['name' => 'Kin Law']);
    $founder = rpFounder();
    $order = rpIssue($firm, $founder);

    $this->actingAs($founder, 'founder')->get(route('founder.dashboard'))
        ->assertInertia(fn ($p) => $p->where('legal_review_notices', [['firm_name' => 'Kin Law', 'relationship' => 'Common ownership only.']]));

    auth()->forgetGuards();
    $this->actingAs(rpFounder(), 'founder')->get(route('founder.dashboard'))->assertInertia(fn ($p) => $p->has('legal_review_notices', 0));

    $order->update(['findings_accepted_at' => now()]);
    auth()->forgetGuards();
    $this->actingAs($founder, 'founder')->get(route('founder.dashboard'))->assertInertia(fn ($p) => $p->has('legal_review_notices', 0));
});

test('the migration frees orders left on hold and cancels those where the founder asked for another firm', function () {
    $waiting = PartnerWorkOrder::factory()->create();
    $refused = PartnerWorkOrder::factory()->create();
    $accepted = PartnerWorkOrder::factory()->accepted()->create();
    DB::table('partner_work_orders')->where('id', $waiting->id)->update(['status' => 'held', 'issued_at' => null]);
    DB::table('partner_work_orders')->where('id', $refused->id)->update(['status' => 'held', 'founder_response' => 'different_firm']);

    (require database_path('migrations/2026_12_30_190124_release_held_partner_work_orders.php'))->up();

    expect($waiting->fresh()->status)->toBe('issued')->and($waiting->fresh()->issued_at)->not->toBeNull()
        ->and($refused->fresh()->status)->toBe('cancelled')
        ->and($accepted->fresh()->status)->toBe('accepted');
});

<?php

use App\Models\Founder;
use App\Models\PartnerFirm;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\FounderRelatedPartyNotice;
use App\Notifications\PartnerRelatedPartyResponseNotification;
use App\Notifications\PartnerWorkOrderIssuedNotification;
use App\Services\RelatedPartyDisclosure;
use App\Support\BusinessDays;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

function rpHeld(?Founder $founder = null, ?PartnerFirm $firm = null): PartnerWorkOrder
{
    $firm ??= PartnerFirm::factory()->relatedParty('Owned by a Pinpoint director.')->create();
    PartnerUser::factory()->firmAdmin()->create(['partner_firm_id' => $firm->getKey()]);
    $founder ??= tap(Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());

    $order = PartnerWorkOrder::factory()->held()->create(['partner_firm_id' => $firm->getKey(), 'founder_id' => $founder->getKey()]);
    app(RelatedPartyDisclosure::class)->disclose($order);

    return $order->fresh();
}

test('business days skip weekends', function () {
    // Thursday + 3 business days = Tuesday.
    expect(BusinessDays::add(Carbon::parse('2026-12-24 10:00'), 3)->toDateString())->toBe('2026-12-29')
        ->and(BusinessDays::add(Carbon::parse('2026-12-28 10:00'), 3)->toDateString())->toBe('2026-12-31');
});

test('issuing to a related-party firm holds the order and tells the founder', function () {
    Notification::fake();
    $firm = PartnerFirm::factory()->relatedParty()->create();
    $founder = tap(Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']), fn (Founder $f) => $f->forceFill(['submission_completed_at' => now()])->save());

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->post(route('admin.partner-work-orders.store'), [
        'partner_firm_id' => $firm->getKey(), 'founder_id' => $founder->getKey(), 'stage' => 2, 'scope' => 'Review the key contracts and the share register for this client.',
        'jurisdictions' => ['Nigeria'], 'fee_amount' => 900, 'currency' => 'USD', 'target_turnaround_days' => 12,
    ]);

    $order = PartnerWorkOrder::first();
    expect($order->status)->toBe('held')->and($order->founder_notified_at)->not->toBeNull()->and($order->release_after)->not->toBeNull();
    Notification::assertSentTo($founder, FounderRelatedPartyNotice::class);
    Notification::assertNotSentTo(PartnerUser::factory()->firmAdmin()->create(['partner_firm_id' => $firm->getKey()]), PartnerWorkOrderIssuedNotification::class);
});

test('a founder sees the firm name only for their own held related-party order', function () {
    $order = rpHeld();
    $other = Founder::create(['email' => 'other@x.test', 'company_name' => 'Other Ltd']);
    $plainFirm = PartnerFirm::factory()->create(['name' => 'Plain Firm LLP']);
    PartnerWorkOrder::factory()->held()->create(['partner_firm_id' => $plainFirm->getKey(), 'founder_id' => $order->founder_id]);

    $own = $this->actingAs($order->founder, 'founder')->get(route('founder.dashboard'));
    $own->assertInertia(fn ($page) => $page->has('legal_review_disclosures', 1)
        ->where('legal_review_disclosures.0.firm_name', $order->firm->name)
        ->where('legal_review_disclosures.0.relationship', 'Owned by a Pinpoint director.')
        ->missing('legal_review_disclosures.0.reference')
        ->missing('legal_review_disclosures.0.fee'));
    expect($own->getContent())->not->toContain('Plain Firm LLP');

    auth()->forgetGuards();
    $this->actingAs($other, 'founder')->get(route('founder.dashboard'))
        ->assertInertia(fn ($page) => $page->has('legal_review_disclosures', 0));
});

test('continuing releases the order and notifies the firm', function () {
    Notification::fake();
    $order = rpHeld();

    $this->actingAs($order->founder, 'founder')
        ->post(route('founder.legal-review.respond', $order->id), ['response' => 'proceed'])
        ->assertRedirect();

    $order->refresh();
    expect($order->status)->toBe('issued')->and($order->released_via)->toBe('founder_proceeded')->and($order->founder_response)->toBe('proceed');
    Notification::assertSentTo($order->firm->users()->first(), PartnerWorkOrderIssuedNotification::class);
});

test('asking for a different firm keeps the order held, alerts superadmins and blocks auto release', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => 'superadmin']);
    $order = rpHeld();

    $this->actingAs($order->founder, 'founder')
        ->post(route('founder.legal-review.respond', $order->id), ['response' => 'different_firm', 'note' => 'Prefer someone else.']);

    $order->refresh();
    expect($order->status)->toBe('held')->and($order->founder_response_note)->toBe('Prefer someone else.');
    Notification::assertSentTo($admin, PartnerRelatedPartyResponseNotification::class);

    $this->travel(10)->days();
    expect(app(RelatedPartyDisclosure::class)->releaseDue())->toBe(0)->and($order->fresh()->status)->toBe('held');

    // Admin needs an explicit override to release against the founder's wish.
    auth()->forgetGuards();
    $this->actingAs($admin)->post(route('admin.partner-work-orders.release', $order))->assertSessionHasErrors('general');
    expect($order->fresh()->status)->toBe('held');
    $this->post(route('admin.partner-work-orders.release', $order), ['override' => true]);
    expect($order->fresh()->status)->toBe('issued')->and($order->fresh()->released_via)->toBe('admin_override');
});

test('silence releases after the window and the command does it', function () {
    Notification::fake();
    $order = rpHeld();

    expect(app(RelatedPartyDisclosure::class)->releaseDue())->toBe(0);

    $order->update(['release_after' => now()->subMinute()]);
    $this->artisan('partner:release-due-orders')->assertSuccessful();

    expect($order->fresh()->status)->toBe('issued')->and($order->fresh()->released_via)->toBe('window_elapsed');
    Notification::assertSentTo($order->firm->users()->first(), PartnerWorkOrderIssuedNotification::class);
});

test('another founder cannot answer for someone else, and an answer cannot be repeated', function () {
    $order = rpHeld();
    $other = Founder::create(['email' => 'other@x.test', 'company_name' => 'Other Ltd']);

    $this->actingAs($other, 'founder')->post(route('founder.legal-review.respond', $order->id), ['response' => 'proceed'])->assertNotFound();
    expect($order->fresh()->status)->toBe('held');

    auth()->forgetGuards();
    $this->actingAs($order->founder, 'founder')->post(route('founder.legal-review.respond', $order->id), ['response' => 'different_firm']);
    $this->post(route('founder.legal-review.respond', $order->id), ['response' => 'proceed'])->assertNotFound();
});

test('the admin Work Order page shows the disclosure state', function () {
    $order = rpHeld();

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->get(route('admin.partner-work-orders.show', $order))
        ->assertInertia(fn ($page) => $page->where('order.founder_response', null)->where('order.is_related_party', true)->has('order.release_after'));
});

test('releasing twice notifies the firm once, and a suspended firm is never released', function () {
    Notification::fake();
    $order = rpHeld();
    $service = app(RelatedPartyDisclosure::class);

    expect($service->release($order, 'admin'))->toBeTrue()->and($service->release($order, 'admin'))->toBeFalse();
    Notification::assertSentTimes(PartnerWorkOrderIssuedNotification::class, 1);

    $held = rpHeld(null, PartnerFirm::factory()->relatedParty()->suspended()->create());
    $held->update(['release_after' => now()->subMinute()]);
    expect($service->releaseDue())->toBe(0)->and($held->fresh()->status)->toBe('held');

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.release', $held), ['override' => true])->assertSessionHasErrors('general');
});

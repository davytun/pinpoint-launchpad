<?php

use App\Models\Assessment;
use App\Models\AssessmentHoldDecision;
use App\Models\AuditAssignment;
use App\Models\Founder;
use App\Models\PartnerFinding;
use App\Models\PartnerRedFlag;
use App\Models\PartnerUser;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\AssessmentHoldResolvedNotification;
use App\Services\AssessmentService;
use App\Services\PartnerRedFlagService;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

function hdFlag(bool $restricted = false, ?Founder $founder = null): array
{
    $founder ??= Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1]);
    $user = PartnerUser::factory()->create(['partner_firm_id' => $order->partner_firm_id]);
    $flag = app(PartnerRedFlagService::class)->raise($order, $user, 'Possible sanctions exposure.', $restricted);

    return [$founder, $order, $flag, Assessment::where('founder_id', $founder->getKey())->first()];
}

function hdAdmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

function hdDecide(Founder $founder, string $decision = 'proceed', string $reason = 'Reviewed the evidence together.')
{
    return test()->post(route('admin.founders.assessment.hold.store', $founder), ['decision' => $decision, 'reason' => $reason]);
}

test('raising a red flag puts the founders assessment on hold', function () {
    Notification::fake();
    [, , , $assessment] = hdFlag();

    expect($assessment->hold_state)->toBe('on_hold')->and($assessment->on_hold)->toBeTrue()->and($assessment->hold_round)->toBe(1);
});

test('a red flag rating also holds, and keeps scoring zero', function () {
    Notification::fake();
    $founder = Founder::create(['email' => 'f@x.test', 'company_name' => 'Acme Ltd']);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1]);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'incorporation_good_standing', 'rating' => 'red_flag', 'finding' => 'x']);

    $assessment = app(AssessmentService::class)->syncLegal($order->load('founder'));

    expect($assessment->hold_state)->toBe('on_hold')->and($assessment->dimension_scores['Governance']['score'])->toBe(0);
});

test('one decision is not enough, and nobody can decide twice', function () {
    Notification::fake();
    [$founder, , , $assessment] = hdFlag();
    $first = hdAdmin();
    hdAdmin();

    $this->actingAs($first);
    hdDecide($founder)->assertRedirect()->assertSessionHasNoErrors();
    expect($assessment->fresh()->hold_state)->toBe('on_hold');

    hdDecide($founder)->assertSessionHasErrors('general');
    expect(AssessmentHoldDecision::count())->toBe(1);
});

test('two different superadmins agreeing to proceed lifts the hold for good', function () {
    Notification::fake();
    [$founder, $order, $flag, $assessment] = hdFlag();
    $a = hdAdmin();
    $b = hdAdmin();

    $this->actingAs($a);
    hdDecide($founder);
    auth()->forgetGuards();
    $this->actingAs($b);
    hdDecide($founder)->assertSessionHasNoErrors();

    $assessment->refresh();
    expect($assessment->hold_state)->toBe('cleared')->and($assessment->on_hold)->toBeFalse()->and($flag->fresh()->status)->toBe(PartnerRedFlag::STATUS_RESOLVED);
    Notification::assertSentTo($a, AssessmentHoldResolvedNotification::class);

    // A later recalculation does not put it back on hold.
    app(AssessmentService::class)->recalculate($assessment);
    expect($assessment->fresh()->hold_state)->toBe('cleared');

    // But a new red flag does, as a new round.
    $user = PartnerUser::factory()->create(['partner_firm_id' => $order->partner_firm_id]);
    app(PartnerRedFlagService::class)->raise($order, $user, 'Another matter.');
    expect($assessment->fresh()->hold_state)->toBe('on_hold')->and($assessment->fresh()->hold_round)->toBe(2);
});

test('disagreement keeps the hold until two agree, and asking the founder opens a new round', function () {
    Notification::fake();
    [$founder, , , $assessment] = hdFlag();
    $a = hdAdmin();
    $b = hdAdmin();
    $c = hdAdmin();

    $this->actingAs($a);
    hdDecide($founder, 'proceed');
    auth()->forgetGuards();
    $this->actingAs($b);
    hdDecide($founder, 'close_engagement');
    expect($assessment->fresh()->hold_state)->toBe('on_hold');

    auth()->forgetGuards();
    $this->actingAs($c);
    hdDecide($founder, 'close_engagement');
    expect($assessment->fresh()->hold_state)->toBe('closed')->and($assessment->fresh()->on_hold)->toBeFalse();
});

test('asking the founder keeps the hold and needs fresh decisions', function () {
    Notification::fake();
    [$founder, , , $assessment] = hdFlag();
    $a = hdAdmin();
    $b = hdAdmin();

    $this->actingAs($a);
    hdDecide($founder, 'ask_founder');
    auth()->forgetGuards();
    $this->actingAs($b);
    hdDecide($founder, 'ask_founder');

    $assessment->refresh();
    expect($assessment->hold_state)->toBe('awaiting_founder')->and($assessment->on_hold)->toBeTrue()->and($assessment->hold_round)->toBe(2);

    // Round two: the same people can decide again.
    auth()->forgetGuards();
    $this->actingAs($a);
    hdDecide($founder, 'proceed')->assertSessionHasNoErrors();
    expect(AssessmentHoldDecision::where('round', 2)->count())->toBe(1);
});

test('only superadmins can decide, and a held assessment is required', function () {
    Notification::fake();
    [$founder] = hdFlag();
    $analyst = User::factory()->create(['role' => 'analyst']);
    AuditAssignment::create(['analyst_id' => $analyst->id, 'founder_id' => $founder->id, 'assigned_by' => $analyst->id, 'assigned_at' => now()]);

    $this->actingAs($analyst);
    hdDecide($founder)->assertForbidden();

    $clean = Founder::create(['email' => 'c@x.test', 'company_name' => 'Clean Ltd']);
    $this->actingAs(hdAdmin());
    hdDecide($clean)->assertSessionHasErrors('general');
    hdDecide($founder, 'proceed', 'short')->assertSessionHasErrors('reason');
});

test('an analyst sees only that a restricted case is on hold', function () {
    Notification::fake();
    [$founder, , , $assessment] = hdFlag(true);
    $analyst = User::factory()->create(['role' => 'analyst']);
    AuditAssignment::create(['analyst_id' => $analyst->id, 'founder_id' => $founder->id, 'assigned_by' => $analyst->id, 'assigned_at' => now()]);
    $assessment->ratings()->create(['matter_key' => 'incorporation_good_standing', 'source' => 'legal', 'dimension' => 'Governance', 'rating' => 'red_flag', 'points' => 0, 'label' => 'Incorporation and good standing']);
    app(AssessmentService::class)->recalculate($assessment);

    $this->actingAs($analyst)->get(route('admin.founders.assessment.show', $founder))->assertInertia(fn ($page) => $page
        ->where('assessment.on_hold', true)->where('assessment.dimension_scores', [])->where('assessment.overall_score', null)
        ->where('rows.0.label', 'On hold')->where('rows.0.rating', 'on_hold')
        ->where('hold.decisions', [])->where('hold.can_decide', false)->where('hold.restricted', false));

    auth()->forgetGuards();
    $this->actingAs(hdAdmin())->get(route('admin.founders.assessment.show', $founder))->assertInertia(fn ($page) => $page
        ->where('rows.0.label', 'Incorporation and good standing')->where('hold.restricted', true)->where('hold.can_decide', true));
});

test('an analyst still sees an ordinary red flag rating', function () {
    Notification::fake();
    [$founder, , , $assessment] = hdFlag(false);
    $analyst = User::factory()->create(['role' => 'analyst']);
    AuditAssignment::create(['analyst_id' => $analyst->id, 'founder_id' => $founder->id, 'assigned_by' => $analyst->id, 'assigned_at' => now()]);
    $assessment->ratings()->create(['matter_key' => 'incorporation_good_standing', 'source' => 'legal', 'dimension' => 'Governance', 'rating' => 'red_flag', 'points' => 0, 'label' => 'Incorporation and good standing']);

    $this->actingAs($analyst)->get(route('admin.founders.assessment.show', $founder))
        ->assertInertia(fn ($page) => $page->where('rows.0.label', 'Incorporation and good standing')->where('hold.can_decide', false));
});

test('once the hold is cleared an analyst sees the restricted flag and its scores', function () {
    Notification::fake();
    [$founder, , , $assessment] = hdFlag(true);
    $analyst = User::factory()->create(['role' => 'analyst']);
    AuditAssignment::create(['analyst_id' => $analyst->id, 'founder_id' => $founder->id, 'assigned_by' => $analyst->id, 'assigned_at' => now()]);
    $assessment->ratings()->create(['matter_key' => 'incorporation_good_standing', 'source' => 'legal', 'dimension' => 'Governance', 'rating' => 'red_flag', 'points' => 0, 'label' => 'Incorporation and good standing']);
    app(AssessmentService::class)->recalculate($assessment);

    $this->actingAs(hdAdmin());
    hdDecide($founder, 'proceed');
    auth()->forgetGuards();
    $this->actingAs(hdAdmin());
    hdDecide($founder, 'proceed');
    expect($assessment->fresh()->hold_state)->toBe('cleared');

    auth()->forgetGuards();
    $this->actingAs($analyst)->get(route('admin.founders.assessment.show', $founder))->assertInertia(fn ($page) => $page
        ->where('assessment.on_hold', false)
        ->where('rows.0.label', 'Incorporation and good standing')->where('rows.0.rating', 'red_flag'));
});

test('a decision that arrives after the hold was resolved does not resolve it twice', function () {
    Notification::fake();
    [$founder, , , $assessment] = hdFlag();
    $a = hdAdmin();
    $b = hdAdmin();
    $c = hdAdmin();
    $stale = Assessment::find($assessment->id); // what the slower request still holds in memory

    $service = app(\App\Services\AssessmentHoldService::class);
    $service->record($assessment, $a, 'proceed', 'Reviewed the evidence together.');
    expect($service->record($assessment->fresh(), $b, 'proceed', 'Reviewed the evidence together.'))->toBe('proceed');

    expect($service->record($stale, $c, 'proceed', 'Reviewed the evidence together.'))->toBeNull();
    Notification::assertSentToTimes($a, AssessmentHoldResolvedNotification::class, 1);
    expect($assessment->fresh()->hold_state)->toBe('cleared');
});

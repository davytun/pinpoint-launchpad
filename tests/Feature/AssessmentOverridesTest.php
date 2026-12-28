<?php

use App\Models\Assessment;
use App\Models\AssessmentOverride;
use App\Models\AssessmentRating;
use App\Models\AuditLog;
use App\Models\Founder;
use App\Models\PartnerFinding;
use App\Models\PartnerWorkOrder;
use App\Models\User;
use App\Notifications\AssessmentOverrideRequestedNotification;
use App\Services\AssessmentService;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

function ovSetup(string $rating = 'material_gap'): array
{
    $founder = Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1]);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'incorporation_good_standing', 'rating' => $rating, 'finding' => 'x']);
    $assessment = app(AssessmentService::class)->syncLegal($order->load('founder'));

    return [$founder, $order, $assessment, $assessment->ratings()->first()];
}

function ovAdmin(): User
{
    return User::factory()->create(['role' => 'superadmin']);
}

function ovRequest(Founder $founder, AssessmentRating $rating, array $overrides = [])
{
    return test()->post(route('admin.founders.assessment.overrides.store', $founder), array_merge([
        'rating_id' => $rating->id, 'to_rating' => 'verified', 'reason' => 'The registry extract confirms good standing.',
    ], $overrides));
}

test('a requested change does not move the score until a different superadmin approves it', function () {
    Notification::fake();
    [$founder, , $assessment, $rating] = ovSetup('material_gap');
    $requester = ovAdmin();
    $approver = ovAdmin();

    $this->actingAs($requester);
    ovRequest($founder, $rating)->assertRedirect()->assertSessionHasNoErrors();

    $override = AssessmentOverride::first();
    expect($override->status)->toBe('pending')->and($rating->fresh()->rating)->toBe('material_gap')
        ->and($assessment->fresh()->dimension_scores['Governance']['score'])->toBe(25);
    Notification::assertSentTo($approver, AssessmentOverrideRequestedNotification::class);
    Notification::assertNotSentTo($requester, AssessmentOverrideRequestedNotification::class);

    // The requester cannot approve their own request.
    $this->post(route('admin.assessment-overrides.approve', $override))->assertSessionHasErrors('general');
    expect($override->fresh()->status)->toBe('pending');

    auth()->forgetGuards();
    $this->actingAs($approver)->post(route('admin.assessment-overrides.approve', $override))->assertSessionHasNoErrors();

    $rating->refresh();
    expect($override->fresh()->status)->toBe('approved')->and($override->fresh()->decided_by)->toBe($approver->id)
        ->and($rating->rating)->toBe('verified')->and($rating->original_rating)->toBe('material_gap')->and($rating->overridden_at)->not->toBeNull()
        ->and($assessment->fresh()->dimension_scores['Governance']['score'])->toBe(100)
        ->and(AuditLog::whereIn('event', ['admin.assessment.override_requested', 'admin.assessment.override_approved'])->count())->toBe(2);
});

test('rejecting needs a reason and leaves the rating alone', function () {
    Notification::fake();
    [$founder, , , $rating] = ovSetup();
    $this->actingAs(ovAdmin());
    ovRequest($founder, $rating);
    $override = AssessmentOverride::first();

    auth()->forgetGuards();
    $this->actingAs(ovAdmin())->post(route('admin.assessment-overrides.reject', $override))->assertSessionHasErrors('note');
    $this->post(route('admin.assessment-overrides.reject', $override), ['note' => 'Extract is out of date.'])->assertSessionHasNoErrors();

    expect($override->fresh()->status)->toBe('rejected')->and($rating->fresh()->rating)->toBe('material_gap');

    // A decided request cannot be decided again.
    $this->post(route('admin.assessment-overrides.approve', $override))->assertSessionHasErrors('general');
    expect($rating->fresh()->rating)->toBe('material_gap');
});

test('an approved override survives a later sync of the firm findings', function () {
    Notification::fake();
    [$founder, $order, $assessment, $rating] = ovSetup();
    $this->actingAs(ovAdmin());
    ovRequest($founder, $rating);
    auth()->forgetGuards();
    $this->actingAs(ovAdmin())->post(route('admin.assessment-overrides.approve', AssessmentOverride::first()));

    app(AssessmentService::class)->syncLegal($order->load('founder'));

    expect($rating->fresh()->rating)->toBe('verified');
});

test('the rules: legal only, no red flags, a real change, one pending request at a time', function () {
    Notification::fake();
    [$founder, , $assessment, $rating] = ovSetup();
    $this->actingAs(ovAdmin());

    ovRequest($founder, $rating, ['to_rating' => 'red_flag'])->assertSessionHasErrors('general');
    ovRequest($founder, $rating, ['to_rating' => 'material_gap'])->assertSessionHasErrors('to_rating');
    ovRequest($founder, $rating, ['reason' => 'short'])->assertSessionHasErrors('reason');

    $commercial = AssessmentRating::create(['assessment_id' => $assessment->id, 'matter_key' => 'revenue_tie_out', 'source' => 'commercial', 'dimension' => 'Alignment', 'rating' => 'verified']);
    $this->post(route('admin.founders.assessment.overrides.store', $founder), ['rating_id' => $commercial->id, 'to_rating' => 'minor_gap', 'reason' => 'Not a legal matter at all.'])->assertNotFound();

    ovRequest($founder, $rating)->assertSessionHasNoErrors();
    ovRequest($founder, $rating, ['to_rating' => 'minor_gap'])->assertSessionHasErrors('general');
    expect(AssessmentOverride::count())->toBe(1);

    // A red flag rating cannot be changed here.
    $flag = AssessmentRating::create(['assessment_id' => $assessment->id, 'matter_key' => 'share_register_cap_table', 'source' => 'legal', 'dimension' => 'Governance', 'rating' => 'red_flag']);
    ovRequest($founder, $flag)->assertSessionHasErrors('general');
});

test('only superadmins can decide, and an unassigned analyst cannot request', function () {
    Notification::fake();
    [$founder, , , $rating] = ovSetup();
    $this->actingAs(ovAdmin());
    ovRequest($founder, $rating);
    $override = AssessmentOverride::first();

    auth()->forgetGuards();
    $analyst = User::factory()->create(['role' => 'analyst']);
    $this->actingAs($analyst)->post(route('admin.assessment-overrides.approve', $override))->assertForbidden();
    ovRequest($founder, $rating)->assertForbidden();
    expect($override->fresh()->status)->toBe('pending');
});

test('the assessment page lists every rating with its source, not verified labels and who can decide', function () {
    Notification::fake();
    [$founder, , $assessment, $rating] = ovSetup('not_verifiable');
    $requester = ovAdmin();
    $this->actingAs($requester);
    ovRequest($founder, $rating);

    $this->get(route('admin.founders.assessment.show', $founder))->assertInertia(fn ($page) => $page
        ->where('rows.0.source', 'Law firm')->where('rows.0.rating_label', 'Not verified')->where('rows.0.pending', true)
        ->where('overrides.0.status', 'pending')->where('overrides.0.can_decide', false));

    auth()->forgetGuards();
    $this->actingAs(ovAdmin())->get(route('admin.founders.assessment.show', $founder))
        ->assertInertia(fn ($page) => $page->where('overrides.0.can_decide', true));
});

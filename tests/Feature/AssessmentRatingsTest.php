<?php

use App\Models\Assessment;
use App\Models\AuditAssignment;
use App\Models\DiagnosticQuestion;
use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\PartnerFinding;
use App\Models\PartnerWorkOrder;
use App\Models\ScoringWeightSet;
use App\Models\User;
use App\Services\AssessmentService;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

function arFounder(array $attributes = []): Founder
{
    return Founder::create(array_merge(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd'], $attributes));
}

function arOrder(Founder $founder, int $stage = 2, array $attributes = []): PartnerWorkOrder
{
    return PartnerWorkOrder::factory()->accepted()->create(array_merge(['founder_id' => $founder->getKey(), 'stage' => $stage], $attributes));
}

function arFinding(PartnerWorkOrder $order, string $matter, string $rating): void
{
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => $matter, 'rating' => $rating, 'finding' => 'x']);
}

test('accepting findings copies the firm ratings onto the founders assessment and scores them', function () {
    Notification::fake();
    ScoringWeightSet::create(['weights' => ['Governance' => 50, 'Potential' => 50]]);
    $founder = arFounder();
    $order = arOrder($founder, 1, ['findings_submitted_at' => now()]);
    arFinding($order, 'incorporation_good_standing', 'verified');   // Governance
    arFinding($order, 'share_register_cap_table', 'minor_gap');     // Governance
    arFinding($order, 'founder_ip_assignments', 'material_gap');    // Potential

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))
        ->post(route('admin.partner-work-orders.findings.accept', $order))->assertSessionHasNoErrors();

    $assessment = Assessment::where('founder_id', $founder->getKey())->first();
    expect($assessment->ratings()->where('source', 'legal')->count())->toBe(3)
        ->and($assessment->dimension_scores['Governance']['score'])->toBe(83) // (100 + 65) / 2 = 82.5
        ->and($assessment->dimension_scores['Potential']['score'])->toBe(25)
        ->and($assessment->overall_score)->toBe(54) // (83 + 25) / 2
        ->and($assessment->band)->toBe('building_foundations')
        ->and($assessment->on_hold)->toBeFalse();
});

test('a red flag in the findings puts the assessment on hold', function () {
    $founder = arFounder();
    $order = arOrder($founder, 1);
    arFinding($order, 'incorporation_good_standing', 'red_flag');

    $assessment = app(AssessmentService::class)->syncLegal($order->load('founder'));

    expect($assessment->on_hold)->toBeTrue()->and($assessment->dimension_scores['Governance']['score'])->toBe(0);
});

test('stage three legal ratings are kept per market', function () {
    $founder = arFounder();
    $ng = arOrder($founder, 3, ['jurisdictions' => ['Nigeria']]);
    $ke = arOrder($founder, 3, ['jurisdictions' => ['Kenya']]);
    arFinding($ng, 'ip_registrations_each_market', 'verified');
    arFinding($ke, 'ip_registrations_each_market', 'material_gap');

    $service = app(AssessmentService::class);
    $service->syncLegal($ng->load('founder'));
    $assessment = $service->syncLegal($ke->load('founder'));

    expect($assessment->ratings()->where('matter_key', 'ip_registrations_each_market')->count())->toBe(2)
        ->and($assessment->dimension_scores['Potential']['score'])->toBe(63); // (100 + 25) / 2 = 62.5
});

test('syncing twice does not duplicate ratings', function () {
    $founder = arFounder();
    $order = arOrder($founder, 1);
    arFinding($order, 'incorporation_good_standing', 'verified');

    $service = app(AssessmentService::class);
    $service->syncLegal($order->load('founder'));
    $assessment = $service->syncLegal($order->load('founder'));

    expect($assessment->ratings()->count())->toBe(1)->and(Assessment::count())->toBe(1);
});

test('self-scan answers map best, next and the rest to 100, 65 and 25', function () {
    $options = [
        ['letter' => 'A', 'points' => 0], ['letter' => 'B', 'points' => 1], ['letter' => 'C', 'points' => 3], ['letter' => 'D', 'points' => 4],
    ];
    $service = app(AssessmentService::class);

    expect($service->selfScanRating($options, 'D'))->toBe('verified')
        ->and($service->selfScanRating($options, 'C'))->toBe('minor_gap')
        ->and($service->selfScanRating($options, 'B'))->toBe('material_gap')
        ->and($service->selfScanRating($options, 'A'))->toBe('material_gap')
        ->and($service->selfScanRating($options, 'Z'))->toBeNull();
});

test('self-scan covers only the dimensions its stage allows', function () {
    $mk = fn (string $pillar) => DiagnosticQuestion::create([
        'pillar' => $pillar, 'question_text' => "Q $pillar", 'order' => 1, 'is_active' => true,
        'options' => [['letter' => 'A', 'points' => 0], ['letter' => 'B', 'points' => 4]],
    ]);
    $agility = $mk('agility');
    $risk = $mk('risk');
    $session = DiagnosticSession::create([
        'email' => 's@x.test', 'pillar_scores' => [], 'answers' => [
            ['question_id' => $agility->id, 'answer' => 'B'], ['question_id' => $risk->id, 'answer' => 'B'],
        ],
    ]);
    $founder = arFounder(['diagnostic_session_id' => $session->id]);

    // Stage 2: Agility and Network only, so the Risk answer is not used.
    arOrder($founder, 2);
    $assessment = app(AssessmentService::class)->syncSelfScan($founder->fresh());

    expect($assessment->ratings()->where('source', 'self_scan')->pluck('dimension')->all())->toBe(['Agility'])
        ->and($assessment->dimension_scores['Agility']['score'])->toBe(100);
});

test('an analyst saves commercial ratings and extras and the scores update', function () {
    $founder = arFounder();
    arOrder($founder, 2);
    $analyst = User::factory()->create(['role' => 'analyst']);
    AuditAssignment::create(['analyst_id' => $analyst->id, 'founder_id' => $founder->id, 'assigned_by' => $analyst->id, 'assigned_at' => now()]);

    $this->actingAs($analyst)->put(route('admin.founders.assessment.commercial', $founder), [
        'ratings' => ['revenue_tie_out' => 'verified', 'unit_economics' => 'minor_gap', 'burn_runway' => null],
        'extras' => [['label' => 'Net revenue retention', 'rating' => 'material_gap']],
    ])->assertSessionHasNoErrors();

    $assessment = Assessment::first();
    // Alignment: revenue 100, unit economics 65, extra 25 -> 63.33
    expect($assessment->dimension_scores['Alignment']['score'])->toBe(63)
        ->and($assessment->ratings()->where('matter_key', 'extra_1')->value('label'))->toBe('Net revenue retention');

    // Clearing a rating and the extras removes them.
    $this->put(route('admin.founders.assessment.commercial', $founder), ['ratings' => ['revenue_tie_out' => null], 'extras' => []]);
    expect($assessment->ratings()->where('source', 'commercial')->where('matter_key', 'revenue_tie_out')->exists())->toBeFalse()
        ->and($assessment->ratings()->where('matter_key', 'extra_1')->exists())->toBeFalse();
});

test('analysts cannot give a red flag, add too many extras or touch an unassigned founder', function () {
    $founder = arFounder();
    arOrder($founder, 2);
    $analyst = User::factory()->create(['role' => 'analyst']);

    // Not assigned: forbidden.
    $this->actingAs($analyst)->put(route('admin.founders.assessment.commercial', $founder), ['ratings' => [], 'extras' => []])->assertForbidden();
    $this->get(route('admin.founders.assessment.show', $founder))->assertForbidden();

    $admin = User::factory()->create(['role' => 'superadmin']);
    $this->actingAs($admin)->put(route('admin.founders.assessment.commercial', $founder), ['ratings' => ['revenue_tie_out' => 'red_flag'], 'extras' => []])
        ->assertSessionHasErrors('ratings.revenue_tie_out');
    $this->put(route('admin.founders.assessment.commercial', $founder), [
        'ratings' => [], 'extras' => array_fill(0, 3, ['label' => 'm', 'rating' => 'verified']),
    ])->assertSessionHasErrors('extras');
});

test('only analysts and superadmins can use the assessment page, and a final assessment is locked', function () {
    $founder = arFounder();
    arOrder($founder, 2);

    $this->actingAs(User::factory()->create(['role' => 'compliance']))->get(route('admin.founders.assessment.show', $founder))->assertRedirect();

    $admin = User::factory()->create(['role' => 'superadmin']);
    $this->actingAs($admin)->get(route('admin.founders.assessment.show', $founder))
        ->assertInertia(fn ($page) => $page->where('editable', true)->has('matters', 5)->where('assessment.weights_missing', true));

    Assessment::first()->update(['status' => 'final']);
    // A final assessment leaves the draft lookup empty, so a new draft version opens instead of editing the final one.
    $this->get(route('admin.founders.assessment.show', $founder))->assertInertia(fn ($page) => $page->where('assessment.version', 2));
    expect(Assessment::where('status', 'final')->count())->toBe(1);
});

test('a chosen Self-Scan rating overrides the rank, and only a superadmin can set it', function () {
    $options = [
        ['letter' => 'A', 'text' => 'a', 'points' => 0],
        ['letter' => 'B', 'text' => 'b', 'points' => 3, 'assessment_rating' => 'material_gap'],
    ];
    $service = app(App\Services\AssessmentService::class);
    expect($service->selfScanRating($options, 'B'))->toBe('material_gap')
        ->and($service->selfScanRating($options, 'A'))->toBe('minor_gap');

    $question = App\Models\DiagnosticQuestion::create([
        'pillar' => 'agility', 'question_text' => 'Q?', 'order' => 99, 'is_active' => true,
        'options' => [['letter' => 'A', 'text' => 'a', 'points' => 0], ['letter' => 'B', 'text' => 'b', 'points' => 3]],
    ]);
    $payload = ['question_text' => 'Q?', 'sub_text' => null, 'points' => 1, 'is_active' => true];

    $this->actingAs(App\Models\User::factory()->create(['role' => 'analyst']))
        ->patch(route('admin.questions.update', $question), $payload + ['score_map' => ['B' => 'verified']])->assertRedirect();
    expect($question->fresh()->options[1])->not->toHaveKey('assessment_rating');

    $this->actingAs(App\Models\User::factory()->create(['role' => 'superadmin']))
        ->patch(route('admin.questions.update', $question), $payload + ['score_map' => ['A' => 'minor_gap', 'B' => '']])->assertRedirect();
    expect($question->fresh()->options[0]['assessment_rating'])->toBe('minor_gap')
        ->and($question->fresh()->options[1])->not->toHaveKey('assessment_rating');

    $this->patch(route('admin.questions.update', $question), $payload + ['score_map' => ['A' => 'bogus']])->assertSessionHasErrors('score_map.A');
});


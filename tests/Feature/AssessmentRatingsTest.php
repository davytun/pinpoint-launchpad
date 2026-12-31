<?php

use App\Models\Assessment;
use App\Models\AuditAssignment;
use App\Models\DiagnosticQuestion;
use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\PartnerFinding;
use App\Models\PartnerWorkOrder;
use App\Models\Report;
use App\Models\ScoringWeightSet;
use App\Models\User;
use App\Services\AssessmentService;
use App\Support\AnalystMatters;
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

test('Self-Scan answers never reach the assessment', function () {
    $question = DiagnosticQuestion::create([
        'pillar' => 'agility', 'question_text' => 'Q', 'order' => 1, 'is_active' => true,
        'options' => [['letter' => 'A', 'points' => 0], ['letter' => 'B', 'points' => 4]],
    ]);
    $session = DiagnosticSession::create(['email' => 's@x.test', 'pillar_scores' => [], 'answers' => [['question_id' => $question->id, 'answer' => 'B']]]);
    $founder = arFounder(['diagnostic_session_id' => $session->id]);
    arOrder($founder, 1);

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->get(route('admin.founders.assessment.show', $founder))
        ->assertInertia(fn ($page) => $page->has('sources', 2)->has('rows', 0));
    expect(Assessment::first()->ratings()->count())->toBe(0);
});

test('the analyst rates the areas each stage needs, and other stages areas are ignored', function () {
    $areas = fn (int $stage) => collect(AnalystMatters::forStage($stage))->filter(AnalystMatters::isArea(...))->countBy('dimension')->all();

    expect($areas(1))->toBe(['Agility' => 3, 'Alignment' => 3, 'Operations' => 3, 'Network' => 4])
        ->and($areas(2))->toBe(['Agility' => 4, 'Network' => 6])
        ->and($areas(3))->toBe(['Agility' => 1, 'Network' => 1]);

    $founder = arFounder();
    arOrder($founder, 2);
    $service = app(AssessmentService::class);
    $assessment = $service->saveCommercial($service->forFounder($founder), ['pia_a1' => 'minor_gap', 'pia_a2' => 'verified', 'pia_o1' => 'verified', 'pia_p1' => 'verified'], []);

    expect($assessment->dimension_scores['Agility']['score'])->toBe(83) // (65 + 100) / 2 = 82.5: one rating per topic, averaged
        ->and($assessment->dimension_scores)->not->toHaveKey('Operations')->not->toHaveKey('Potential');
});

test('the migration drops old Self-Scan ratings and recalculates, but leaves an issued report alone', function () {
    ScoringWeightSet::create(['weights' => ['Governance' => 50, 'Agility' => 50]]);
    $make = function () {
        $founder = arFounder();
        $order = arOrder($founder, 1);
        arFinding($order, 'incorporation_good_standing', 'verified');
        $assessment = app(AssessmentService::class)->syncLegal($order->load('founder'));
        $assessment->ratings()->create(['matter_key' => 'self_scan_1', 'source' => 'self_scan', 'dimension' => 'Agility', 'rating' => 'material_gap', 'points' => 25, 'not_applicable' => false]);
        $assessment->update(['overall_score' => 63, 'band' => 'investment_worthy']);

        return $assessment;
    };
    $draft = $make();
    $issued = $make();
    Report::create(['founder_id' => $issued->founder_id, 'assessment_id' => $issued->id, 'version' => 1, 'status' => Report::FINAL, 'report_number' => 'PP-2026-0001']);

    (require glob(database_path('migrations/*_remove_self_scan_ratings_from_assessments.php'))[0])->up();

    expect($draft->fresh()->overall_score)->toBe(100)->and($draft->ratings()->where('source', 'self_scan')->exists())->toBeFalse()
        ->and($issued->fresh()->overall_score)->toBe(63)->and($issued->ratings()->where('source', 'self_scan')->exists())->toBeTrue();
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
        ->assertInertia(fn ($page) => $page->where('editable', true)->has('matters', 15)->where('assessment.weights_missing', true));

    Assessment::first()->update(['status' => 'final']);
    // A final assessment leaves the draft lookup empty, so a new draft version opens instead of editing the final one.
    $this->get(route('admin.founders.assessment.show', $founder))->assertInertia(fn ($page) => $page->where('assessment.version', 2));
    expect(Assessment::where('status', 'final')->count())->toBe(1);
});

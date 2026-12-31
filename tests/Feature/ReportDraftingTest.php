<?php

use App\Models\AuditAssignment;
use App\Models\Founder;
use App\Models\PartnerFinding;
use App\Models\PartnerWorkOrder;
use App\Models\Report;
use App\Models\ScoringWeightSet;
use App\Models\User;
use App\Services\AssessmentService;
use App\Services\ReportService;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

/** A founder whose legal review is accepted and rated, with weights saved: ready to draft. */
function rpReady(): Founder
{
    ScoringWeightSet::firstOrCreate([], ['weights' => ['Potential' => 20, 'Agility' => 10, 'Risk' => 20, 'Alignment' => 15, 'Governance' => 15, 'Operations' => 10, 'Network' => 10]]);
    $founder = Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1, 'findings_submitted_at' => now(), 'findings_accepted_at' => now()]);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'incorporation_good_standing', 'rating' => 'verified', 'finding' => 'x']);
    app(AssessmentService::class)->syncLegal($order->load('founder'));
    rateAnalystAreas($founder);

    return $founder;
}

test('a founder with accepted findings, no hold and saved weights can start a report', function () {
    $founder = rpReady();

    expect(app(ReportService::class)->blockers($founder))->toBe([]);
});

test('each gate blocks drafting with a plain reason', function () {
    $service = app(ReportService::class);

    // Nothing at all.
    $bare = Founder::create(['email' => 'b@x.test', 'company_name' => 'Bare Ltd']);
    expect(implode(' ', $service->blockers($bare)))->toContain('Nothing has been rated')->toContain('no legal review')->toContain('weights');

    // An order whose findings are not accepted yet.
    $founder = rpReady();
    $open = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1]);
    expect(implode(' ', $service->blockers($founder)))->toContain("Work Order {$open->reference}: findings are not accepted");

    // An area the analyst has not rated.
    $unrated = rpReady();
    app(AssessmentService::class)->saveCommercial(app(AssessmentService::class)->forFounder($unrated), ['pia_a1' => null], []);
    expect($service->blockers($unrated))->toBe(['The analyst has not rated: Learning system and experiment cadence.']);

    // A hold.
    $held = rpReady();
    $assessment = app(AssessmentService::class)->forFounder($held);
    $assessment->update(['hold_state' => 'on_hold', 'on_hold' => true]);
    expect(implode(' ', $service->blockers($held)))->toContain('on hold');
    $assessment->update(['hold_state' => 'closed', 'on_hold' => false]);
    expect(implode(' ', $service->blockers($held)))->toContain('closed');
});

test('creating a report numbers it, records the weights version and the first event', function () {
    $founder = rpReady();
    $admin = User::factory()->create(['role' => 'superadmin']);

    $report = app(ReportService::class)->create($founder, $admin->id);

    expect($report->report_number)->toBe('PP-'.now()->year.'-0001')->and($report->version)->toBe(1)->and($report->status)->toBe('draft')
        ->and($report->weight_set_id)->toBe(ScoringWeightSet::active()->id)->and($report->events()->first()->event)->toBe('report.created');

    // Only one open report per founder, and numbers keep counting.
    expect(fn () => app(ReportService::class)->create($founder, $admin->id))->toThrow(DomainException::class, 'already open');
    $second = rpReady();
    expect(app(ReportService::class)->create($second, $admin->id)->report_number)->toBe('PP-'.now()->year.'-0002');
});

test('the start button creates the report, and blocked founders get the reasons', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => 'superadmin']);
    $bare = Founder::create(['email' => 'b@x.test', 'company_name' => 'Bare Ltd']);

    $this->actingAs($admin)->post(route('admin.reports.store', $bare))->assertSessionHasErrors('general');
    expect(Report::count())->toBe(0);

    $ready = rpReady();
    $this->post(route('admin.reports.store', $ready))->assertRedirect()->assertSessionHasNoErrors();
    $report = Report::first();
    expect($report->status)->toBe('draft');

    $this->get(route('admin.reports.show', $report))->assertOk()
        ->assertInertia(fn ($page) => $page->where('report.number', $report->report_number)->has('events', 1));
    $this->get(route('admin.founders.assessment.show', $ready))->assertInertia(fn ($page) => $page->where('report.open', $report->id));
});

test('analysts only see reports for founders assigned to them', function () {
    $founder = rpReady();
    $report = app(ReportService::class)->create($founder, User::factory()->create(['role' => 'superadmin'])->id);
    $analyst = User::factory()->create(['role' => 'analyst']);

    $this->actingAs($analyst)->get(route('admin.reports.show', $report))->assertForbidden();
    $this->post(route('admin.reports.store', $founder))->assertForbidden();
    $this->get(route('admin.reports.index'))->assertInertia(fn ($page) => $page->has('reports', 0));

    AuditAssignment::create(['analyst_id' => $analyst->id, 'founder_id' => $founder->id, 'assigned_by' => $analyst->id, 'assigned_at' => now()]);
    auth()->forgetGuards();
    $this->actingAs($analyst)->get(route('admin.reports.show', $report))->assertOk();
    $this->get(route('admin.reports.index'))->assertInertia(fn ($page) => $page->has('reports', 1));
});

test('other staff roles cannot reach reports', function () {
    $this->actingAs(User::factory()->create(['role' => 'compliance']))->get(route('admin.reports.index'))->assertRedirect();
});

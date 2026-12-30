<?php

use App\Models\AssessmentRating;
use App\Models\Founder;
use App\Models\FounderDocument;
use App\Models\PartnerFinding;
use App\Models\PartnerFirm;
use App\Models\PartnerRedFlag;
use App\Models\PartnerWorkOrder;
use App\Models\PartnerWorkOrderDocument;
use App\Models\Report;
use App\Models\ScoringWeightSet;
use App\Models\User;
use App\Services\AssessmentHoldService;
use App\Services\AssessmentService;
use App\Services\ReportBuilder;
use App\Services\ReportService;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

/**
 * A founder with an accepted legal review: governance verified, IP a material gap, licence a red flag.
 *
 * @return array{0: Report, 1: PartnerWorkOrder, 2: Founder}
 */
function rsReport(?PartnerFirm $firm = null, array $ratings = [], ?string $restrictedMatter = null): array
{
    ScoringWeightSet::firstOrCreate([], ['weights' => ['Potential' => 20, 'Agility' => 10, 'Risk' => 20, 'Alignment' => 15, 'Governance' => 15, 'Operations' => 10, 'Network' => 10]]);
    $founder = Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']);
    $order = PartnerWorkOrder::factory()->accepted()->create([
        'founder_id' => $founder->getKey(), 'stage' => 1, 'findings_submitted_at' => now(), 'findings_accepted_at' => now(),
        'partner_firm_id' => ($firm ?? PartnerFirm::factory()->create(['name' => 'Adeyemi & Partners']))->getKey(),
    ]);
    $ratings = $ratings ?: ['incorporation_good_standing' => 'verified', 'founder_ip_assignments' => 'material_gap', 'annual_returns_filings' => 'minor_gap'];
    foreach ($ratings as $matter => $rating) {
        PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => $matter, 'rating' => $rating, 'finding' => "Finding for {$matter}.", 'evidence' => "Evidence {$matter}"]);
    }
    if ($restrictedMatter) {
        PartnerRedFlag::create(['partner_work_order_id' => $order->id, 'matter_key' => $restrictedMatter, 'raised_by' => 'x', 'raised_at' => now(), 'summary' => 'Sanctions exposure', 'is_restricted' => true, 'status' => 'open']);
    }
    app(AssessmentService::class)->syncLegal($order->load('founder'));
    $assessment = rateAnalystAreas($founder);
    // A red flag holds the report until two superadmins decide; these tests start after that decision.
    $assessment->update(['hold_state' => 'cleared', 'on_hold' => false, 'cleared_keys' => app(AssessmentHoldService::class)->flagKeys($assessment)]);
    $report = app(ReportService::class)->create($founder, User::factory()->create(['role' => 'superadmin'])->id);

    return [$report, $order, $founder];
}

test('creating a report builds every section', function () {
    [$report] = rsReport();

    expect($report->sections()->count())->toBe(count(config('report.sections')));
    $view = app(ReportBuilder::class)->founderView($report);

    expect(array_keys($view))->toBe(array_keys(config('report.sections')))
        ->and($view['cover']['auto']['company'])->toBe('Acme Ltd')
        ->and($view['cover']['auto']['footer'])->toBe('Confidential - prepared for Acme Ltd')
        ->and(collect($view['legal']['auto'])->pluck('matter')->all())->toContain('Founder IP assignments');
});

test('legal findings carry the firms text, and open matters are ranked worst first', function () {
    [$report] = rsReport();
    $view = app(ReportBuilder::class)->founderView($report);

    $ip = collect($view['legal']['auto'])->firstWhere('key', 'founder_ip_assignments');
    expect($ip['finding'])->toBe('Finding for founder_ip_assignments.')->and($ip['rating_label'])->toBe('Material gap');
    expect(collect($view['open_matters']['auto'])->pluck('matter')->all())->toBe(['Founder IP assignments', 'Annual returns and statutory filings']);
});

test('areas rated from the founders answers score but are not listed as findings or open matters', function () {
    [$report, , $founder] = rsReport();
    rateAnalystAreas($founder, 'material_gap');
    app(ReportBuilder::class)->build($report->fresh());
    $view = app(ReportBuilder::class)->founderView($report->fresh());

    expect(collect($view['dimensions']['auto'])->firstWhere('dimension', 'Agility')['score'])->toBe(25)
        ->and($view['commercial']['auto'])->toBe([])
        ->and(collect($view['open_matters']['auto'])->pluck('matter')->all())->not->toContain('Agility');
});

test('a restricted flag never reaches the founder view', function () {
    [$report] = rsReport(null, ['incorporation_good_standing' => 'verified', 'primary_operating_licence' => 'red_flag'], 'primary_operating_licence');

    app(ReportBuilder::class)->build($report->fresh());
    $json = json_encode(app(ReportBuilder::class)->founderView($report->fresh()));

    expect($json)->not->toContain('Primary operating licence')->not->toContain('Sanctions')->not->toContain('primary_operating_licence')
        ->and($json)->toContain('Incorporation and good standing');
});

test('an ordinary red flag is shown, and the summary must name it', function () {
    [$report] = rsReport(null, ['incorporation_good_standing' => 'red_flag', 'founder_ip_assignments' => 'material_gap']);
    $builder = app(ReportBuilder::class);

    expect(json_encode($builder->founderView($report)))->toContain('Incorporation and good standing');
    expect($builder->issues($report))->toBe(['Write the readiness summary.']);

    $builder->saveText($report, ['summary' => 'We found a gap in Founder IP assignments.', 'actions' => ['Fix it']]);
    expect($builder->issues($report))->toBe(['The summary does not name: Incorporation and good standing.']);

    $builder->saveText($report, ['summary' => 'Incorporation and good standing is a red flag; Founder IP assignments is a material gap.', 'actions' => []]);
    expect($builder->issues($report))->toBe(['Add at least one action to the action plan.']);

    $builder->saveText($report, ['summary' => 'Incorporation and good standing is a red flag; Founder IP assignments is a material gap.', 'actions' => ['Fix it']]);
    expect($builder->issues($report))->toBe([]);
});

test('the law firm is never named to the founder, even when related or in a report saved earlier', function () {
    [$plain] = rsReport();
    [$related] = rsReport(PartnerFirm::factory()->relatedParty()->create(['name' => 'Kin Law']));
    $builder = app(ReportBuilder::class);

    expect(json_encode($builder->founderView($plain)))->not->toContain('Adeyemi')
        ->and(json_encode($builder->founderView($related)))->not->toContain('Kin Law');

    $cover = $related->sections()->where('section_key', 'cover')->first();
    $content = $cover->content;
    $content['auto']['legal_review_firm'] = 'Kin Law';
    $cover->update(['content' => $content]);

    expect(json_encode(app(ReportBuilder::class)->founderView($related->fresh())))->not->toContain('Kin Law');
});

test('an overridden rating reads Pinpoint assessment and drops the firms finding text', function () {
    [$report, , $founder] = rsReport();
    $rating = AssessmentRating::where('matter_key', 'founder_ip_assignments')->first();
    $rating->update(['rating' => 'verified', 'original_rating' => 'material_gap', 'overridden_at' => now(), 'points' => 100]);

    app(ReportBuilder::class)->build($report->fresh());
    $row = collect(app(ReportBuilder::class)->founderView($report->fresh())['legal']['auto'])->firstWhere('key', 'founder_ip_assignments');

    expect($row['source'])->toBe('Pinpoint assessment')->and($row['finding'])->toBeNull()->and($row['rating_label'])->toBe('Verified');
});

test('analyst text survives a rebuild, and a rebuild picks up changed ratings', function () {
    [$report, , $founder] = rsReport();
    $builder = app(ReportBuilder::class);
    $builder->saveText($report, ['summary' => 'Kept.', 'actions' => ['One']]);

    app(AssessmentService::class)->saveCommercial(app(AssessmentService::class)->forFounder($founder), [], []);
    AssessmentRating::where('matter_key', 'incorporation_good_standing')->update(['rating' => 'material_gap', 'points' => 25]);
    app(AssessmentService::class)->recalculate(app(AssessmentService::class)->forFounder($founder));
    $builder->build($report->fresh());

    $view = $builder->founderView($report->fresh());
    expect($view['summary']['text']['body'])->toBe('Kept.')->and($view['action_plan']['text']['items'])->toBe(['One'])
        ->and(collect($view['legal']['auto'])->firstWhere('key', 'incorporation_good_standing')['rating_label'])->toBe('Material gap');
});

test('the appendix lists the documents the firm reviewed', function () {
    [$report, $order, $founder] = rsReport();
    $doc = FounderDocument::create(['founder_id' => $founder->id, 'category' => 'legal', 'visibility' => 'private', 'original_filename' => 'Certificate.pdf', 'stored_filename' => 's', 'file_path' => 'p', 'file_size' => 1, 'mime_type' => 'application/pdf', 'extension' => 'pdf']);
    PartnerWorkOrderDocument::forceCreate(['partner_work_order_id' => $order->id, 'founder_document_id' => $doc->id]);

    app(ReportBuilder::class)->build($report->fresh());

    expect(app(ReportBuilder::class)->founderView($report->fresh())['appendix']['auto'][0]['name'])->toBe('Certificate.pdf');
});

test('the staff page saves analyst text and refreshes, only while a draft', function () {
    [$report] = rsReport();
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)->put(route('admin.reports.update', $report), ['summary' => 'Summary text.', 'actions' => ['Do this', ''], 'observations' => []])
        ->assertRedirect()->assertSessionHasNoErrors();
    $this->post(route('admin.reports.rebuild', $report))->assertRedirect()->assertSessionHasNoErrors();

    $this->get(route('admin.reports.show', $report))->assertInertia(fn ($page) => $page
        ->has('sections', 12)->where('editable', true)->where('sections.2.text.body', 'Summary text.')->where('sections.7.text.items', ['Do this']));

    $report->update(['status' => 'final']);
    $this->put(route('admin.reports.update', $report), ['summary' => 'x'])->assertSessionHasErrors('general');
    $this->post(route('admin.reports.rebuild', $report))->assertSessionHasErrors('general');
});

test('eligibility explains why a report is not eligible yet', function () {
    [$report] = rsReport();
    $view = app(ReportBuilder::class)->founderView($report)['verified_profile']['auto'];

    expect($view['eligible'])->toBeFalse()->and(implode(' ', $view['reasons']))->toContain('report is not final');
});

test('dimension scores in the founder view carry no red flag counts', function () {
    [$report] = rsReport(null, ['incorporation_good_standing' => 'verified', 'primary_operating_licence' => 'red_flag'], 'primary_operating_licence');

    $dimensions = app(ReportBuilder::class)->founderView($report->fresh())['dimensions']['auto'];

    expect($dimensions)->not->toBeEmpty()
        ->and(collect($dimensions)->every(fn ($d) => array_keys($d) === ['dimension', 'score', 'matters']))->toBeTrue()
        ->and(json_encode($dimensions))->not->toContain('red_flags')->not->toContain('not_verified');
});

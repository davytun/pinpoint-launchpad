<?php

use App\Models\Founder;
use App\Models\FounderProfile;
use App\Models\Investor;
use App\Models\InvestorInterest;
use App\Models\InvestorProfile;
use App\Models\PartnerFinding;
use App\Models\PartnerRedFlag;
use App\Models\PartnerWorkOrder;
use App\Models\Report;
use App\Models\ReportShare;
use App\Models\ReportView;
use App\Models\ScoringWeightSet;
use App\Models\User;
use App\Notifications\ReportSharedNotification;
use App\Services\AssessmentHoldService;
use App\Services\AssessmentService;
use App\Services\ReportBuilder;
use App\Services\ReportService;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

/** A final report, a founder profile, and an approved investor who expressed interest. */
function shReady(bool $final = true): array
{
    ScoringWeightSet::firstOrCreate([], ['weights' => ['Potential' => 20, 'Agility' => 10, 'Risk' => 20, 'Alignment' => 15, 'Governance' => 15, 'Operations' => 10, 'Network' => 10]]);
    $founder = Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']);
    $profile = FounderProfile::create(['founder_id' => $founder->id, 'slug' => 'acme-'.uniqid()]);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1, 'findings_submitted_at' => now(), 'findings_accepted_at' => now()]);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'incorporation_good_standing', 'rating' => 'verified', 'finding' => 'x']);
    app(AssessmentService::class)->syncLegal($order->load('founder'));
    rateAnalystAreas($founder);
    $admin = User::factory()->create(['role' => 'superadmin']);
    $report = app(ReportService::class)->create($founder, $admin->id);
    app(ReportBuilder::class)->saveText($report, ['summary' => 'All good.', 'actions' => ['Keep going']]);
    app(ReportService::class)->send($report, $admin->id);
    $final && app(ReportService::class)->finalise($report, 'system');

    $investor = Investor::factory()->create(['kyc_status' => Investor::KYC_STATUS_APPROVED]);
    InvestorProfile::create(['investor_id' => $investor->id, 'full_name' => 'Ada Investor', 'company_name' => 'Ada Capital', 'investor_type' => 'individual']);
    InvestorInterest::create(['investor_id' => $investor->id, 'profile_id' => $profile->id, 'type' => 'introduction', 'status' => 'pending']);

    return [$report->fresh(), $founder, $investor, $admin];
}

test('a founder shares a final report with an interested investor, who can then read it and every open is logged', function () {
    Notification::fake();
    [$report, $founder, $investor] = shReady();

    $this->actingAs($founder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $investor->id])->assertSessionHasNoErrors();
    Notification::assertSentTo($investor, ReportSharedNotification::class);

    auth()->forgetGuards();
    $this->actingAs($investor, 'investor')->get(route('investor.reports.index'))->assertInertia(fn ($page) => $page->has('reports', 1)->where('reports.0.number', $report->report_number));
    $this->get(route('investor.reports.show', $report->report_number))->assertOk()->assertInertia(fn ($page) => $page->where('report.company', 'Acme Ltd')->has('sections', 12));
    expect(ReportView::count())->toBe(1);
});

test('nothing is visible without consent, to the wrong investor, or after revoking', function () {
    Notification::fake();
    [$report, $founder, $investor] = shReady();
    $other = Investor::factory()->create(['kyc_status' => Investor::KYC_STATUS_APPROVED]);

    // No consent yet.
    $this->actingAs($investor, 'investor')->get(route('investor.reports.show', $report->report_number))->assertNotFound();

    auth()->forgetGuards();
    $this->actingAs($founder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $investor->id]);

    // A different investor still sees nothing.
    auth()->forgetGuards();
    $this->actingAs($other, 'investor')->get(route('investor.reports.show', $report->report_number))->assertNotFound();
    $this->get(route('investor.reports.index'))->assertInertia(fn ($page) => $page->has('reports', 0));

    // Revoking ends access straight away.
    auth()->forgetGuards();
    $this->actingAs($founder, 'founder')->delete(route('founder.report.shares.destroy', ReportShare::first()))->assertSessionHasNoErrors();
    auth()->forgetGuards();
    $this->actingAs($investor, 'investor')->get(route('investor.reports.show', $report->report_number))->assertNotFound();
});

test('a founder can only share a final report with investors who showed interest, and only their own', function () {
    Notification::fake();
    [$report, $founder, $investor] = shReady();
    $stranger = Investor::factory()->create(['kyc_status' => Investor::KYC_STATUS_APPROVED]);
    $otherFounder = Founder::create(['email' => 'o@x.test', 'company_name' => 'Other Ltd']);

    $this->actingAs($founder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $stranger->id])->assertSessionHasErrors('investor_id');
    expect(ReportShare::count())->toBe(0);

    auth()->forgetGuards();
    $this->actingAs($otherFounder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $investor->id])->assertNotFound();
});

test('a draft or unfinished report cannot be shared', function () {
    Notification::fake();
    [$report, $founder, $investor] = shReady(false);

    $this->actingAs($founder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $investor->id])->assertNotFound();
    expect(ReportShare::count())->toBe(0);
});

test('an investor without approved KYC cannot read a shared report', function () {
    Notification::fake();
    [$report, $founder, $investor] = shReady();
    $this->actingAs($founder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $investor->id]);
    $investor->update(['kyc_status' => Investor::KYC_STATUS_PENDING]);

    auth()->forgetGuards();
    $this->actingAs($investor->fresh(), 'investor')->get(route('investor.reports.show', $report->report_number))->assertRedirect();
});

test('a new version is shown once it is final, and a draft revision does not hide the last final one', function () {
    Notification::fake();
    [$report, $founder, $investor, $admin] = shReady();
    $this->actingAs($founder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $investor->id]);

    $next = app(ReportService::class)->revise($report, $admin->id);
    auth()->forgetGuards();
    $this->actingAs($investor, 'investor')->get(route('investor.reports.show', $report->report_number))->assertInertia(fn ($page) => $page->where('report.version', 1));

    app(ReportBuilder::class)->saveText($next, ['summary' => 'Updated.', 'actions' => ['x']]);
    app(ReportService::class)->send($next, $admin->id);
    app(ReportService::class)->finalise($next, 'system');
    $this->get(route('investor.reports.show', $report->report_number))->assertInertia(fn ($page) => $page->where('report.version', 2));
});

test('staff can remove access and see the views', function () {
    Notification::fake();
    [$report, $founder, $investor, $admin] = shReady();
    $this->actingAs($founder, 'founder')->post(route('founder.report.shares.store', $report), ['investor_id' => $investor->id]);
    auth()->forgetGuards();
    $this->actingAs($investor, 'investor')->get(route('investor.reports.show', $report->report_number));

    auth()->forgetGuards();
    $this->actingAs($admin)->get(route('admin.reports.show', $report))->assertInertia(fn ($page) => $page->where('shares.0.views', 1)->where('shares.0.active', true));
    $this->post(route('admin.reports.shares.revoke', ReportShare::first()))->assertSessionHasNoErrors();
    expect(ReportShare::first()->isActive())->toBeFalse();
});

test('nothing a restricted flag touches reaches the founder or investor view, eligibility reasons included', function () {
    Notification::fake();
    ScoringWeightSet::firstOrCreate([], ['weights' => ['Potential' => 20, 'Agility' => 10, 'Risk' => 20, 'Alignment' => 15, 'Governance' => 15, 'Operations' => 10, 'Network' => 10]]);
    $founder = Founder::create(['email' => 'r@x.test', 'company_name' => 'Risky Ltd']);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1, 'findings_submitted_at' => now(), 'findings_accepted_at' => now()]);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'primary_operating_licence', 'rating' => 'red_flag', 'finding' => 'Sanctions link found.']);
    PartnerRedFlag::create(['partner_work_order_id' => $order->id, 'matter_key' => 'primary_operating_licence', 'raised_by' => 'x', 'raised_at' => now(), 'summary' => 'Sanctions', 'is_restricted' => true, 'status' => 'open']);
    $assessment = app(AssessmentService::class)->syncLegal($order->load('founder'));
    rateAnalystAreas($founder);
    $assessment->update(['hold_state' => 'cleared', 'on_hold' => false, 'cleared_keys' => app(AssessmentHoldService::class)->flagKeys($assessment)]);
    $report = app(ReportService::class)->create($founder, User::factory()->create(['role' => 'superadmin'])->id);

    $json = json_encode(app(ReportBuilder::class)->founderView($report));

    expect($json)->not->toContain('Sanctions')->not->toContain('licence')->not->toContain('red flag')->not->toContain('hold')
        ->and($json)->toContain('Other requirements are not met.');
});

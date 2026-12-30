<?php

use App\Models\Founder;
use App\Models\PartnerFinding;
use App\Models\PartnerWorkOrder;
use App\Models\Report;
use App\Models\ReportCorrection;
use App\Models\ScoringWeightSet;
use App\Models\User;
use App\Notifications\ReportNotification;
use App\Services\AssessmentService;
use App\Services\ReportBuilder;
use App\Services\ReportService;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

/** A draft report ready to send (summary, actions written). */
function rvDraft(): array
{
    ScoringWeightSet::firstOrCreate([], ['weights' => ['Potential' => 20, 'Agility' => 10, 'Risk' => 20, 'Alignment' => 15, 'Governance' => 15, 'Operations' => 10, 'Network' => 10]]);
    $founder = Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1, 'findings_submitted_at' => now(), 'findings_accepted_at' => now()]);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'founder_ip_assignments', 'rating' => 'material_gap', 'finding' => 'Assignments are missing.']);
    app(AssessmentService::class)->syncLegal($order->load('founder'));
    rateAnalystAreas($founder);
    $admin = User::factory()->create(['role' => 'superadmin']);
    $report = app(ReportService::class)->create($founder, $admin->id);
    app(ReportBuilder::class)->saveText($report, ['summary' => 'Founder IP assignments is a material gap.', 'actions' => ['Sign the assignments']]);

    return [$report, $founder, $admin];
}

test('sending freezes the draft, opens a five business day window and tells the founder neutrally', function () {
    Notification::fake();
    [$report, $founder, $admin] = rvDraft();

    app(ReportService::class)->send($report, $admin->id);
    $report->refresh();

    expect($report->status)->toBe('founder_review')->and($report->review_opens_at)->not->toBeNull()
        ->and($report->review_closes_at->isWeekend())->toBeFalse()
        ->and($report->review_closes_at->toDateString())->toBe(\App\Support\BusinessDays::add(now(), 5)->toDateString());
    Notification::assertSentTo($founder, ReportNotification::class, fn ($n) => $n->kind === 'sent_to_founder');

    // Frozen: no more edits or refreshes.
    $this->actingAs($admin)->put(route('admin.reports.update', $report), ['summary' => 'x'])->assertSessionHasErrors('general');
    $this->post(route('admin.reports.rebuild', $report))->assertSessionHasErrors('general');
});

test('a draft with issues cannot be sent', function () {
    Notification::fake();
    [$report, , $admin] = rvDraft();
    app(ReportBuilder::class)->saveText($report, ['summary' => 'Nothing specific.', 'actions' => []]);

    expect(fn () => app(ReportService::class)->send($report->fresh(), $admin->id))->toThrow(DomainException::class, 'does not name');
    $this->actingAs($admin)->post(route('admin.reports.send', $report))->assertSessionHasErrors('general');
    expect($report->fresh()->status)->toBe('draft');
});

test('the founder sees only a neutral line until the draft is sent, then the safe view', function () {
    Notification::fake();
    [$report, $founder, $admin] = rvDraft();

    $this->actingAs($founder, 'founder')->get(route('founder.dashboard'))->assertInertia(fn ($page) => $page->where('report_state', 'in_progress'));
    $this->get(route('founder.report.show'))->assertInertia(fn ($page) => $page->where('report', null)->where('in_progress', true));
    $this->get(route('founder.report.pdf', $report))->assertNotFound();

    app(ReportService::class)->send($report, $admin->id);
    $this->get(route('founder.dashboard'))->assertInertia(fn ($page) => $page->where('report_state', 'review'));
    $this->get(route('founder.report.show'))->assertInertia(fn ($page) => $page->where('report.status', 'founder_review')->where('report.can_correct', true)->has('sections', 12));
});

test('another founder cannot see or act on a report', function () {
    Notification::fake();
    [$report, , $admin] = rvDraft();
    app(ReportService::class)->send($report, $admin->id);
    $other = Founder::create(['email' => 'o@x.test', 'company_name' => 'Other Ltd']);

    $this->actingAs($other, 'founder')->get(route('founder.report.show'))->assertInertia(fn ($page) => $page->where('report', null));
    $this->post(route('founder.report.correct', $report), ['body' => 'This is wrong about us.'])->assertNotFound();
    $this->post(route('founder.report.approve', $report))->assertNotFound();
    $this->get(route('founder.report.pdf', $report))->assertNotFound();
});

test('corrections block finalising until answered, then the window closes by itself', function () {
    Notification::fake();
    [$report, $founder, $admin] = rvDraft();
    $service = app(ReportService::class);
    $service->send($report, $admin->id);

    $this->actingAs($founder, 'founder')->post(route('founder.report.correct', $report), ['body' => 'short'])->assertSessionHasErrors('body');
    $this->post(route('founder.report.correct', $report), ['body' => 'The incorporation date is wrong.'])->assertSessionHasNoErrors();
    Notification::assertSentTo($admin, ReportNotification::class, fn ($n) => $n->kind === 'correction_raised');

    // The founder cannot approve while a correction is open, and time passing does not finalise it either.
    $this->post(route('founder.report.approve', $report));
    expect($report->fresh()->status)->toBe('founder_review');
    $this->travel(10)->days();
    expect($service->closeDueWindows())->toBe(0);

    $correction = ReportCorrection::first();
    auth()->forgetGuards();
    $this->actingAs($admin)->post(route('admin.reports.corrections.answer', [$report, $correction]), ['accept' => true, 'note' => 'Thanks, noted.'])->assertSessionHasNoErrors();
    $this->post(route('admin.reports.corrections.answer', [$report, $correction]), ['accept' => true, 'note' => 'Again'])->assertSessionHasErrors('general');

    $this->artisan('reports:close-review-windows')->assertSuccessful();
    expect($report->fresh()->status)->toBe('final')->and($report->fresh()->finalised_at)->not->toBeNull();
    Notification::assertSentTo($founder, ReportNotification::class, fn ($n) => $n->kind === 'finalised');
});

test('the window stays open to the end of its last day and then stops accepting corrections', function () {
    Notification::fake();
    [$report, $founder, $admin] = rvDraft();
    app(ReportService::class)->send($report, $admin->id);
    $closes = $report->fresh()->review_closes_at;

    $this->travelTo($closes->copy()->setTime(22, 0));
    expect(app(ReportService::class)->closeDueWindows())->toBe(0);
    $this->actingAs($founder, 'founder')->post(route('founder.report.correct', $report), ['body' => 'A real correction here.'])->assertSessionHasNoErrors();

    $this->travelTo($closes->copy()->addDay()->setTime(1, 0));
    // Days passed: start a fresh session so the idle timeout does not get in the way of what we are testing.
    $this->flushSession();
    auth()->forgetGuards();
    $this->actingAs($founder, 'founder')->post(route('founder.report.correct', $report), ['body' => 'Too late to correct.'])->assertSessionHasErrors('body');
});

test('the founder can confirm early, and a final report is locked and versioned on change', function () {
    Notification::fake();
    [$report, $founder, $admin] = rvDraft();
    $service = app(ReportService::class);
    $service->send($report, $admin->id);

    $this->actingAs($founder, 'founder')->post(route('founder.report.approve', $report))->assertSessionHasNoErrors();
    expect($report->fresh()->status)->toBe('final');
    $this->post(route('founder.report.correct', $report), ['body' => 'Anything else to fix here.'])->assertSessionHasErrors('body');

    // A change after Final is a new version; the old one stays.
    $this->actingAs($admin)->post(route('admin.reports.revise', $report))->assertRedirect();
    $next = Report::where('version', 2)->first();
    expect($report->fresh()->status)->toBe('superseded')->and($next->report_number)->toBe($report->report_number)->and($next->status)->toBe('draft')
        ->and(app(ReportBuilder::class)->founderView($next)['summary']['text']['body'])->toBe('Founder IP assignments is a material gap.');

    // A second revision while one is open is refused.
    $this->post(route('admin.reports.revise', $next))->assertSessionHasErrors('general');

    // While v2 is a draft the founder sees only the neutral "in progress" line (the superseded version is hidden).
    $this->actingAs($founder, 'founder')->get(route('founder.dashboard'))->assertInertia(fn ($page) => $page->where('report_state', 'in_progress'));
});

test('the founder and staff can download the PDF', function () {
    Notification::fake();
    [$report, $founder, $admin] = rvDraft();
    app(ReportService::class)->send($report, $admin->id);

    $this->actingAs($founder, 'founder')->get(route('founder.report.pdf', $report))->assertOk()->assertHeader('content-type', 'application/pdf');
    auth()->forgetGuards();
    $this->actingAs($admin)->get(route('admin.reports.pdf', $report))->assertOk()->assertHeader('content-type', 'application/pdf');
});

test('the PDF footer carries quotes in a company name as a plain PHP string', function () {
    Notification::fake();
    [$report, $founder, $admin] = rvDraft();
    $founder->update(['company_name' => "O'Brien \$x Ltd"]);
    $report = $report->fresh();
    app(ReportService::class)->send($report, $admin->id);

    $html = view('pdfs.assessment-report', ['report' => $report->fresh()->load('assessment', 'founder'), 'sections' => app(\App\Services\ReportBuilder::class)->founderView($report->fresh())])->render();

    expect($html)->toContain("'Confidential - prepared for O\\'Brien \$x Ltd'")->not->toContain('O\\&#039;Brien');
    $this->actingAs($admin)->get(route('admin.reports.pdf', $report))->assertOk();
});

test('a revise that loses a race to another change does nothing', function () {
    Notification::fake();
    [$report, , $admin] = rvDraft();
    app(ReportService::class)->send($report, $admin->id);
    $stale = \App\Models\Report::find($report->id);

    // Someone else supersedes it first.
    \App\Models\Report::whereKey($report->id)->update(['status' => 'superseded']);

    expect(fn () => app(ReportService::class)->revise($stale, $admin->id))->toThrow(\DomainException::class);
    expect(\App\Models\Report::where('report_number', $report->report_number)->count())->toBe(1);
});

test('two reports picking the same number get different ones', function () {
    Notification::fake();
    [$first, $founder, $admin] = rvDraft();
    $taken = false;

    // Just before the insert, another request takes the number this one was about to use.
    \App\Models\Report::creating(function ($model) use (&$taken, $first) {
        if (! $taken && $model->version === 1) {
            $taken = true;
            \Illuminate\Support\Facades\DB::table('reports')->insert([
                'id' => (string) \Illuminate\Support\Str::ulid(), 'founder_id' => 'other', 'assessment_id' => 'other', 'report_number' => $model->report_number,
                'version' => 1, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    });

    $other = Founder::create(['email' => 'g'.uniqid().'@x.test', 'company_name' => 'Other Ltd']);
    $method = new \ReflectionMethod(ReportService::class, 'createWithNumber');
    $report = $method->invoke(app(ReportService::class), ['founder_id' => $other->id, 'assessment_id' => $first->assessment_id, 'version' => 1, 'status' => 'draft', 'created_by' => $admin->id]);

    expect($taken)->toBeTrue()->and($report->report_number)->not->toBe($first->report_number)
        ->and(\App\Models\Report::pluck('report_number')->unique()->count())->toBe(\App\Models\Report::count());
});

test('a final report no longer says it is not final', function () {
    Notification::fake();
    [$report, , $admin] = rvDraft();
    $reasons = fn () => app(ReportBuilder::class)->founderView($report->fresh())['verified_profile']['auto']['reasons'];

    app(ReportService::class)->send($report, $admin->id);
    expect($reasons())->toContain('The report is not final yet.');

    app(ReportService::class)->finalise($report->fresh(), 'system');
    expect($reasons())->not->toContain('The report is not final yet.');
});

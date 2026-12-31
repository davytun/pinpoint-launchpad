<?php

use App\Models\AuditLog;
use App\Models\Founder;
use App\Models\FounderProfile;
use App\Models\PartnerFinding;
use App\Models\PartnerWorkOrder;
use App\Models\Report;
use App\Models\ScoringWeightSet;
use App\Models\User;
use App\Models\VerificationBadge;
use App\Services\AssessmentService;
use App\Services\ReportBuilder;
use App\Services\ReportService;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
});

/** A report sent to the founder, with a profile holding old typed scores. Ratings decide eligibility. */
function vpSent(string $rating = 'verified'): array
{
    ScoringWeightSet::firstOrCreate([], ['weights' => ['Potential' => 20, 'Agility' => 10, 'Risk' => 20, 'Alignment' => 15, 'Governance' => 15, 'Operations' => 10, 'Network' => 10]]);
    $founder = Founder::create(['email' => 'f'.uniqid().'@x.test', 'company_name' => 'Acme Ltd']);
    $profile = FounderProfile::create(['founder_id' => $founder->id, 'slug' => 'acme-'.uniqid(), 'overall_score' => 40, 'radar_data' => ['potential' => 40, 'agility' => 50, 'risk' => 40, 'alignment' => 40, 'governance' => 40, 'operations' => 40, 'network' => 40]]);
    $order = PartnerWorkOrder::factory()->accepted()->create(['founder_id' => $founder->getKey(), 'stage' => 1, 'findings_submitted_at' => now(), 'findings_accepted_at' => now()]);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'incorporation_good_standing', 'rating' => $rating, 'finding' => 'x']);
    PartnerFinding::create(['partner_work_order_id' => $order->getKey(), 'matter_key' => 'founder_ip_assignments', 'rating' => $rating, 'finding' => 'x']);
    app(AssessmentService::class)->syncLegal($order->load('founder'));
    rateAnalystAreas($founder, $rating);
    $admin = User::factory()->create(['role' => 'superadmin']);
    $report = app(ReportService::class)->create($founder, $admin->id);
    app(ReportBuilder::class)->saveText($report, ['summary' => 'Governance and potential reviewed. Incorporation and good standing and Founder IP assignments.', 'actions' => ['Keep records up to date']]);
    app(ReportService::class)->send($report, $admin->id);

    return [$report, $founder, $profile, $admin];
}

test('a final report writes its scores to the profile once and locks the typed fields', function () {
    Notification::fake();
    [$report, $founder, $profile, $admin] = vpSent();

    // Nothing changes while the report is only a draft with the founder.
    expect($profile->fresh()->overall_score)->toBe(40);

    expect(app(ReportService::class)->finalise($report, 'system'))->toBeTrue();

    $profile->refresh();
    expect($profile->overall_score)->toBe(100)->and($profile->radar_data['governance'])->toBe(100)->and($profile->radar_data['potential'])->toBe(100)
        ->and($profile->radar_data['agility'])->toBe(100)->and($profile->radar_data)->not->toHaveKey('risk')->and($profile->score_report_id)->toBe($report->id)->and($profile->scored_at)->not->toBeNull()
        ->and($report->events()->where('event', 'report.scores_published')->exists())->toBeTrue();

    // Typed edits are always refused; other fields still save.
    $this->actingAs($admin)->patch(route('admin.profiles.update', $profile), ['overall_score' => 10])->assertSessionHasErrors('overall_score');
    $this->patch(route('admin.profiles.update', $profile), ['sector' => 'Fintech'])->assertSessionHasNoErrors()->assertRedirect();
    expect($profile->fresh()->overall_score)->toBe(100)->and($profile->fresh()->sector)->toBe('Fintech');
});

test('a founder without a profile still finalises, and the miss is recorded', function () {
    Notification::fake();
    [$report, , $profile] = vpSent();
    $profile->delete();

    expect(app(ReportService::class)->finalise($report, 'system'))->toBeTrue();
    expect($report->events()->where('event', 'report.scores_not_published')->exists())->toBeTrue();
});

test('verifying a badge is allowed only for a final, eligible report', function () {
    Notification::fake();
    [$report, $founder, $profile, $admin] = vpSent();
    $badge = VerificationBadge::create(['profile_id' => $profile->id, 'badge_type' => 'legal', 'label' => 'Legal', 'is_verified' => false]);

    // Report not final yet.
    $this->actingAs($admin)->patch(route('admin.profiles.badge.update', $badge), ['is_verified' => true])->assertSessionHasErrors('is_verified');
    expect($badge->fresh()->is_verified)->toBeFalse();

    app(ReportService::class)->finalise($report, 'system');
    $this->patch(route('admin.profiles.badge.update', $badge), ['is_verified' => true])->assertSessionHasNoErrors()->assertRedirect();
    expect($badge->fresh()->is_verified)->toBeTrue();

    // Un-verifying is never blocked.
    $this->patch(route('admin.profiles.badge.update', $badge), ['is_verified' => false])->assertSessionHasNoErrors()->assertRedirect();
});

test('a low score or a red flag makes the profile ineligible, with the reason', function () {
    Notification::fake();
    [$report, $founder, $profile, $admin] = vpSent('material_gap'); // 25 overall
    app(ReportService::class)->finalise($report, 'system');
    $badge = VerificationBadge::create(['profile_id' => $profile->id, 'badge_type' => 'legal', 'label' => 'Legal', 'is_verified' => false]);

    $this->actingAs($admin)->patch(route('admin.profiles.badge.update', $badge), ['is_verified' => true])
        ->assertSessionHasErrors('is_verified');
    expect(session('errors')->first('is_verified'))->toContain('below 60');
    // The score is still written: the profile shows the truth, it just is not verified.
    expect($profile->fresh()->overall_score)->toBe(25);
});

test('founders with no report are not affected by the gate', function () {
    $founder = Founder::create(['email' => 'old@x.test', 'company_name' => 'Old Ltd']);
    $profile = FounderProfile::create(['founder_id' => $founder->id, 'slug' => 'old', 'overall_score' => 70]);
    $badge = VerificationBadge::create(['profile_id' => $profile->id, 'badge_type' => 'legal', 'label' => 'Legal', 'is_verified' => false]);

    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->patch(route('admin.profiles.badge.update', $badge), ['is_verified' => true])->assertSessionHasNoErrors()->assertRedirect();
    expect($badge->fresh()->is_verified)->toBeTrue();
});

test('a new final version publishes its scores again', function () {
    Notification::fake();
    [$report, $founder, $profile, $admin] = vpSent();
    app(ReportService::class)->finalise($report, 'system');

    $next = app(ReportService::class)->revise($report->fresh(), $admin->id);
    app(ReportService::class)->send($next, $admin->id);
    app(ReportService::class)->finalise($next, 'system');

    expect($profile->fresh()->score_report_id)->toBe($next->id);
});

test('a newer report in progress blocks verifying even when an older stage is final', function () {
    Notification::fake();
    [$report, $founder, $profile, $admin] = vpSent();
    app(ReportService::class)->finalise($report, 'system');
    $badge = VerificationBadge::create(['profile_id' => $profile->id, 'badge_type' => 'legal', 'label' => 'Legal', 'is_verified' => false]);
    expect(\App\Support\VerifiedProfileGate::blockReason($profile->fresh()))->toBeNull();

    $this->travel(1)->minutes();
    \App\Models\Report::create(['report_number' => 'PP-2099-0001', 'founder_id' => $founder->id, 'assessment_id' => $report->assessment_id, 'version' => 1, 'status' => 'draft']);

    expect(\App\Support\VerifiedProfileGate::blockReason($profile->fresh()))->not->toBeNull();
    $this->actingAs($admin)->patch(route('admin.profiles.badge.update', $badge), ['is_verified' => true])->assertSessionHasErrors('is_verified');
});

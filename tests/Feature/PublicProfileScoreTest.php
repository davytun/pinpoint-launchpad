<?php

use App\Mail\VerificationPageLiveMail;
use App\Models\Assessment;
use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\FounderProfile;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config(['auth.admin_two_factor_enabled' => false]);
    Mail::fake();
});

/** A founder whose Self-Scan scored 72. */
function ppFounder(): Founder
{
    $email = 'f'.uniqid().'@x.test';
    $session = DiagnosticSession::create(['email' => $email, 'score' => 72, 'score_band' => 'mid_high', 'pillar_scores' => ['potential' => 72], 'answers' => []]);
    $payment = Payment::create(['diagnostic_session_id' => $session->id, 'customer_email' => $email, 'tier' => 'foundation', 'total_amount' => 1000]);

    return Founder::create(['email' => $email, 'company_name' => 'Acme '.uniqid(), 'diagnostic_session_id' => $session->id, 'payment_id' => $payment->id]);
}

function ppFinalReport(Founder $founder, int $score = 64): Report
{
    $assessment = Assessment::create(['founder_id' => $founder->id, 'stage' => 1, 'status' => 'draft', 'hold_state' => 'none', 'hold_round' => 1, 'version' => 1, 'overall_score' => $score, 'dimension_scores' => ['Governance' => ['score' => $score]]]);

    return Report::create(['report_number' => 'PP-2099-'.random_int(1000, 9999), 'founder_id' => $founder->id, 'assessment_id' => $assessment->id, 'version' => 1, 'status' => Report::FINAL, 'finalised_at' => now()]);
}

test('completing an assessment creates the profile without the Self-Scan score', function () {
    $founder = ppFounder();
    $founder->payment->forceFill(['audit_status' => 'complete'])->save();

    $profile = $founder->profile()->first();
    expect($profile)->not->toBeNull()->and($profile->overall_score)->toBeNull()->and($profile->radar_data)->toBeNull();
    expect((new VerificationPageLiveMail($founder, $profile))->render())->not->toContain('verified PARAGON score');

    // The admin page does not fill the gap with it either, and nobody can type a score in.
    $this->actingAs(User::factory()->create(['role' => 'superadmin']))->get(route('admin.profiles.show', $profile))
        ->assertInertia(fn ($page) => $page->where('profile.overall_score', null)->where('profile.radar_data', null));
    $this->patch(route('admin.profiles.update', $profile), ['overall_score' => 90])->assertSessionHasErrors('overall_score');
    $this->patch(route('admin.profiles.update', $profile), ['radar_data' => ['risk' => 90]])->assertSessionHasErrors('radar_data');
});

test('a report finalised before the profile existed gives the new profile its score', function () {
    $founder = ppFounder();
    $report = ppFinalReport($founder);
    $founder->payment->forceFill(['audit_status' => 'complete'])->save();

    $profile = $founder->profile()->first();
    expect($profile->overall_score)->toBe(64)->and($profile->radar_data)->toBe(['governance' => 64])->and($profile->score_report_id)->toBe($report->id);
    expect((new VerificationPageLiveMail($founder, $profile))->render())->toContain('verified PARAGON score');
});

test('completing an assessment does not touch a score that is already published', function () {
    $founder = ppFounder();
    $founder->payment->forceFill(['audit_status' => 'complete'])->save();
    $profile = $founder->profile()->first();
    $profile->update(['overall_score' => 81, 'radar_data' => ['governance' => 81], 'score_report_id' => 'x']);

    $founder->payment->forceFill(['audit_status' => 'in_progress'])->save();
    $founder->payment->forceFill(['audit_status' => 'complete'])->save();

    expect($profile->fresh()->overall_score)->toBe(81);
});

test('the migration removes Self-Scan scores and keeps report and typed ones', function () {
    $profile = fn (Founder $f, int $score, ?string $report = null) => FounderProfile::create(['founder_id' => $f->id, 'slug' => 's'.uniqid(), 'overall_score' => $score, 'radar_data' => ['risk' => $score], 'score_report_id' => $report]);
    $selfScan = $profile(ppFounder(), 72);
    $replaced = $profile($withReport = ppFounder(), 72);
    ppFinalReport($withReport);
    $fromReport = $profile(ppFounder(), 72, 'some-report');
    $typed = $profile(ppFounder(), 55);

    (require glob(database_path('migrations/*_remove_self_scan_scores_from_founder_profiles.php'))[0])->up();

    expect($selfScan->fresh()->overall_score)->toBeNull()->and($selfScan->fresh()->radar_data)->toBeNull()
        ->and($replaced->fresh()->overall_score)->toBe(64)
        ->and($fromReport->fresh()->overall_score)->toBe(72)
        ->and($typed->fresh()->overall_score)->toBe(55);
});

test('a verified profile lasts the 12 months the agreement promises, and the email says so', function () {
    $this->travelTo('2027-01-02 10:00:00');
    $founder = ppFounder();
    $founder->payment->forceFill(['audit_status' => 'complete'])->save();
    $profile = $founder->profile()->first();

    expect($profile->expires_at->toDateString())->toBe('2028-01-02');
    expect((new VerificationPageLiveMail($founder, $profile))->render())->toContain('Valid for 12 months')->toContain('02 Jan 2028')->not->toContain('90 days');

    $this->travelTo('2027-12-31 10:00:00');
    expect($profile->fresh()->isLive())->toBeTrue();
    $this->travelTo('2028-01-03 10:00:00');
    expect($profile->fresh()->isLive())->toBeFalse();
});

test('the migration gives live profiles 12 months and leaves expired and open-ended ones alone', function () {
    $this->travelTo('2027-01-02 10:00:00');
    $profile = fn (?string $verified, ?string $expires) => FounderProfile::create(['founder_id' => ppFounder()->id, 'slug' => 's'.uniqid(), 'verified_at' => $verified, 'expires_at' => $expires]);
    $live = $profile('2026-12-01 09:00:00', '2027-03-01 09:00:00');
    $expired = $profile('2026-06-01 09:00:00', '2026-08-30 09:00:00');
    $openEnded = $profile('2026-12-01 09:00:00', null);

    $migration = require glob(database_path('migrations/*extend_verified_profiles_to_twelve_months.php'))[0];
    $migration->up();
    $migration->up();

    expect($live->fresh()->expires_at->toDateString())->toBe('2027-12-01')
        ->and($expired->fresh()->expires_at->toDateString())->toBe('2026-08-30')
        ->and($openEnded->fresh()->expires_at)->toBeNull();
});

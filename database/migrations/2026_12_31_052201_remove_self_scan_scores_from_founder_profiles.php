<?php

use App\Models\DiagnosticSession;
use App\Models\FounderProfile;
use App\Models\Report;
use App\Services\ProfileScorePublisher;
use Illuminate\Database\Migrations\Migration;

/**
 * Public profiles used to be created with the free Self-Scan score. Removes it, and puts the final report's score in its
 * place where there is one. Scores that came from a report, or that staff typed themselves, are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        FounderProfile::with('founder.diagnosticSession')->whereNull('score_report_id')->whereNotNull('overall_score')->get()
            ->each(function (FounderProfile $profile) {
                // 0 is what a founder with no Self-Scan was given.
                $selfScan = collect([0, $profile->founder?->diagnosticSession?->score])
                    ->merge($profile->founder ? DiagnosticSession::byEmail($profile->founder->email)->pluck('score') : [])
                    ->reject(fn ($score) => $score === null)->map(fn ($score) => (int) $score);

                if (! $selfScan->contains((int) $profile->overall_score)) {
                    return;
                }

                $profile->forceFill(['overall_score' => null, 'radar_data' => null])->save();

                $final = Report::where('founder_id', $profile->founder_id)->where('status', Report::FINAL)->latest('finalised_at')->first();

                if ($final) {
                    app(ProfileScorePublisher::class)->publish($final);
                }
            });
    }

    public function down(): void
    {
        // The Self-Scan score stays on the founder's Self-Scan; it is not put back on the profile.
    }
};

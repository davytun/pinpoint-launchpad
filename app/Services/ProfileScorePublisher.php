<?php

namespace App\Services;

use App\Models\Report;
use App\Support\VerifiedProfileEligibility;

/**
 * The single path from a Final report to the founder profile that Spotlight and investors read.
 * Writes the computed scores only; it never publishes the profile or verifies a badge (those stay admin actions,
 * guarded by VerifiedProfileGate).
 */
class ProfileScorePublisher
{
    /**
     * @return array{published: bool, reason?: string, eligible?: bool}
     */
    public function publish(Report $report): array
    {
        $report->loadMissing('assessment', 'founder.profile');
        $profile = $report->founder?->profile;

        if (! $profile) {
            return ['published' => false, 'reason' => 'The founder has no profile yet.'];
        }

        $assessment = $report->assessment;

        if ($assessment->overall_score === null) {
            return ['published' => false, 'reason' => 'The assessment has no overall score.'];
        }

        // Radar keys are the lowercase pillar names the profile already uses. Dimensions without a score keep their value.
        $radar = $profile->radar_data ?? [];

        foreach ($assessment->dimension_scores ?? [] as $dimension => $data) {
            $radar[strtolower($dimension)] = $data['score'];
        }

        $profile->forceFill([
            'overall_score' => $assessment->overall_score,
            'radar_data' => $radar,
            'score_report_id' => $report->getKey(),
            'scored_at' => now(),
        ])->save();

        return ['published' => true, 'eligible' => VerifiedProfileEligibility::check($assessment, $report)['eligible']];
    }
}

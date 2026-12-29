<?php

namespace App\Support;

use App\Models\Assessment;
use App\Models\Report;

/**
 * Default Verified Profile rule (confirm with the client): overall score at least the configured minimum,
 * no red flag rating, no hold in progress, and the report is Final.
 */
class VerifiedProfileEligibility
{
    public const NOT_FINAL = 'The report is not final yet.';

    /**
     * @return array{eligible: bool, reasons: list<string>}
     */
    public static function check(Assessment $assessment, ?Report $report = null): array
    {
        $reasons = [];
        $min = (int) config('report.verified_profile.min_overall');

        if ($assessment->overall_score === null) {
            $reasons[] = 'There is no overall score yet.';
        } elseif ($assessment->overall_score < $min) {
            $reasons[] = "The overall score is below {$min}.";
        }

        if ($assessment->ratings()->where('rating', 'red_flag')->exists()) {
            $reasons[] = 'A red flag was raised on this assessment.';
        }

        if ($assessment->on_hold) {
            $reasons[] = 'The assessment is on hold.';
        }

        if ($report === null || $report->status !== Report::FINAL) {
            $reasons[] = self::NOT_FINAL;
        }

        return ['eligible' => $reasons === [], 'reasons' => $reasons];
    }
}

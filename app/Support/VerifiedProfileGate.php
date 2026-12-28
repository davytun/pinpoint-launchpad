<?php

namespace App\Support;

use App\Models\FounderProfile;
use App\Models\Report;

/**
 * "Verified Profile only when Eligible". A founder who has an assessment report can only have a badge verified once the
 * latest report is Final and eligible. Founders with no report (profiles from before reports existed) are not affected.
 */
class VerifiedProfileGate
{
    /** A plain reason when verifying is not allowed, or null when it is. */
    public static function blockReason(FounderProfile $profile): ?string
    {
        $all = Report::where('founder_id', $profile->founder_id)->orderByDesc('created_at')->orderByDesc('version')->get();

        if ($all->isEmpty()) {
            return null;
        }

        // The latest report number decides (a newer stage in progress blocks); within it, versions are newest first.
        $reports = $all->where('report_number', $all->first()->report_number)->sortByDesc('version')->values();

        $final = $reports->firstWhere('status', Report::FINAL);

        if (! $final) {
            return 'This founder\'s assessment report is not final yet.';
        }

        $check = VerifiedProfileEligibility::check($final->assessment, $final);

        return $check['eligible'] ? null : 'Not eligible for a Verified Profile: '.implode(' ', $check['reasons']);
    }
}

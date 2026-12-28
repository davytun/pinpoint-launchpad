<?php

namespace App\Services;

use App\Models\Founder;
use App\Models\Investor;
use App\Models\InvestorInterest;
use App\Models\Report;
use App\Models\ReportShare;
use App\Models\ReportView;
use App\Notifications\ReportSharedNotification;

/**
 * Founder consent to share a Final report with a named investor. Consent covers the report (its number, all versions) and
 * one investor; the investor always reads the latest version that was made final. Revoking ends access straight away.
 */
class ReportSharing
{
    /** The founder's latest report that has been made final (a later draft revision does not hide it from investors). */
    public function latestFinal(string $reportNumber): ?Report
    {
        return Report::where('report_number', $reportNumber)->whereNotNull('finalised_at')->orderByDesc('version')->first();
    }

    /**
     * Investors the founder may share with: those who have expressed interest in one of their profiles.
     *
     * @return list<Investor>
     */
    public function candidates(Founder $founder): array
    {
        $profileIds = $founder->profile ? [$founder->profile->id] : [];

        if ($profileIds === []) {
            return [];
        }

        $ids = InvestorInterest::whereIn('profile_id', $profileIds)->pluck('investor_id')->unique();

        return Investor::whereIn('id', $ids)->with('profile')->get()->all();
    }

    /**
     * @throws \DomainException
     */
    public function grant(Founder $founder, Report $report, string $investorId): ReportShare
    {
        if ($report->finalised_at === null) {
            throw new \DomainException('Only a final report can be shared.');
        }

        $investor = collect($this->candidates($founder))->firstWhere('id', $investorId);

        if (! $investor) {
            throw new \DomainException('You can only share with investors who have expressed interest in your company.');
        }

        $share = ReportShare::updateOrCreate(
            ['report_number' => $report->report_number, 'investor_id' => $investor->getKey()],
            ['founder_id' => $founder->getKey(), 'granted_at' => now(), 'revoked_at' => null, 'revoked_by' => null],
        );

        try {
            $investor->notify(new ReportSharedNotification($report));
        } catch (\Throwable $e) {
            report($e);
        }

        return $share;
    }

    public function revoke(ReportShare $share, string $by): void
    {
        $share->update(['revoked_at' => now(), 'revoked_by' => $by]);
    }

    /** Reports an investor may read now: active consent, an approved and active investor, the latest final version of each. */
    public function reportsFor(Investor $investor)
    {
        if (! $investor->canAccessProtectedInvestorContent()) {
            return collect();
        }

        return ReportShare::where('investor_id', $investor->getKey())->whereNull('revoked_at')->get()
            ->map(fn (ReportShare $s) => $this->latestFinal($s->report_number))->filter()->values();
    }

    public function logView(Report $report, Investor $investor): void
    {
        ReportView::create(['report_id' => $report->getKey(), 'investor_id' => $investor->getKey(), 'viewed_at' => now()]);
    }
}

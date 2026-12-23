<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\FounderProfile;
use App\Models\Investor;
use App\Models\InvestorInterest;
use App\Models\NewsletterSubscriber;
use App\Models\Payment;
use App\Models\PiaApplication;
use Illuminate\Support\Carbon;

class GrowthAnalyticsService
{
    public function resolveDateRange(string $range): string
    {
        return in_array($range, ['7d', '30d', '90d', 'ytd', '12m', 'all'], true) ? $range : 'all';
    }

    public function resolveCurrency(string $currency): string
    {
        $upper = strtoupper($currency);

        return in_array($upper, ['NGN', 'USD'], true) ? $upper : 'NGN';
    }

    public function startDateForRange(string $range): ?Carbon
    {
        return match ($range) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            'ytd' => now()->startOfYear(),
            '12m' => now()->subMonths(12),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAnalytics(string $dateRange, string $currency): array
    {
        $range = $this->resolveDateRange($dateRange);
        $curr = $this->resolveCurrency($currency);
        $startDate = $this->startDateForRange($range);

        return [
            'date_range' => $range,
            'currency' => $curr,
            'ribbon' => $this->buildRibbon($startDate, $curr),
            'trajectory' => $this->buildTrajectory(),
            'funnel' => $this->buildFunnel($startDate),
            'plan_mix' => $this->buildPlanMix($startDate, $curr),
            'outreach_breakdown' => $this->buildOutreachBreakdown($startDate),
            'ecosystem_mix' => $this->buildEcosystemMix($startDate),
            'score_bands' => $this->buildScoreBands($startDate),
            'top_sectors' => $this->buildTopDimension('sector', $startDate),
            'top_countries' => $this->buildTopDimension('country', $startDate),
        ];
    }

    public function buildRibbon(?Carbon $startDate, string $currency): array
    {
        $thisMonthStart = now()->startOfMonth();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = $thisMonthStart->copy();

        $pct = fn (int|float $curr, int|float $prev): ?int => $prev > 0
            ? (int) round((($curr - $prev) / $prev) * 100)
            : null;

        $foundersCount = Founder::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $investorsCount = Investor::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $subscribersCount = NewsletterSubscriber::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();

        $signupsThisMonth = Founder::where('created_at', '>=', $thisMonthStart)->count()
            + Investor::where('created_at', '>=', $thisMonthStart)->count()
            + NewsletterSubscriber::where('created_at', '>=', $thisMonthStart)->count();
        $signupsLastMonth = Founder::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count()
            + Investor::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count()
            + NewsletterSubscriber::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count();

        $paidTotal = Payment::where('status', 'paid')
            ->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))
            ->count();
        $diagnosticsTotal = DiagnosticSession::whereNotNull('completed_at')
            ->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate))
            ->count();
        $paidThisMonth = Payment::where('status', 'paid')->where('paid_at', '>=', $thisMonthStart)->count();
        $paidLastMonth = Payment::where('status', 'paid')->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd])->count();

        $revenueTotal = (int) Payment::where('status', 'paid')
            ->where('currency', $currency)
            ->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))
            ->sum('total_amount');
        $revenueThisMonth = (int) Payment::where('status', 'paid')
            ->where('currency', $currency)
            ->where('paid_at', '>=', $thisMonthStart)
            ->sum('total_amount');
        $revenueLastMonth = (int) Payment::where('status', 'paid')
            ->where('currency', $currency)
            ->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd])
            ->sum('total_amount');

        $scansContacted = DiagnosticSession::whereNotNull('contacted_at')
            ->when($startDate, fn ($q) => $q->where('contacted_at', '>=', $startDate))
            ->count();
        $piaContacted = PiaApplication::where('status', '!=', 'pending')
            ->when($startDate, fn ($q) => $q->where('updated_at', '>=', $startDate))
            ->count();
        $callsScheduled = InvestorInterest::where('type', 'founder_call')
            ->whereNotNull('scheduled_at')
            ->when($startDate, fn ($q) => $q->where('scheduled_at', '>=', $startDate))
            ->count();

        $contactedThisMonth = DiagnosticSession::where('contacted_at', '>=', $thisMonthStart)->count()
            + PiaApplication::where('status', '!=', 'pending')->where('updated_at', '>=', $thisMonthStart)->count();
        $contactedLastMonth = DiagnosticSession::whereBetween('contacted_at', [$lastMonthStart, $lastMonthEnd])->count()
            + PiaApplication::where('status', '!=', 'pending')->whereBetween('updated_at', [$lastMonthStart, $lastMonthEnd])->count();

        return [
            'signups' => [
                'total' => $foundersCount + $investorsCount + $subscribersCount,
                'founders' => $foundersCount,
                'investors' => $investorsCount,
                'subscribers' => $subscribersCount,
                'this_month' => $signupsThisMonth,
                'change_pct' => $pct($signupsThisMonth, $signupsLastMonth),
            ],
            'paid' => [
                'total' => $paidTotal,
                'diagnostics_total' => $diagnosticsTotal,
                'conversion_pct' => $diagnosticsTotal > 0 ? round(($paidTotal / $diagnosticsTotal) * 100, 1) : 0.0,
                'this_month' => $paidThisMonth,
                'change_pct' => $pct($paidThisMonth, $paidLastMonth),
            ],
            'revenue' => [
                'total' => $revenueTotal,
                'this_month' => $revenueThisMonth,
                'change_pct' => $pct($revenueThisMonth, $revenueLastMonth),
            ],
            'contacted' => [
                'total' => $scansContacted + $piaContacted + $callsScheduled,
                'scans' => $scansContacted,
                'inquiries' => $piaContacted,
                'calls' => $callsScheduled,
                'this_month' => $contactedThisMonth,
                'change_pct' => $pct($contactedThisMonth, $contactedLastMonth),
            ],
        ];
    }

    public function buildTrajectory(): array
    {
        return collect(range(5, 0))->map(function (int $offset) {
            $date = now()->subMonths($offset);
            $month = $date->month;
            $year = $date->year;

            return [
                'month' => $date->format('M Y'),
                'short_month' => $date->format('M'),
                'diagnostics' => DiagnosticSession::whereNotNull('completed_at')
                    ->whereMonth('completed_at', $month)
                    ->whereYear('completed_at', $year)
                    ->count(),
                'founders' => Founder::whereMonth('created_at', $month)->whereYear('created_at', $year)->count(),
                'investors' => Investor::whereMonth('created_at', $month)->whereYear('created_at', $year)->count(),
                'subscribers' => NewsletterSubscriber::whereMonth('created_at', $month)->whereYear('created_at', $year)->count(),
                'paid' => Payment::where('status', 'paid')
                    ->whereMonth('paid_at', $month)
                    ->whereYear('paid_at', $year)
                    ->count(),
            ];
        })->values()->all();
    }

    public function buildFunnel(?Carbon $startDate): array
    {
        $diagnostics = DiagnosticSession::whereNotNull('completed_at')
            ->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate))
            ->count();
        $founders = Founder::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $paid = Payment::where('status', 'paid')
            ->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))
            ->count();
        $auditsComplete = Payment::where('status', 'paid')
            ->where('audit_status', 'complete')
            ->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))
            ->count();
        $published = FounderProfile::where('is_public', true)
            ->whereNotNull('verified_at')
            ->when($startDate, fn ($q) => $q->where('verified_at', '>=', $startDate))
            ->count();
        $interests = InvestorInterest::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();

        return [
            ['stage' => 'Self-Scan Completed', 'count' => $diagnostics, 'color' => '#3A54A5'],
            ['stage' => 'Founder Signed Up', 'count' => $founders, 'color' => '#0EA5E9'],
            ['stage' => 'Paid Customer', 'count' => $paid, 'color' => '#10B981'],
            ['stage' => 'Audit Completed', 'count' => $auditsComplete, 'color' => '#8B5CF6'],
            ['stage' => 'Spotlight Published', 'count' => $published, 'color' => '#F59E0B'],
            ['stage' => 'Investor Interest', 'count' => $interests, 'color' => '#F43F5E'],
        ];
    }

    public function buildPlanMix(?Carbon $startDate, string $currency): array
    {
        $tiers = [
            ['key' => 'foundation', 'label' => 'Foundation', 'color' => '#3A54A5'],
            ['key' => 'growth', 'label' => 'Growth', 'color' => '#10B981'],
            ['key' => 'institutional', 'label' => 'Institutional', 'color' => '#8B5CF6'],
        ];

        return collect($tiers)->map(function (array $tier) use ($startDate, $currency) {
            $base = Payment::where('status', 'paid')
                ->where('tier', $tier['key'])
                ->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate));

            return [
                'label' => $tier['label'],
                'count' => (clone $base)->count(),
                'revenue' => (int) (clone $base)->where('currency', $currency)->sum('total_amount'),
                'color' => $tier['color'],
            ];
        })->values()->all();
    }

    public function buildOutreachBreakdown(?Carbon $startDate): array
    {
        $piaPending = PiaApplication::where('status', 'pending')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->count();
        $piaContacted = PiaApplication::where('status', 'contacted')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->count();
        $piaConverted = PiaApplication::whereIn('status', ['converted', 'paid', 'approved'])
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->count();
        $contactMessages = ContactMessage::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $scansContacted = DiagnosticSession::whereNotNull('contacted_at')
            ->when($startDate, fn ($q) => $q->where('contacted_at', '>=', $startDate))
            ->count();

        return [
            ['label' => 'Awaiting Contact', 'value' => $piaPending + $contactMessages, 'color' => '#F59E0B'],
            ['label' => 'Contacted', 'value' => $piaContacted + $scansContacted, 'color' => '#3A54A5'],
            ['label' => 'Converted', 'value' => $piaConverted, 'color' => '#10B981'],
        ];
    }

    public function buildEcosystemMix(?Carbon $startDate): array
    {
        $founders = Founder::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $approvedInvestors = Investor::where('kyc_status', Investor::KYC_STATUS_APPROVED)
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->count();
        $pendingInvestors = Investor::where('kyc_status', Investor::KYC_STATUS_PENDING)
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->count();
        $subscribers = NewsletterSubscriber::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();

        return [
            ['label' => 'Founders', 'value' => $founders, 'color' => '#3A54A5'],
            ['label' => 'Verified Investors', 'value' => $approvedInvestors, 'color' => '#10B981'],
            ['label' => 'Pending KYC Investors', 'value' => $pendingInvestors, 'color' => '#F59E0B'],
            ['label' => 'Newsletter Subscribers', 'value' => $subscribers, 'color' => '#8B5CF6'],
        ];
    }

    public function buildScoreBands(?Carbon $startDate): array
    {
        $bands = [
            ['key' => 'low', 'label' => '0–40 (Early)', 'color' => '#F43F5E'],
            ['key' => 'mid_low', 'label' => '41–65 (Developing)', 'color' => '#F59E0B'],
            ['key' => 'mid_high', 'label' => '66–85 (Ready)', 'color' => '#0EA5E9'],
            ['key' => 'high', 'label' => '86–100 (Institutional)', 'color' => '#10B981'],
        ];

        return collect($bands)->map(fn (array $band) => [
            'label' => $band['label'],
            'value' => DiagnosticSession::where('score_band', $band['key'])
                ->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate))
                ->count(),
            'color' => $band['color'],
        ])->values()->all();
    }

    public function buildTopDimension(string $column, ?Carbon $startDate): array
    {
        return DiagnosticSession::query()
            ->selectRaw("{$column} as name, COUNT(*) as total")
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate))
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => (string) $row->name,
                'count' => (int) $row->total,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildUserAnalytics(string $dateRange, string $currency): array
    {
        $range = $this->resolveDateRange($dateRange);
        $curr = $this->resolveCurrency($currency);
        $startDate = $this->startDateForRange($range);

        $foundersTotal = Founder::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $investorsTotal = Investor::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $subscribersTotal = NewsletterSubscriber::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $participantsTotal = DiagnosticSession::whereNotNull('completed_at')
            ->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate))
            ->count();

        $activeFounders = Founder::where('last_login_at', '>=', now()->subDays(30))->count();
        $activeInvestors = Investor::where('last_login_at', '>=', now()->subDays(30))->count();

        $recentFounders = Founder::with(['diagnosticSession:id,score', 'payment:id,audit_status'])
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->limit(15)
            ->get()
            ->map(fn (Founder $f) => [
                'id' => $f->id,
                'name' => $f->full_name,
                'company' => $f->company_name,
                'email' => $f->email,
                'type' => 'Founder',
                'status' => $f->payment?->audit_status ?? 'unpaid',
                'score' => $f->diagnosticSession?->score,
                'joined_at' => $f->created_at?->format('d M Y'),
                'last_login' => $f->last_login_at?->diffForHumans() ?? 'Never',
            ]);

        $recentInvestors = Investor::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Investor $inv) => [
                'id' => $inv->id,
                'name' => $inv->email,
                'company' => 'Investor Account',
                'email' => $inv->email,
                'type' => 'Investor',
                'status' => $inv->kyc_status ?? 'pending',
                'score' => null,
                'joined_at' => $inv->created_at?->format('d M Y'),
                'last_login' => $inv->last_login_at?->diffForHumans() ?? 'Never',
            ]);

        return [
            'date_range' => $range,
            'currency' => $curr,
            'summary' => [
                'founders' => $foundersTotal,
                'investors' => $investorsTotal,
                'subscribers' => $subscribersTotal,
                'diagnostics' => $participantsTotal,
                'active_30d' => $activeFounders + $activeInvestors,
                'active_founders' => $activeFounders,
                'active_investors' => $activeInvestors,
            ],
            'ecosystem_mix' => $this->buildEcosystemMix($startDate),
            'trajectory' => $this->buildTrajectory(),
            'recent_users' => $recentFounders->concat($recentInvestors)->take(20)->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildFinancialAnalytics(string $dateRange, string $currency): array
    {
        $range = $this->resolveDateRange($dateRange);
        $curr = $this->resolveCurrency($currency);
        $startDate = $this->startDateForRange($range);

        $scoped = fn (string $status) => Payment::query()
            ->where('status', $status)
            ->where('currency', $curr)
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate));

        $paidTotal = (int) Payment::where('status', 'paid')
            ->where('currency', $curr)
            ->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))
            ->sum('total_amount');

        $paidThisMonth = (int) Payment::where('status', 'paid')
            ->where('currency', $curr)
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('total_amount');

        $paidLastMonth = (int) Payment::where('status', 'paid')
            ->where('currency', $curr)
            ->whereMonth('paid_at', now()->subMonthNoOverflow()->month)
            ->whereYear('paid_at', now()->subMonthNoOverflow()->year)
            ->sum('total_amount');

        $statusBreakdown = [
            ['label' => 'Paid', 'count' => (clone $scoped('paid'))->count(), 'amount' => (int) (clone $scoped('paid'))->sum('total_amount'), 'color' => '#10B981'],
            ['label' => 'Pending', 'count' => (clone $scoped('pending'))->count(), 'amount' => (int) (clone $scoped('pending'))->sum('total_amount'), 'color' => '#F59E0B'],
            ['label' => 'Failed', 'count' => (clone $scoped('failed'))->count(), 'amount' => (int) (clone $scoped('failed'))->sum('total_amount'), 'color' => '#F43F5E'],
            ['label' => 'Refunded', 'count' => (clone $scoped('refunded'))->count(), 'amount' => (int) (clone $scoped('refunded'))->sum('total_amount'), 'color' => '#64748B'],
        ];

        $monthlyRevenue = collect(range(5, 0))->map(function (int $offset) use ($curr) {
            $date = now()->subMonths($offset);

            return [
                'month' => $date->format('M'),
                'revenue' => (int) Payment::where('status', 'paid')
                    ->where('currency', $curr)
                    ->whereMonth('paid_at', $date->month)
                    ->whereYear('paid_at', $date->year)
                    ->sum('total_amount'),
            ];
        })->values()->all();

        $transactions = Payment::query()
            ->where('currency', $curr)
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (Payment $p) => [
                'id' => $p->id,
                'email' => $p->customer_email,
                'tier' => ucfirst((string) $p->tier),
                'amount' => (int) $p->total_amount,
                'currency' => strtoupper((string) $p->currency),
                'status' => $p->status,
                'reference' => $p->paystack_reference ?: 'Manual / PIA',
                'date' => ($p->paid_at ?? $p->created_at)?->format('d M Y'),
            ])
            ->values()
            ->all();

        return [
            'date_range' => $range,
            'currency' => $curr,
            'summary' => [
                'total_revenue' => $paidTotal,
                'this_month' => $paidThisMonth,
                'last_month' => $paidLastMonth,
                'paid_count' => $statusBreakdown[0]['count'],
                'pending_count' => $statusBreakdown[1]['count'],
                'failed_count' => $statusBreakdown[2]['count'],
                'refunded_count' => $statusBreakdown[3]['count'],
            ],
            'plan_mix' => $this->buildPlanMix($startDate, $curr),
            'status_breakdown' => $statusBreakdown,
            'monthly_revenue' => $monthlyRevenue,
            'transactions' => $transactions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildFounderPerformance(string $dateRange, string $currency): array
    {
        $range = $this->resolveDateRange($dateRange);
        $curr = $this->resolveCurrency($currency);
        $startDate = $this->startDateForRange($range);

        $auditPipeline = [
            ['label' => 'Not started', 'value' => Payment::where('status', 'paid')->where('audit_status', 'pending')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->count(), 'color' => '#64748B'],
            ['label' => 'In progress', 'value' => Payment::where('status', 'paid')->where('audit_status', 'in_progress')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->count(), 'color' => '#3A54A5'],
            ['label' => 'Waiting on founder', 'value' => Payment::where('status', 'paid')->where('audit_status', 'needs_info')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->count(), 'color' => '#F59E0B'],
            ['label' => 'Paused', 'value' => Payment::where('status', 'paid')->where('audit_status', 'on_hold')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->count(), 'color' => '#F97316'],
            ['label' => 'Finished', 'value' => Payment::where('status', 'paid')->where('audit_status', 'complete')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->count(), 'color' => '#10B981'],
        ];

        $completedScans = DiagnosticSession::whereNotNull('completed_at')
            ->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate));
        $avgScore = round((float) ((clone $completedScans)->avg('score') ?? 0), 1);

        $founders = Founder::with(['diagnosticSession:id,score,sector,country', 'payment:id,tier,audit_status'])
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (Founder $f) => [
                'id' => $f->id,
                'name' => $f->full_name,
                'company' => $f->company_name,
                'email' => $f->email,
                'sector' => $f->diagnosticSession?->sector ?? '—',
                'score' => $f->diagnosticSession?->score,
                'tier' => $f->payment?->tier ? ucfirst((string) $f->payment->tier) : '—',
                'audit_status' => $f->payment?->audit_status ?? 'unpaid',
                'joined_at' => $f->created_at?->format('d M Y'),
            ])
            ->values()
            ->all();

        return [
            'date_range' => $range,
            'currency' => $curr,
            'summary' => [
                'completed_scans' => (clone $completedScans)->count(),
                'avg_score' => $avgScore,
                'audits_complete' => $auditPipeline[4]['value'],
                'published_profiles' => FounderProfile::where('is_public', true)->whereNotNull('verified_at')->count(),
            ],
            'score_bands' => $this->buildScoreBands($startDate),
            'audit_pipeline' => $auditPipeline,
            'funnel' => $this->buildFunnel($startDate),
            'top_sectors' => $this->buildTopDimension('sector', $startDate),
            'top_countries' => $this->buildTopDimension('country', $startDate),
            'founders' => $founders,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildOutreachAnalytics(string $dateRange, string $currency): array
    {
        $range = $this->resolveDateRange($dateRange);
        $curr = $this->resolveCurrency($currency);
        $startDate = $this->startDateForRange($range);

        $scansContacted = DiagnosticSession::whereNotNull('contacted_at')
            ->when($startDate, fn ($q) => $q->where('contacted_at', '>=', $startDate))
            ->count();
        $assessmentApps = PiaApplication::where('source', 'assessment_page')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->count();
        $paymentRequests = PiaApplication::where('source', 'diagnostic_tier_selection')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->count();
        $contactForms = ContactMessage::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $callsScheduled = InvestorInterest::where('type', 'founder_call')
            ->whereNotNull('scheduled_at')
            ->when($startDate, fn ($q) => $q->where('scheduled_at', '>=', $startDate))
            ->count();

        $channels = [
            ['label' => 'Assessment Applications', 'count' => $assessmentApps, 'color' => '#3A54A5'],
            ['label' => 'Payment Requests (PIA)', 'count' => $paymentRequests, 'color' => '#0EA5E9'],
            ['label' => 'Self-Scans Contacted', 'count' => $scansContacted, 'color' => '#10B981'],
            ['label' => 'Contact Form Messages', 'count' => $contactForms, 'color' => '#F59E0B'],
            ['label' => 'Scheduled Founder Calls', 'count' => $callsScheduled, 'color' => '#8B5CF6'],
        ];

        $recentLeads = PiaApplication::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (PiaApplication $app) => [
                'id' => $app->id,
                'channel' => $app->source === 'diagnostic_tier_selection' ? 'Payment Request' : 'Assessment',
                'name' => $app->name,
                'company' => $app->company,
                'email' => $app->email,
                'status' => $app->status,
                'date' => $app->created_at?->format('d M Y'),
            ])
            ->values()
            ->all();

        return [
            'date_range' => $range,
            'currency' => $curr,
            'summary' => [
                'total_leads' => $assessmentApps + $paymentRequests + $contactForms,
                'contacted_total' => $scansContacted + PiaApplication::where('status', '!=', 'pending')->when($startDate, fn ($q) => $q->where('updated_at', '>=', $startDate))->count() + $callsScheduled,
                'converted' => PiaApplication::whereIn('status', ['converted', 'paid', 'approved'])->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count(),
                'calls_scheduled' => $callsScheduled,
            ],
            'outreach_breakdown' => $this->buildOutreachBreakdown($startDate),
            'channels' => $channels,
            'recent_leads' => $recentLeads,
        ];
    }
}

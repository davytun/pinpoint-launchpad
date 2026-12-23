<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditAssignment;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\FounderProfile;
use App\Models\Investor;
use App\Models\InvestorInterest;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Models\SpotlightEntry;
use App\Models\User;
use App\Services\GrowthAnalyticsService;
use App\Support\AdminActivity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        return $this->dashboard('platform');
    }

    public function founder(): Response
    {
        return $this->dashboard('founder');
    }

    public function investors(): Response
    {
        return $this->dashboard('investors');
    }

    private function dashboard(string $desk): Response
    {
        $user = Auth::user();
        $metrics = [];

        $dateRange = request('date_range', 'all');
        $startDate = match ($dateRange) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            'ytd' => now()->startOfYear(),
            '12m' => now()->subMonths(12),
            default => null,
        };

        $showFounder = in_array($desk, ['platform', 'founder'], true);
        $showInvestors = in_array($desk, ['platform', 'investors'], true);
        $showPlatform = $desk === 'platform';

        if ($showFounder) {
            $metrics['my_open_messages'] = $user->adminUnreadMessagesCount();

            if ($user->isSuperAdmin()) {
                $metrics['unassigned_founder_messages'] = MessageThread::query()
                    ->where('admin_unread_count', '>', 0)
                    ->whereDoesntHave('founder.auditAssignment')
                    ->count();
            }

            if ($user->canManageAudit()) {
                if ($user->isSuperAdmin()) {
                    $metrics['total_founders'] = Founder::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
                    $metrics['active_audits'] = Payment::where('audit_status', 'in_progress')->count();
                    $metrics['pending_audits'] = Payment::where('audit_status', 'pending')->count();
                    $metrics['complete_audits'] = Payment::where('audit_status', 'complete')->count();
                    $metrics['high_scorers'] = DiagnosticSession::where('score', '>', 85)->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate))->count();
                    $metrics['needs_info_count'] = Payment::where('audit_status', 'needs_info')->count();
                    $metrics['audit_breakdown'] = [
                        ['label' => 'Not started',       'value' => $metrics['pending_audits'], 'color' => '#64748b', 'status' => 'pending'],
                        ['label' => 'In progress',       'value' => $metrics['active_audits'],  'color' => '#3A54A5', 'status' => 'in_progress'],
                        ['label' => 'Waiting on founder', 'value' => $metrics['needs_info_count'], 'color' => '#f59e0b', 'status' => 'needs_info'],
                        ['label' => 'Paused',            'value' => Payment::where('audit_status', 'on_hold')->count(), 'color' => '#f97316', 'status' => 'on_hold'],
                        ['label' => 'Finished',          'value' => $metrics['complete_audits'], 'color' => '#10b981', 'status' => 'complete'],
                    ];
                    $metrics['funnel'] = [
                        'signed_up' => Founder::count(),
                        'completed_diagnostic' => Founder::whereNotNull('diagnostic_session_id')->count(),
                        'uploaded_documents' => Founder::has('documents')->count(),
                        'audit_complete' => Founder::whereHas('payment', fn ($q) => $q->where('audit_status', 'complete'))->count(),
                    ];
                    $metrics['engagement_trend'] = self::engagementTrend();
                } else {
                    $assignedFounderIds = AuditAssignment::where('analyst_id', $user->id)->pluck('founder_id');
                    $metrics['my_assigned'] = $assignedFounderIds->count();
                    $metrics['active_audits'] = Founder::whereIn('id', $assignedFounderIds)->whereHas('payment', fn ($q) => $q->where('audit_status', 'in_progress'))->count();
                    $metrics['pending_audits'] = Founder::whereIn('id', $assignedFounderIds)->whereHas('payment', fn ($q) => $q->where('audit_status', 'pending'))->count();
                    $metrics['complete_audits'] = Founder::whereIn('id', $assignedFounderIds)->whereHas('payment', fn ($q) => $q->where('audit_status', 'complete'))->count();
                    $metrics['needs_info_count'] = Founder::whereIn('id', $assignedFounderIds)->whereHas('payment', fn ($q) => $q->where('audit_status', 'needs_info'))->count();
                    $onHold = Founder::whereIn('id', $assignedFounderIds)->whereHas('payment', fn ($q) => $q->where('audit_status', 'on_hold'))->count();
                    $metrics['audit_breakdown'] = [
                        ['label' => 'Not started',        'value' => $metrics['pending_audits'], 'color' => '#64748b', 'status' => 'pending'],
                        ['label' => 'In progress',        'value' => $metrics['active_audits'],  'color' => '#3A54A5', 'status' => 'in_progress'],
                        ['label' => 'Waiting on founder', 'value' => $metrics['needs_info_count'], 'color' => '#f59e0b', 'status' => 'needs_info'],
                        ['label' => 'Paused',             'value' => $onHold, 'color' => '#f97316', 'status' => 'on_hold'],
                        ['label' => 'Finished',           'value' => $metrics['complete_audits'], 'color' => '#10b981', 'status' => 'complete'],
                    ];
                    $metrics['engagement_trend'] = self::engagementTrend($assignedFounderIds->all());
                }
            }
        }

        if ($showInvestors && ($user->isSuperAdmin() || $user->isCompliance() || $user->isInvestorRelations())) {
            $metrics['pending_kyc'] = Investor::where('kyc_status', Investor::KYC_STATUS_PENDING)->count();
            $metrics['approved_kyc'] = Investor::where('kyc_status', Investor::KYC_STATUS_APPROVED)->count();
            $metrics['rejected_kyc'] = Investor::where('kyc_status', Investor::KYC_STATUS_REJECTED)->count();
            $metrics['active_investors'] = Investor::where('account_status', Investor::ACCOUNT_STATUS_ACTIVE)->count();
            $metrics['pending_interests'] = InvestorInterest::where('status', 'pending')->count();
            $metrics['scheduled_founder_calls'] = InvestorInterest::where('type', 'founder_call')
                ->whereNotNull('scheduled_at')
                ->whereNull('completed_at')
                ->count();
        }

        $currency = app(GrowthAnalyticsService::class)->resolveCurrency((string) request('currency', 'NGN'));

        // Platform finance + Founder desk finance snapshot (superadmin only).
        if (($showPlatform || $desk === 'founder') && $user->canAccessFinancials()) {
            $paidInCurrency = fn () => Payment::where('status', 'paid')->where('currency', $currency);

            $metrics['total_revenue'] = (int) $paidInCurrency()->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->sum('total_amount');
            $metrics['revenue_by_currency'] = self::revenueByCurrency($startDate);
            $metrics['revenue_this_month'] = (int) $paidInCurrency()
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('total_amount');
            $metrics['revenue_by_tier'] = [
                'foundation' => (int) $paidInCurrency()->where('tier', 'foundation')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->sum('total_amount'),
                'growth' => (int) $paidInCurrency()->where('tier', 'growth')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->sum('total_amount'),
                'institutional' => (int) $paidInCurrency()->where('tier', 'institutional')->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))->sum('total_amount'),
            ];

            $monthly = [];
            for ($i = 5; $i >= 0; $i--) {
                $date = now()->subMonths($i);
                $monthly[] = [
                    'month' => $date->format('M'),
                    'revenue' => (int) $paidInCurrency()
                        ->whereMonth('paid_at', $date->month)
                        ->whereYear('paid_at', $date->year)
                        ->sum('total_amount'),
                ];
            }
            $metrics['monthly_revenue'] = $monthly;
        }

        // Compact PIA queue signal for Founder overview (not a duplicate table widget).
        if ($desk === 'founder' && $user->canManageAudit()) {
            $metrics['pending_pia_count'] = PiaApplication::query()
                ->where('source', 'diagnostic_tier_selection')
                ->whereIn('status', ['pending', 'contacted'])
                ->count();
        }

        $needsAttention = [];
        $systemAlerts = [];

        if ($showFounder) {
            $pendingPiaCount = PiaApplication::query()
                ->where('source', 'diagnostic_tier_selection')
                ->whereIn('status', ['pending', 'contacted'])
                ->count();
            if ($pendingPiaCount > 0) {
                $needsAttention[] = [
                    'id' => 'pending_pia',
                    'title' => 'Payments waiting to confirm',
                    'description' => 'Someone asked to pay — confirm once the money lands.',
                    'count' => $pendingPiaCount,
                    'action_url' => $desk === 'founder' ? '/admin/founder/pia-requests' : '/admin/pia-requests',
                    'icon' => 'solar:card-send-bold-duotone',
                    'color' => 'amber',
                ];
            }

            $openAssessmentCount = PiaApplication::query()
                ->where('source', 'assessment_page')
                ->whereIn('status', ['pending', 'contacted'])
                ->count();
            if ($openAssessmentCount > 0) {
                $needsAttention[] = [
                    'id' => 'open_assessments',
                    'title' => 'Assessment applications',
                    'description' => 'Review them and reply with scope and fee.',
                    'count' => $openAssessmentCount,
                    'action_url' => $desk === 'founder' ? '/admin/founder/assessments' : '/admin/assessments',
                    'icon' => 'solar:clipboard-check-bold-duotone',
                    'color' => 'blue',
                ];
            }

            $unreadMessagesCount = $user->adminUnreadMessagesCount();
            if ($unreadMessagesCount > 0) {
                $needsAttention[] = [
                    'id' => 'unread_messages',
                    'title' => 'Unread messages',
                    'description' => 'Founders are waiting for a reply.',
                    'count' => $unreadMessagesCount,
                    'action_url' => '/admin/founder/messages',
                    'icon' => 'solar:letter-unread-bold-duotone',
                    'color' => 'blue',
                ];
            }
        }

        if ($showInvestors && ($user->isSuperAdmin() || $user->isCompliance())) {
            $pendingKycCount = Investor::where('kyc_status', 'pending')->count();
            if ($pendingKycCount > 0) {
                $needsAttention[] = [
                    'id' => 'pending_kyc',
                    'title' => 'Pending KYC Reviews',
                    'description' => 'Investor accounts waiting for KYC verification.',
                    'count' => $pendingKycCount,
                    'action_url' => '/admin/investors/accounts?kyc_status=pending',
                    'icon' => 'solar:shield-warning-bold-duotone',
                    'color' => 'amber',
                ];
            }

            $stuckKycCount = Investor::where('kyc_status', 'pending')
                ->where('updated_at', '<', now()->subHours(48))
                ->count();

            if ($stuckKycCount > 0) {
                $systemAlerts[] = [
                    'id' => 'stuck_kyc',
                    'title' => 'Stuck KYC Checks',
                    'description' => "{$stuckKycCount} pending KYC check".($stuckKycCount > 1 ? 's' : '').' stuck for >48 hours.',
                    'action_url' => '/admin/investors/accounts?kyc_status=pending',
                    'type' => 'warning',
                ];
            }
        }

        if ($showInvestors && ($user->isSuperAdmin() || $user->isInvestorRelations())) {
            $pendingInterestsCount = InvestorInterest::where('status', 'pending')->count();
            if ($pendingInterestsCount > 0) {
                $needsAttention[] = [
                    'id' => 'pending_interests',
                    'title' => 'Dealflow Requests',
                    'description' => 'Investor interest and data room requests pending decision.',
                    'count' => $pendingInterestsCount,
                    'action_url' => '/admin/investors/dealflow/interests?status=pending',
                    'icon' => 'solar:folder-with-files-bold-duotone',
                    'color' => 'blue',
                ];
            }

            $scheduledCallsCount = InvestorInterest::where('type', 'founder_call')
                ->whereNotNull('scheduled_at')
                ->whereNull('completed_at')
                ->count();

            if ($scheduledCallsCount > 0) {
                $needsAttention[] = [
                    'id' => 'scheduled_founder_calls',
                    'title' => 'Scheduled Founder Calls',
                    'description' => 'Upcoming coordinated investor-founder calls.',
                    'count' => $scheduledCallsCount,
                    'action_url' => '/admin/investors/dealflow/interests?call_status=scheduled',
                    'icon' => 'solar:phone-calling-bold-duotone',
                    'color' => 'emerald',
                ];
            }
        }

        if ($showFounder && $user->canManageAudit()) {
            if ($user->isSuperAdmin() && ($metrics['unassigned_founder_messages'] ?? 0) > 0) {
                $needsAttention[] = [
                    'id' => 'unassigned_founder_messages',
                    'title' => 'Unassigned founder messages',
                    'description' => 'Assign an analyst before responding so the founder has a clear owner.',
                    'count' => $metrics['unassigned_founder_messages'],
                    'action_url' => '/admin/founder/messages?unassigned=1',
                    'icon' => 'solar:user-plus-bold-duotone',
                    'color' => 'amber',
                ];
            }

            $pendingAuditsCount = Payment::where('audit_status', 'pending')->count();
            if ($pendingAuditsCount > 0) {
                $needsAttention[] = [
                    'id' => 'pending_audits',
                    'title' => 'Ready to start',
                    'description' => 'New founders who have not been started yet.',
                    'count' => $pendingAuditsCount,
                    'action_url' => '/admin/founder/founders?status=pending',
                    'icon' => 'solar:document-add-bold-duotone',
                    'color' => 'emerald',
                ];
            }
        }

        if ($showPlatform && $user->isSuperAdmin()) {
            $failedPaymentsCount = Payment::where('status', 'failed')
                ->where('created_at', '>=', now()->subHours(24))
                ->count();

            if ($failedPaymentsCount > 0) {
                $systemAlerts[] = [
                    'id' => 'failed_payments',
                    'title' => 'Failed Payments',
                    'description' => "{$failedPaymentsCount} payment".($failedPaymentsCount > 1 ? 's' : '').' failed in the last 24 hours.',
                    'action_url' => '/admin/revenue',
                    'type' => 'error',
                ];
            }
        }

        $recentActivity = match ($desk) {
            'investors' => $this->getInvestorDeskActivity($user),
            'founder' => $this->getRecentActivity($user),
            default => $user->isSuperAdmin() ? $this->getRecentActivity($user) : [],
        };

        // Dealflow handoff strip is investor-desk context only — not on Founder desk.
        $dealflowHandoff = null;
        if (
            ($desk === 'platform' && $user->isSuperAdmin())
            || ($desk === 'investors' && ($user->isSuperAdmin() || $user->isInvestorRelations()))
        ) {
            $dealflowHandoff = $this->dealflowHandoff();
        }

        $pendingPiaRequests = [];
        // Full PIA list lives on /admin/founder/pia-requests — overview only uses pending_pia_count + needs_attention.

        return Inertia::render('Admin/Dashboard', [
            'metrics' => $metrics,
            'recent_activity' => $recentActivity,
            'needs_attention' => $needsAttention,
            'system_alerts' => $systemAlerts,
            'dealflow_handoff' => $dealflowHandoff,
            'ceo_overview' => ($showPlatform && $user->isSuperAdmin()) ? $this->ceoOverview() : null,
            'growth' => ($showPlatform && $user->isSuperAdmin()) ? app(GrowthAnalyticsService::class)->buildAnalytics($dateRange, $currency) : null,
            'currency' => $currency,
            'pending_pia_requests' => $pendingPiaRequests,
            'user_role' => $user->role,
            'date_range' => $dateRange,
            'desk' => $desk,
        ]);
    }

    /**
     * CEO snapshot: this calendar month against last month. Revenue stays split by
     * currency (never summed). "Inquiries" = contact-form messages plus diagnostic
     * payment requests; "assessments" = assessment-page applications.
     *
     * @return array<string, mixed>
     */
    private function ceoOverview(): array
    {
        $thisStart = now()->startOfMonth();
        $lastStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastEnd = $thisStart->copy();

        $compare = function (callable $count) use ($thisStart, $lastStart, $lastEnd): array {
            $current = (int) $count($thisStart, null);
            $previous = (int) $count($lastStart, $lastEnd);

            return [
                'current' => $current,
                'previous' => $previous,
                'change_pct' => $previous > 0 ? (int) round((($current - $previous) / $previous) * 100) : null,
            ];
        };

        $between = fn ($query, string $column, Carbon $from, ?Carbon $to) => $query
            ->where($column, '>=', $from)
            ->when($to, fn ($q) => $q->where($column, '<', $to));

        $revenue = [];
        foreach (['NGN', 'USD'] as $currency) {
            $revenue[$currency] = $compare(fn ($from, $to) => $between(
                Payment::query()->where('status', 'paid')->where('currency', $currency), 'paid_at', $from, $to
            )->sum('total_amount'));
        }

        $activeSince = now()->subDays(30);
        $staffSince = now()->subDays(7);

        $team = AuditLog::query()
            ->where('actor_type', User::class)
            ->where('event', '!=', 'staff.login')
            ->where(function ($q) {
                foreach (AdminActivity::FEED_PATTERNS as $pattern) {
                    $q->orWhere('event', 'like', $pattern);
                }
            })
            ->latest()->latest('id')->limit(8)->get();
        $actors = User::whereIn('id', $team->pluck('actor_id')->unique())->pluck('name', 'id');

        return [
            'period_label' => $thisStart->format('F Y'),
            'revenue' => $revenue,
            'inquiries' => $compare(fn ($from, $to) => $between(ContactMessage::query(), 'created_at', $from, $to)->count()
                + $between(PiaApplication::query()->where('source', 'diagnostic_tier_selection'), 'created_at', $from, $to)->count()),
            'assessments' => $compare(fn ($from, $to) => $between(
                PiaApplication::query()->where('source', 'assessment_page'), 'created_at', $from, $to
            )->count()),
            'active_users' => [
                'founders' => Founder::where('last_login_at', '>=', $activeSince)->count(),
                'investors' => Investor::where('last_login_at', '>=', $activeSince)->count(),
                'staff' => User::where('last_login_at', '>=', $staffSince)->count(),
            ],
            'team_activity' => $team->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'actor' => $actors[(int) $log->actor_id] ?? 'Removed member',
                'label' => AdminActivity::label($log->event),
                'subject' => $log->metadata['subject'] ?? $log->metadata['target_email'] ?? null,
                'ago' => $log->created_at->diffForHumans(),
            ])->values()->all(),
        ];
    }

    /**
     * Founder audit → Spotlight publish → investor dealflow bridge counts.
     *
     * @return array{audit_complete: int, ready_to_publish: int, published: int, pending_interests: int}
     */
    private function dealflowHandoff(): array
    {
        $readyToPublish = FounderProfile::query()
            ->where('is_public', true)
            ->whereNotNull('verified_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereNotNull('spotlight_one_liner')
            ->where('spotlight_one_liner', '!=', '')
            ->whereNotNull('spotlight_summary')
            ->where('spotlight_summary', '!=', '')
            ->whereDoesntHave('spotlightEntry', fn ($query) => $query->whereNotNull('published_at'))
            ->whereHas(
                'founder.documents',
                fn ($query) => $query->where('visibility', 'spotlight')->where('is_reviewed', true)
            )
            ->count();

        return [
            'audit_complete' => Payment::where('audit_status', 'complete')->count(),
            'ready_to_publish' => $readyToPublish,
            'published' => SpotlightEntry::whereNotNull('published_at')->count(),
            'pending_interests' => InvestorInterest::where('status', 'pending')->count(),
        ];
    }

    public function revenue(): Response
    {
        $currency = strtoupper((string) request('currency', 'NGN'));
        $currency = in_array($currency, ['NGN', 'USD'], true) ? $currency : 'NGN';

        return Inertia::render('Admin/Revenue', [
            'metrics' => self::revenueMetrics($currency),
            'currency' => $currency,
            'user_role' => Auth::user()->role,
        ]);
    }

    public static function revenueMetrics(string $currency = 'NGN'): array
    {
        $paidPayments = fn () => Payment::query()
            ->where('status', 'paid')
            ->where('currency', $currency);

        return [
            'total_revenue' => (int) $paidPayments()->sum('total_amount'),
            'revenue_by_currency' => self::revenueByCurrency(),
            'revenue_this_month' => (int) $paidPayments()
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('total_amount'),
            'revenue_last_month' => (int) $paidPayments()
                ->whereMonth('paid_at', now()->subMonth()->month)
                ->whereYear('paid_at', now()->subMonth()->year)
                ->sum('total_amount'),
            'revenue_by_tier' => [
                'foundation' => (int) $paidPayments()->where('tier', 'foundation')->sum('total_amount'),
                'growth' => (int) $paidPayments()->where('tier', 'growth')->sum('total_amount'),
                'institutional' => (int) $paidPayments()->where('tier', 'institutional')->sum('total_amount'),
            ],
            'monthly_revenue' => collect(range(5, 0))->map(function ($i) use ($currency) {
                $date = now()->subMonths($i);

                return [
                    'month' => $date->format('M'),
                    'revenue' => (int) Payment::where('status', 'paid')
                        ->where('currency', $currency)
                        ->whereMonth('paid_at', $date->month)
                        ->whereYear('paid_at', $date->year)
                        ->sum('total_amount'),
                ];
            })->values()->all(),
            'recent_payments' => Payment::where('status', 'paid')
                ->where('currency', $currency)
                ->with('diagnosticSession:id,email')
                ->latest('paid_at')
                ->limit(20)
                ->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'customer_email' => $p->customer_email,
                    'tier' => $p->tier,
                    'total_amount' => $p->total_amount,
                    'currency' => $p->currency,
                    'paid_at' => $p->paid_at?->format('d M Y'),
                    'paystack_reference' => $p->paystack_reference,
                ]),
        ];
    }

    /**
     * Amounts in different currencies must never be added together. Keep the
     * financial dashboard totals explicit until a reporting exchange-rate policy exists.
     */
    private static function revenueByCurrency($startDate = null): array
    {
        $totals = Payment::query()
            ->where('status', 'paid')
            ->when($startDate, fn ($query) => $query->where('paid_at', '>=', $startDate))
            ->selectRaw('UPPER(currency) as currency, SUM(total_amount) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        return [
            'NGN' => (int) ($totals['NGN'] ?? 0),
            'USD' => (int) ($totals['USD'] ?? 0),
        ];
    }

    private function getInvestorDeskActivity($user): array
    {
        if (! ($user->isSuperAdmin() || $user->isCompliance() || $user->isInvestorRelations())) {
            return [];
        }

        $activity = [];

        if ($user->isSuperAdmin() || $user->isCompliance()) {
            Investor::query()
                ->with('profile')
                ->whereIn('kyc_status', [Investor::KYC_STATUS_PENDING, Investor::KYC_STATUS_APPROVED, Investor::KYC_STATUS_REJECTED])
                ->latest('updated_at')
                ->limit(8)
                ->get()
                ->each(function (Investor $investor) use (&$activity) {
                    $activity[] = [
                        'type' => 'kyc',
                        'description' => 'KYC '.$investor->kyc_status.' — '.($investor->profile?->full_name ?? $investor->email),
                        'time' => $investor->updated_at?->diffForHumans() ?? '',
                        'email' => $investor->email,
                    ];
                });
        }

        if ($user->isSuperAdmin() || $user->isInvestorRelations()) {
            InvestorInterest::query()
                ->with(['investor.profile', 'profile.founder'])
                ->latest()
                ->limit(8)
                ->get()
                ->each(function (InvestorInterest $interest) use (&$activity) {
                    $company = $interest->profile?->founder?->company_name ?? 'a startup';
                    $investorName = $interest->investor?->profile?->full_name ?? 'Investor';
                    $activity[] = [
                        'type' => 'interest',
                        'description' => "{$investorName} · {$interest->type} · {$company} ({$interest->status})",
                        'time' => $interest->created_at?->diffForHumans() ?? '',
                        'email' => $interest->investor?->email,
                    ];
                });
        }

        return array_slice($activity, 0, 12);
    }

    private function getRecentActivity($user): array
    {
        $activity = [];

        if ($user->isSuperAdmin()) {
            // Recent diagnostic completions
            $sessions = DiagnosticSession::whereNotNull('completed_at')
                ->latest('completed_at')
                ->limit(5)
                ->get();
            foreach ($sessions as $s) {
                $activity[] = [
                    'type' => 'diagnostic',
                    'description' => "Diagnostic done — score {$s->score}",
                    'time' => $s->completed_at?->diffForHumans(),
                    'email' => $s->email,
                    'href' => "/admin/founder/self-scans/{$s->id}",
                ];
            }

            // Recent payments
            $payments = Payment::where('status', 'paid')->with('diagnosticSession:id,email')->latest('paid_at')->limit(5)->get();
            foreach ($payments as $p) {
                $activity[] = [
                    'type' => 'payment',
                    'description' => 'Payment received · '.ucfirst((string) $p->tier).' plan',
                    'time' => $p->paid_at?->diffForHumans(),
                    'email' => $p->customer_email,
                ];
            }

            // Recent messages
            $messages = Message::where('sender_type', 'founder')->latest()->limit(5)->get();
            foreach ($messages as $m) {
                $activity[] = [
                    'type' => 'message',
                    'description' => 'New message from a founder',
                    'time' => $m->created_at->diffForHumans(),
                    'email' => null,
                ];
            }
        } else {
            // Analyst: assigned founders' status + recent thread activity
            $assignedFounderIds = AuditAssignment::where('analyst_id', $user->id)->pluck('founder_id');

            $statusPlain = [
                'pending' => 'not started yet',
                'in_progress' => 'in progress',
                'needs_info' => 'waiting on the founder',
                'on_hold' => 'paused',
                'complete' => 'finished',
                'unpaid' => 'payment not confirmed',
            ];

            Founder::query()
                ->with(['payment', 'messageThread'])
                ->whereIn('id', $assignedFounderIds)
                ->latest('updated_at')
                ->limit(8)
                ->get()
                ->each(function (Founder $founder) use (&$activity, $statusPlain) {
                    $status = $founder->payment?->audit_status ?? 'unpaid';
                    $plain = $statusPlain[$status] ?? str_replace('_', ' ', (string) $status);
                    $activity[] = [
                        'type' => 'message',
                        'description' => ($founder->company_name ?: $founder->full_name).' — '.$plain,
                        'time' => $founder->updated_at?->diffForHumans() ?? '',
                        'email' => $founder->email,
                    ];
                });

            MessageThread::query()
                ->with('founder:id,email,company_name,full_name')
                ->whereIn('founder_id', $assignedFounderIds)
                ->whereNotNull('last_message_at')
                ->latest('last_message_at')
                ->limit(8)
                ->get()
                ->each(function (MessageThread $thread) use (&$activity) {
                    $name = $thread->founder?->company_name ?? 'a founder';
                    $label = $thread->admin_unread_count > 0
                        ? "Unread message from {$name}"
                        : "Recent message with {$name}";

                    $activity[] = [
                        'type' => 'message',
                        'description' => $label,
                        'time' => $thread->last_message_at?->diffForHumans() ?? '',
                        'email' => $thread->founder?->email,
                    ];
                });
        }

        // Sort by most recent first (they're already roughly sorted but mixed)
        return array_slice($activity, 0, 15);
    }

    /**
     * Last 6 months of founder work: payments started vs reviews finished.
     *
     * @param  list<int|string>|null  $founderIds
     * @return list<array{month: string, started: int, finished: int}>
     */
    private static function engagementTrend(?array $founderIds = null): array
    {
        $monthly = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);

            if ($founderIds !== null) {
                $started = Founder::query()
                    ->whereIn('id', $founderIds)
                    ->whereHas('payment', function ($q) use ($date) {
                        $q->where('status', 'paid')
                            ->whereMonth('paid_at', $date->month)
                            ->whereYear('paid_at', $date->year);
                    })
                    ->count();

                $finished = Founder::query()
                    ->whereIn('id', $founderIds)
                    ->whereHas('payment', function ($q) use ($date) {
                        $q->where('audit_status', 'complete')
                            ->whereMonth('updated_at', $date->month)
                            ->whereYear('updated_at', $date->year);
                    })
                    ->count();
            } else {
                $started = Payment::query()
                    ->where('status', 'paid')
                    ->whereMonth('paid_at', $date->month)
                    ->whereYear('paid_at', $date->year)
                    ->count();

                $finished = Payment::query()
                    ->where('audit_status', 'complete')
                    ->whereMonth('updated_at', $date->month)
                    ->whereYear('updated_at', $date->year)
                    ->count();
            }

            $monthly[] = [
                'month' => $date->format('M'),
                'started' => (int) $started,
                'finished' => (int) $finished,
            ];
        }

        return $monthly;
    }
}

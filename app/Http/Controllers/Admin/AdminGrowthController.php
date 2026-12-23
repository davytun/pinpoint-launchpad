<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\DiagnosticSession;
use App\Models\Founder;
use App\Models\FounderProfile;
use App\Models\Investor;
use App\Models\InvestorInterest;
use App\Models\NewsletterSubscriber;
use App\Models\Payment;
use App\Models\PiaApplication;
use App\Services\GrowthAnalyticsService;
use App\Support\AdminActivity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminGrowthController extends Controller
{
    public function __construct(private GrowthAnalyticsService $growth) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Growth', $this->growth->buildAnalytics(
            (string) $request->query('date_range', 'all'),
            (string) $request->query('currency', 'NGN'),
        ));
    }

    public function users(Request $request): Response
    {
        return Inertia::render('Admin/Analytics/Users', $this->growth->buildUserAnalytics(
            (string) $request->query('date_range', 'all'),
            (string) $request->query('currency', 'NGN'),
        ));
    }

    public function financial(Request $request): Response
    {
        return Inertia::render('Admin/Analytics/Financial', $this->growth->buildFinancialAnalytics(
            (string) $request->query('date_range', 'all'),
            (string) $request->query('currency', 'NGN'),
        ));
    }

    public function founders(Request $request): Response
    {
        return Inertia::render('Admin/Analytics/Founders', $this->growth->buildFounderPerformance(
            (string) $request->query('date_range', 'all'),
            (string) $request->query('currency', 'NGN'),
        ));
    }

    public function outreach(Request $request): Response
    {
        return Inertia::render('Admin/Analytics/Outreach', $this->growth->buildOutreachAnalytics(
            (string) $request->query('date_range', 'all'),
            (string) $request->query('currency', 'NGN'),
        ));
    }

    public function exports(Request $request): Response
    {
        return Inertia::render('Admin/Analytics/Exports', [
            'date_range' => $this->growth->resolveDateRange((string) $request->query('date_range', 'all')),
            'currency' => $this->growth->resolveCurrency((string) $request->query('currency', 'NGN')),
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $dataset = (string) $request->query('dataset', 'summary');
        if (! in_array($dataset, ['summary', 'founders', 'payments', 'outreach', 'investors'], true)) {
            $dataset = 'summary';
        }

        $dateRange = $this->growth->resolveDateRange((string) $request->query('date_range', 'all'));
        $currency = $this->growth->resolveCurrency((string) $request->query('currency', 'NGN'));
        $startDate = $this->growth->startDateForRange($dateRange);

        AdminActivity::record($request, 'staff.growth.export', null, [
            'format' => 'excel',
            'dataset' => $dataset,
            'date_range' => $dateRange,
            'currency' => $currency,
        ]);

        $filename = sprintf('pinpoint-growth-%s-%s.xls', $dataset, now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($dataset, $startDate, $currency) {
            $rows = [];
            $collector = new class($rows) {
                public function __construct(public array &$rows) {}
            };

            $buffer = fopen('php://temp', 'r+');
            if ($buffer === false) {
                return;
            }

            match ($dataset) {
                'founders' => $this->writeFoundersCsv($buffer, $startDate),
                'payments' => $this->writePaymentsCsv($buffer, $startDate),
                'outreach' => $this->writeOutreachCsv($buffer, $startDate),
                'investors' => $this->writeInvestorsCsv($buffer, $startDate),
                default => $this->writeSummaryCsv($buffer, $startDate, $currency),
            };

            rewind($buffer);
            $parsedRows = [];
            while (($row = fgetcsv($buffer)) !== false) {
                $parsedRows[] = $row;
            }
            fclose($buffer);

            echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
            echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
            echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
            echo "<Worksheet ss:Name=\"Pinpoint Report\">\n<Table>\n";

            foreach ($parsedRows as $row) {
                echo '<Row>';
                foreach ($row as $cell) {
                    $escaped = htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $type = is_numeric($cell) ? 'Number' : 'String';
                    echo "<Cell><Data ss:Type=\"{$type}\">{$escaped}</Data></Cell>";
                }
                echo "</Row>\n";
            }

            echo "</Table>\n</Worksheet>\n</Workbook>";
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request): HttpResponse
    {
        $dataset = (string) $request->query('dataset', 'summary');
        if (! in_array($dataset, ['summary', 'founders', 'payments', 'outreach', 'investors'], true)) {
            $dataset = 'summary';
        }

        $dateRange = $this->growth->resolveDateRange((string) $request->query('date_range', 'all'));
        $currency = $this->growth->resolveCurrency((string) $request->query('currency', 'NGN'));
        $startDate = $this->growth->startDateForRange($dateRange);
        $analytics = $this->growth->buildAnalytics($dateRange, $currency);

        AdminActivity::record($request, 'staff.growth.export', null, [
            'format' => 'pdf',
            'dataset' => $dataset,
            'date_range' => $dateRange,
            'currency' => $currency,
        ]);

        $records = match ($dataset) {
            'founders' => Founder::with(['diagnosticSession:id,score,sector,country', 'payment:id,tier,audit_status'])
                ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->latest()
                ->limit(150)
                ->get()
                ->map(fn (Founder $f) => [
                    'name' => $f->full_name,
                    'company' => $f->company_name,
                    'email' => $f->email,
                    'sector' => $f->diagnosticSession?->sector ?? '—',
                    'score' => $f->diagnosticSession?->score,
                    'tier' => $f->payment?->tier ? ucfirst((string) $f->payment->tier) : '—',
                    'audit_status' => $f->payment?->audit_status ?? 'unpaid',
                    'date' => $f->created_at?->format('d M Y') ?? '—',
                ])->all(),
            'payments' => Payment::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->latest()
                ->limit(150)
                ->get()
                ->map(fn (Payment $p) => [
                    'email' => $p->customer_email,
                    'tier' => ucfirst((string) $p->tier),
                    'amount' => (int) $p->total_amount,
                    'currency' => strtoupper((string) $p->currency),
                    'status' => $p->status,
                    'reference' => $p->paystack_reference ?: 'Manual / PIA',
                    'date' => ($p->paid_at ?? $p->created_at)?->format('d M Y') ?? '—',
                ])->all(),
            'outreach' => PiaApplication::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->latest()
                ->limit(120)
                ->get()
                ->map(fn (PiaApplication $app) => [
                    'channel' => $app->source === 'diagnostic_tier_selection' ? 'Payment Request' : 'Assessment',
                    'name' => $app->name,
                    'company' => $app->company,
                    'email' => $app->email,
                    'status' => $app->status,
                    'date' => $app->created_at?->format('d M Y') ?? '—',
                ])->concat(
                    ContactMessage::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
                        ->latest()
                        ->limit(50)
                        ->get()
                        ->map(fn (ContactMessage $m) => [
                            'channel' => 'Contact Form',
                            'name' => $m->name,
                            'company' => $m->company_name ?: '—',
                            'email' => $m->email,
                            'status' => 'received',
                            'date' => $m->created_at?->format('d M Y') ?? '—',
                        ])
                )->values()->all(),
            'investors' => Investor::withCount('interests')
                ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
                ->latest()
                ->limit(150)
                ->get()
                ->map(fn (Investor $inv) => [
                    'email' => $inv->email,
                    'account_status' => $inv->account_status,
                    'kyc_status' => $inv->kyc_status,
                    'interests_count' => $inv->interests_count,
                    'date' => $inv->created_at?->format('d M Y') ?? '—',
                    'last_login' => $inv->last_login_at?->format('d M Y') ?? 'Never',
                ])->all(),
            default => [],
        };

        $pdf = Pdf::loadView('pdfs.growth-report', [
            'dataset' => $dataset,
            'analytics' => $analytics,
            'records' => $records,
        ]);
        $pdf->setPaper('A4', 'portrait');

        $filename = sprintf('pinpoint-%s-report-%s.pdf', $dataset, now()->format('Y-m-d'));

        return $pdf->download($filename);
    }

    public function export(Request $request): StreamedResponse
    {
        $dataset = (string) $request->query('dataset', 'summary');
        if (! in_array($dataset, ['summary', 'founders', 'payments', 'outreach', 'investors'], true)) {
            $dataset = 'summary';
        }

        $dateRange = $this->growth->resolveDateRange((string) $request->query('date_range', 'all'));
        $currency = $this->growth->resolveCurrency((string) $request->query('currency', 'NGN'));
        $startDate = $this->growth->startDateForRange($dateRange);

        AdminActivity::record($request, 'staff.growth.export', null, [
            'dataset' => $dataset,
            'date_range' => $dateRange,
            'currency' => $currency,
        ]);

        $filename = sprintf('pinpoint-growth-%s-%s.csv', $dataset, now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($dataset, $startDate, $currency) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Excel compatibility.
            fwrite($handle, "\xEF\xBB\xBF");

            match ($dataset) {
                'founders' => $this->writeFoundersCsv($handle, $startDate),
                'payments' => $this->writePaymentsCsv($handle, $startDate),
                'outreach' => $this->writeOutreachCsv($handle, $startDate),
                'investors' => $this->writeInvestorsCsv($handle, $startDate),
                default => $this->writeSummaryCsv($handle, $startDate, $currency),
            };

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveDateRange(string $range): string
    {
        return in_array($range, ['7d', '30d', '90d', 'ytd', '12m', 'all'], true) ? $range : 'all';
    }

    private function startDateForRange(string $range): ?Carbon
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

    private function buildRibbon(?Carbon $startDate, string $currency): array
    {
        $thisMonthStart = now()->startOfMonth();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = $thisMonthStart->copy();

        $pct = fn (int|float $curr, int|float $prev): ?int => $prev > 0
            ? (int) round((($curr - $prev) / $prev) * 100)
            : null;

        // 1. Total Signups (Founders + Investors + Newsletter Subscribers)
        $foundersCount = Founder::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $investorsCount = Investor::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();
        $subscribersCount = NewsletterSubscriber::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))->count();

        $signupsThisMonth = Founder::where('created_at', '>=', $thisMonthStart)->count()
            + Investor::where('created_at', '>=', $thisMonthStart)->count()
            + NewsletterSubscriber::where('created_at', '>=', $thisMonthStart)->count();
        $signupsLastMonth = Founder::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count()
            + Investor::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count()
            + NewsletterSubscriber::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count();

        // 2. Paid Conversions
        $paidTotal = Payment::where('status', 'paid')
            ->when($startDate, fn ($q) => $q->where('paid_at', '>=', $startDate))
            ->count();
        $diagnosticsTotal = DiagnosticSession::whereNotNull('completed_at')
            ->when($startDate, fn ($q) => $q->where('completed_at', '>=', $startDate))
            ->count();
        $paidThisMonth = Payment::where('status', 'paid')->where('paid_at', '>=', $thisMonthStart)->count();
        $paidLastMonth = Payment::where('status', 'paid')->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd])->count();

        // 3. Revenue (explicitly scoped to selected currency)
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

        // 4. People Contacted / Engaged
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

    private function buildTrajectory(): array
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

    private function buildFunnel(?Carbon $startDate): array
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

    private function buildPlanMix(?Carbon $startDate, string $currency): array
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

    private function buildOutreachBreakdown(?Carbon $startDate): array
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

    private function buildEcosystemMix(?Carbon $startDate): array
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

    private function buildScoreBands(?Carbon $startDate): array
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

    private function buildTopDimension(string $column, ?Carbon $startDate): array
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

    private function writeSummaryCsv($handle, ?Carbon $startDate, string $currency): void
    {
        $ribbon = $this->growth->buildRibbon($startDate, $currency);
        $funnel = $this->growth->buildFunnel($startDate);
        $planMix = $this->growth->buildPlanMix($startDate, $currency);
        $outreach = $this->growth->buildOutreachBreakdown($startDate);

        $this->csvRow($handle, ['Pinpoint Launchpad — Executive Growth Summary']);
        $this->csvRow($handle, ['Generated At', now()->toDateTimeString()]);
        $this->csvRow($handle, ['Reporting Currency', $currency]);
        $this->csvRow($handle, []);

        $this->csvRow($handle, ['KEY METRICS', 'Total', 'This Month', 'MoM Change %']);
        $this->csvRow($handle, ['Total Signups (Founders + Investors + Subscribers)', $ribbon['signups']['total'], $ribbon['signups']['this_month'], $ribbon['signups']['change_pct'] ?? 'N/A']);
        $this->csvRow($handle, ['Paid Customers', $ribbon['paid']['total'], $ribbon['paid']['this_month'], $ribbon['paid']['change_pct'] ?? 'N/A']);
        $this->csvRow($handle, ["Revenue ({$currency})", $ribbon['revenue']['total'], $ribbon['revenue']['this_month'], $ribbon['revenue']['change_pct'] ?? 'N/A']);
        $this->csvRow($handle, ['People Contacted / Engaged', $ribbon['contacted']['total'], $ribbon['contacted']['this_month'], $ribbon['contacted']['change_pct'] ?? 'N/A']);
        $this->csvRow($handle, []);

        $this->csvRow($handle, ['CONVERSION FUNNEL', 'Count']);
        foreach ($funnel as $step) {
            $this->csvRow($handle, [$step['stage'], $step['count']]);
        }
        $this->csvRow($handle, []);

        $this->csvRow($handle, ['PLAN MIX', 'Customers', "Revenue ({$currency})"]);
        foreach ($planMix as $tier) {
            $this->csvRow($handle, [$tier['label'], $tier['count'], $tier['revenue']]);
        }
        $this->csvRow($handle, []);

        $this->csvRow($handle, ['OUTREACH STATUS', 'Count']);
        foreach ($outreach as $row) {
            $this->csvRow($handle, [$row['label'], $row['value']]);
        }
    }

    private function writeFoundersCsv($handle, ?Carbon $startDate): void
    {
        $this->csvRow($handle, ['ID', 'Full Name', 'Company', 'Email', 'Phone', 'Diagnostic Score', 'Audit Status', 'Signed Up', 'Last Login']);

        Founder::with(['diagnosticSession:id,score', 'payment:id,audit_status'])
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->chunk(200, function ($founders) use ($handle) {
                foreach ($founders as $f) {
                    $this->csvRow($handle, [
                        $f->id,
                        $f->full_name,
                        $f->company_name,
                        $f->email,
                        $f->phone,
                        $f->diagnosticSession?->score,
                        $f->payment?->audit_status ?? 'unpaid',
                        $f->created_at?->toDateTimeString(),
                        $f->last_login_at?->toDateTimeString(),
                    ]);
                }
            });
    }

    private function writePaymentsCsv($handle, ?Carbon $startDate): void
    {
        $this->csvRow($handle, ['ID', 'Customer Email', 'Tier', 'Amount', 'Currency', 'Status', 'Audit Status', 'Reference', 'Paid At']);

        Payment::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->chunk(200, function ($payments) use ($handle) {
                foreach ($payments as $p) {
                    $this->csvRow($handle, [
                        $p->id,
                        $p->customer_email,
                        $p->tier,
                        $p->total_amount,
                        strtoupper((string) $p->currency),
                        $p->status,
                        $p->audit_status,
                        $p->paystack_reference,
                        $p->paid_at?->toDateTimeString(),
                    ]);
                }
            });
    }

    private function writeOutreachCsv($handle, ?Carbon $startDate): void
    {
        $this->csvRow($handle, ['Channel', 'Name', 'Company', 'Email', 'Stage / Tier', 'Status', 'Date']);

        PiaApplication::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->chunk(200, function ($apps) use ($handle) {
                foreach ($apps as $app) {
                    $this->csvRow($handle, [
                        $app->source === 'diagnostic_tier_selection' ? 'Payment Request' : 'Assessment Application',
                        $app->name,
                        $app->company,
                        $app->email,
                        $app->selected_tier ?? $app->stage,
                        $app->status,
                        $app->created_at?->toDateTimeString(),
                    ]);
                }
            });

        ContactMessage::when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->chunk(200, function ($messages) use ($handle) {
                foreach ($messages as $m) {
                    $this->csvRow($handle, [
                        'Contact Form',
                        $m->name,
                        $m->company_name,
                        $m->email,
                        '',
                        'received',
                        $m->created_at?->toDateTimeString(),
                    ]);
                }
            });
    }

    private function writeInvestorsCsv($handle, ?Carbon $startDate): void
    {
        $this->csvRow($handle, ['ID', 'Email', 'Account Status', 'KYC Status', 'Interests Submitted', 'Joined At', 'Last Login']);

        Investor::withCount('interests')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->latest()
            ->chunk(200, function ($investors) use ($handle) {
                foreach ($investors as $inv) {
                    $this->csvRow($handle, [
                        $inv->id,
                        $inv->email,
                        $inv->account_status,
                        $inv->kyc_status,
                        $inv->interests_count,
                        $inv->created_at?->toDateTimeString(),
                        $inv->last_login_at?->toDateTimeString(),
                    ]);
                }
            });
    }

    /**
     * Sanitize spreadsheet cells against CSV formula injection and write row.
     */
    private function csvRow($handle, array $values): void
    {
        $safe = array_map(function ($val) {
            $str = (string) ($val ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'".$str;
            }

            return $str;
        }, $values);

        fputcsv($handle, $safe);
    }
}

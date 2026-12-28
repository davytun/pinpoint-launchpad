<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Models\Investor;
use App\Models\ReportShare;
use App\Services\ReportBuilder;
use App\Services\ReportSharing;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reports founders chose to share with this investor. Read only, founder-safe view, every open is logged.
 * Anything not shared (or revoked) is a plain 404.
 */
class ReportController extends Controller
{
    public function __construct(private readonly ReportSharing $sharing, private readonly ReportBuilder $builder) {}

    public function index(): Response
    {
        /** @var Investor $investor */
        $investor = Auth::guard('investor')->user();

        return Inertia::render('Investor/Reports/Index', [
            'reports' => $this->sharing->reportsFor($investor)->map(fn ($r) => [
                'number' => $r->report_number,
                'version' => $r->version,
                'company' => $r->founder?->company_name,
                'finalised_at' => $r->finalised_at?->format('d M Y'),
            ])->values(),
        ]);
    }

    public function show(string $number): Response
    {
        /** @var Investor $investor */
        $investor = Auth::guard('investor')->user();

        $shared = ReportShare::where('investor_id', $investor->getKey())->where('report_number', $number)->whereNull('revoked_at')->exists();
        $report = $shared && $investor->canAccessProtectedInvestorContent() ? $this->sharing->latestFinal($number) : null;

        abort_unless($report, 404);

        $this->sharing->logView($report, $investor);
        $view = $this->builder->founderView($report->load('assessment', 'founder'));

        return Inertia::render('Investor/Reports/Show', [
            'report' => ['number' => $report->report_number, 'version' => $report->version, 'company' => $report->founder?->company_name, 'finalised_at' => $report->finalised_at?->format('d M Y')],
            'sections' => collect($view)->map(fn ($s, $key) => ['key' => $key] + $s)->values(),
        ]);
    }
}

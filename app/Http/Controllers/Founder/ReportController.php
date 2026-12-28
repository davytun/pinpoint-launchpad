<?php

namespace App\Http\Controllers\Founder;

use App\Http\Controllers\Controller;
use App\Models\Founder;
use App\Models\Report;
use App\Models\ReportCorrection;
use App\Services\ReportBuilder;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The founder's own report. They see only the latest version that has been sent to them (or is final), built from the
 * founder-safe view, and can raise factual corrections inside the review window. Anything else is a plain 404.
 */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports, private readonly ReportBuilder $builder) {}

    private function founder(): Founder
    {
        return Auth::guard('founder')->user();
    }

    /** The newest report the founder is allowed to see. */
    private function current(Founder $founder): ?Report
    {
        return Report::where('founder_id', $founder->getKey())->whereIn('status', [Report::FOUNDER_REVIEW, Report::FINAL])
            ->orderByDesc('created_at')->orderByDesc('version')->first();
    }

    private function own(Founder $founder, string $id): Report
    {
        return Report::where('founder_id', $founder->getKey())->whereIn('status', [Report::FOUNDER_REVIEW, Report::FINAL])->whereKey($id)->firstOrFail();
    }

    public function show(): Response
    {
        $founder = $this->founder();
        $report = $this->current($founder);

        if (! $report) {
            return Inertia::render('Founder/Report/Show', ['report' => null, 'in_progress' => Report::where('founder_id', $founder->getKey())->where('status', Report::DRAFT)->exists()]);
        }

        $view = $this->builder->founderView($report->load('assessment', 'founder'));

        return Inertia::render('Founder/Report/Show', [
            'in_progress' => Report::where('founder_id', $founder->getKey())->where('status', Report::DRAFT)->exists(),
            'report' => [
                'id' => $report->id,
                'number' => $report->report_number,
                'version' => $report->version,
                'status' => $report->status,
                'closes' => $report->review_closes_at?->format('d M Y'),
                'can_correct' => $report->status === Report::FOUNDER_REVIEW && $report->review_closes_at?->endOfDay()->isFuture(),
            ],
            'sections' => collect($view)->map(fn ($s, $key) => ['key' => $key] + $s)->values(),
            'sharing' => $this->sharingPayload($founder, $report),
            'corrections' => ReportCorrection::where('report_id', $report->getKey())->latest()->get()->map(fn ($c) => [
                'id' => $c->id, 'body' => $c->body, 'status' => $c->status, 'response' => $c->response, 'at' => $c->created_at->format('d M Y'),
            ])->values(),
        ]);
    }

    /**
     * Who the founder may share with and who already can read. Only a report that has been made final can be shared.
     *
     * @return array<string, mixed>
     */
    private function sharingPayload(Founder $founder, Report $report): array
    {
        $sharing = app(\App\Services\ReportSharing::class);

        return [
            'enabled' => $report->finalised_at !== null,
            'candidates' => collect($sharing->candidates($founder))->map(fn ($i) => ['id' => $i->id, 'name' => $i->profile?->full_name ?? 'Investor', 'firm' => $i->profile?->company_name])->values(),
            'shares' => \App\Models\ReportShare::where('founder_id', $founder->getKey())->where('report_number', $report->report_number)->whereNull('revoked_at')->with('investor.profile')->get()
                ->map(fn ($s) => ['id' => $s->id, 'investor_id' => $s->investor_id, 'name' => $s->investor?->profile?->full_name ?? 'Investor', 'firm' => $s->investor?->profile?->company_name, 'at' => $s->granted_at->format('d M Y')])->values(),
        ];
    }

    public function correct(Request $request, string $report): RedirectResponse
    {
        $founder = $this->founder();
        $report = $this->own($founder, $report);
        $data = $request->validate(['body' => ['required', 'string', 'min:10', 'max:1500']]);

        try {
            $this->reports->addCorrection($report, $founder, $data['body']);
        } catch (\DomainException $e) {
            return back()->withErrors(['body' => $e->getMessage()]);
        }

        return back()->with('success', 'Thank you. We will review your correction.');
    }

    public function approve(string $report): RedirectResponse
    {
        $founder = $this->founder();
        $report = $this->own($founder, $report);

        if ($report->status !== Report::FOUNDER_REVIEW) {
            return back()->with('info', 'This report is already final.');
        }

        if (! $this->reports->finalise($report, 'founder', (string) $founder->getKey())) {
            return back()->with('info', 'Your report is final once your corrections have been answered.');
        }

        return back()->with('success', 'Thank you. Your report is final.');
    }

    public function pdf(string $report): HttpResponse
    {
        $report = $this->own($this->founder(), $report);

        return $this->render($report);
    }

    private function render(Report $report): HttpResponse
    {
        $sections = $this->builder->founderView($report->load('assessment', 'founder'));

        return Pdf::loadView('pdfs.assessment-report', ['report' => $report, 'sections' => $sections])->download("{$report->report_number}-v{$report->version}.pdf");
    }
}

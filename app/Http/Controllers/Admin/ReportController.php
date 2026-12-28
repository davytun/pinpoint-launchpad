<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Founder;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportBuilder;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Founder desk: assessment reports. Superadmins see all; analysts only for founders assigned to them.
 */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports, private readonly ReportBuilder $builder) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $rows = Report::query()->with('founder:id,company_name,email')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('founder_id', $user->assignedFounderIds()))
            ->latest()->limit(100)->get()
            ->map(fn (Report $r) => $this->row($r))->values();

        return Inertia::render('Admin/Reports/Index', ['reports' => $rows]);
    }

    public function store(Request $request, Founder $founder): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['superadmin', 'analyst'], true) && $user->canAccessFounder($founder->id), 403);

        try {
            $report = $this->reports->create($founder, $user->getKey());
        } catch (\DomainException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }

        PartnerFirmController::audit($request, 'admin.report.created', $report, ['founder_id' => $founder->id, 'report_number' => $report->report_number]);

        return redirect()->route('admin.reports.show', $report)->with('success', "Report {$report->report_number} started.");
    }

    public function show(Request $request, Report $report): Response
    {
        $this->authorizeReport($request->user(), $report);

        $report->load('founder:id,company_name,email', 'events');
        $names = User::whereIn('id', $report->events->where('actor_type', 'staff')->pluck('actor_id'))->pluck('name', 'id');

        return Inertia::render('Admin/Reports/Show', [
            'report' => $this->row($report) + [
                'founder_id' => $report->founder_id,
                'review_closes_at' => $report->review_closes_at?->format('d M Y'),
                'finalised_at' => $report->finalised_at?->format('d M Y'),
            ],
            'sections' => $this->builder->staffView($report->loadMissing('assessment', 'founder')),
            'issues' => $report->status === Report::DRAFT ? $this->builder->issues($report) : [],
            'editable' => $report->status === Report::DRAFT,
            'can_send' => $report->status === Report::DRAFT && $this->builder->issues($report) === [],
            'can_revise' => in_array($report->status, [Report::FOUNDER_REVIEW, Report::FINAL], true) && ! Report::where('founder_id', $report->founder_id)->where('status', Report::DRAFT)->exists(),
            'shares' => \App\Models\ReportShare::where('report_number', $report->report_number)->with('investor.profile')->latest()->get()->map(fn ($sh) => [
                'id' => $sh->id,
                'investor' => $sh->investor?->profile?->full_name ?? $sh->investor?->email ?? 'Investor',
                'granted_at' => $sh->granted_at->format('d M Y'),
                'active' => $sh->isActive(),
                'views' => \App\Models\ReportView::where('investor_id', $sh->investor_id)->whereIn('report_id', Report::where('report_number', $report->report_number)->select('id'))->count(),
            ])->values(),
            'corrections' => \App\Models\ReportCorrection::where('report_id', $report->getKey())->latest()->get()->map(fn ($c) => [
                'id' => $c->id, 'body' => $c->body, 'status' => $c->status, 'response' => $c->response, 'at' => $c->created_at->format('d M Y'),
            ])->values(),
            'events' => $report->events->sortByDesc('created_at')->map(fn ($e) => [
                'event' => $e->event,
                'by' => $e->actor_type === 'staff' ? ($names[(int) $e->actor_id] ?? 'Staff') : ($e->actor_type ?? 'System'),
                'at' => $e->created_at->format('d M Y, H:i'),
            ])->values(),
        ]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeReport($request->user(), $report);

        if ($report->status !== Report::DRAFT) {
            return back()->withErrors(['general' => 'Only a draft can be edited.']);
        }

        $data = $request->validate([
            'summary' => ['nullable', 'string', 'max:6000'],
            'actions' => ['nullable', 'array', 'max:30'],
            'actions.*' => ['nullable', 'string', 'max:500'],
            'observations' => ['nullable', 'array'],
            'observations.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->builder->saveText($report, $data);
        $this->reports->record($report, 'report.text_saved', 'staff', (string) $request->user()->getKey());

        return back()->with('success', 'Saved.');
    }

    public function rebuild(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeReport($request->user(), $report);

        if ($report->status !== Report::DRAFT) {
            return back()->withErrors(['general' => 'Only a draft can be refreshed.']);
        }

        // The assessment may have changed since the draft was started: refresh the scores and ratings it shows.
        $this->builder->build($report);
        $this->reports->record($report, 'report.rebuilt', 'staff', (string) $request->user()->getKey());

        return back()->with('success', 'Refreshed from the latest assessment.');
    }

    public function send(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeReport($request->user(), $report);

        try {
            $this->reports->send($report, $request->user()->getKey());
        } catch (\DomainException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }

        PartnerFirmController::audit($request, 'admin.report.sent', $report, ['report_number' => $report->report_number, 'version' => $report->version]);

        return back()->with('success', 'Sent to the founder. They have 5 business days to review it.');
    }

    public function revise(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeReport($request->user(), $report);

        try {
            $next = $this->reports->revise($report, $request->user()->getKey());
        } catch (\DomainException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }

        PartnerFirmController::audit($request, 'admin.report.revised', $next, ['report_number' => $next->report_number, 'version' => $next->version]);

        return redirect()->route('admin.reports.show', $next)->with('success', "Version {$next->version} started as a draft.");
    }

    public function answerCorrection(Request $request, Report $report, string $correction): RedirectResponse
    {
        $this->authorizeReport($request->user(), $report);
        $data = $request->validate(['accept' => ['required', 'boolean'], 'note' => ['required', 'string', 'max:1000']]);
        $row = \App\Models\ReportCorrection::where('report_id', $report->getKey())->whereKey($correction)->firstOrFail();

        try {
            $this->reports->answerCorrection($row, $request->user(), (bool) $data['accept'], $data['note']);
        } catch (\DomainException $e) {
            return back()->withErrors(['general' => $e->getMessage()]);
        }

        return back()->with('success', 'Answered.');
    }

    public function pdf(Request $request, Report $report)
    {
        $this->authorizeReport($request->user(), $report);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdfs.assessment-report', ['report' => $report->load('assessment', 'founder'), 'sections' => $this->builder->founderView($report)])
            ->download("{$report->report_number}-v{$report->version}.pdf");
    }

    public function revokeShare(Request $request, string $share): RedirectResponse
    {
        abort_unless($request->user()->role === 'superadmin', 403);
        $row = \App\Models\ReportShare::whereNull('revoked_at')->whereKey($share)->firstOrFail();

        app(\App\Services\ReportSharing::class)->revoke($row, 'staff');
        PartnerFirmController::audit($request, 'admin.report.share_revoked', $row, ['report_number' => $row->report_number]);

        return back()->with('success', 'Access removed.');
    }

    private function authorizeReport(User $user, Report $report): void
    {
        abort_unless(in_array($user->role, ['superadmin', 'analyst'], true) && $user->canAccessFounder($report->founder_id), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Report $r): array
    {
        return [
            'id' => $r->id,
            'number' => $r->report_number,
            'version' => $r->version,
            'status' => $r->status,
            'company' => $r->founder?->company_name ?? $r->founder?->email ?? 'Unnamed company',
            'created_at' => $r->created_at->format('d M Y'),
        ];
    }
}

<?php

namespace App\Services;

use App\Models\PartnerFinding;
use App\Models\PartnerRedFlag;
use App\Models\PartnerWorkOrder;
use App\Models\PartnerWorkOrderDocument;
use App\Models\Report;
use App\Models\ReportSection;
use App\Support\VerifiedProfileEligibility;
use Illuminate\Support\Str;

/**
 * Builds the report's sections from the assessment. Each section stores `auto` (rebuilt from the assessment while the
 * report is a draft) and `text` (what the analyst wrote, never overwritten by a rebuild).
 *
 * What a founder or investor may read comes only from `founderView()`, an allowlist: no restricted flags, no firm
 * unless it is a related party, no analyst-only notes.
 */
class ReportBuilder
{
    /** @var array<string, mixed>|null */
    private ?array $sections = null;

    /** Rebuilds every section's `auto` content, keeping the analyst's text. */
    public function build(Report $report): void
    {
        $auto = $this->autoContent($report->loadMissing('assessment', 'founder'));

        foreach (array_keys(config('report.sections')) as $key) {
            $section = ReportSection::firstOrNew(['report_id' => $report->getKey(), 'section_key' => $key]);
            $content = $section->content ?? [];
            $content['auto'] = $auto[$key] ?? [];
            $section->content = $content;
            $section->save();
        }

        unset($this->sections[$report->getKey()]);
    }

    /**
     * The eligibility section is written before the report is Final, so drop that one reason once it is. Everything else
     * stays as the founder saw it.
     */
    public function markFinal(Report $report): void
    {
        $section = ReportSection::where('report_id', $report->getKey())->where('section_key', 'verified_profile')->first();

        if (! $section) {
            return;
        }

        $content = $section->content;
        $reasons = array_values(array_diff($content['auto']['reasons'] ?? [], [VerifiedProfileEligibility::NOT_FINAL]));
        $content['auto'] = ['eligible' => $reasons === [], 'reasons' => $reasons];
        $section->update(['content' => $content]);

        unset($this->sections[$report->getKey()]);
    }

    /**
     * @param  array<string, mixed>  $text  analyst-written parts: summary (string), actions (list of strings), observations (matter name => string)
     */
    public function saveText(Report $report, array $text): void
    {
        $this->setText($report, 'summary', ['body' => $text['summary'] ?? '']);
        $this->setText($report, 'action_plan', ['items' => array_values(array_filter($text['actions'] ?? []))]);
        $this->setText($report, 'commercial', ['observations' => $text['observations'] ?? []]);
    }

    /**
     * Things that must be fixed before the draft goes to the founder.
     *
     * @return list<string>
     */
    public function issues(Report $report): array
    {
        $issues = [];
        $summary = trim((string) data_get($this->section($report, 'summary'), 'text.body', ''));

        if ($summary === '') {
            return ['Write the readiness summary.'];
        }

        foreach ($this->mustBeNamed($report) as $matter) {
            if (! Str::contains(Str::lower($summary), Str::lower($matter))) {
                $issues[] = "The summary does not name: {$matter}.";
            }
        }

        if (empty(data_get($this->section($report, 'action_plan'), 'text.items'))) {
            $issues[] = 'Add at least one action to the action plan.';
        }

        return $issues;
    }

    /**
     * Everything a founder may read. Rebuilt from the stored sections through an allowlist.
     *
     * @return array<string, array<string, mixed>>
     */
    public function founderView(Report $report): array
    {
        $view = [];

        foreach (config('report.sections') as $key => $meta) {
            $content = $this->section($report, $key)['auto'] ?? [];
            $text = $this->section($report, $key)['text'] ?? [];
            if ($key === 'dimensions') {
                // Counts of red flags are never shown outside staff: keep only the allowlisted fields.
                $content = collect($content)->map(fn ($d) => collect($d)->only(['dimension', 'score', 'matters'])->all())->all();
            }

            $view[$key] = ['title' => $meta['title'], 'auto' => $content, 'text' => $text];
        }

        return $view;
    }

    /** Sections for staff, with the source of each field. */
    public function staffView(Report $report): array
    {
        $out = [];

        foreach (config('report.sections') as $key => $meta) {
            $out[] = ['key' => $key, 'title' => $meta['title'], 'source' => $meta['source']] + ['auto' => $this->section($report, $key)['auto'] ?? [], 'text' => $this->section($report, $key)['text'] ?? []];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function section(Report $report, string $key): array
    {
        $this->sections ??= [];
        $this->sections[$report->getKey()] ??= $report->sections()->get()->keyBy('section_key');

        return $this->sections[$report->getKey()][$key]?->content ?? [];
    }

    private function setText(Report $report, string $key, array $text): void
    {
        $section = ReportSection::firstOrNew(['report_id' => $report->getKey(), 'section_key' => $key]);
        $content = $section->content ?? [];
        $content['text'] = $text;
        $section->content = $content;
        $section->save();
        unset($this->sections[$report->getKey()]);
    }

    /**
     * Matters whose rating is a material gap or red flag and may appear in the founder's report.
     *
     * @return list<string>
     */
    private function mustBeNamed(Report $report): array
    {
        return collect($this->ratingRows($report))->whereIn('rating', ['material_gap', 'red_flag'])->pluck('matter')->unique()->values()->all();
    }

    /**
     * Legal and commercial ratings that are safe to show, with restricted flags removed.
     *
     * @return list<array<string, mixed>>
     */
    private function ratingRows(Report $report): array
    {
        $assessment = $report->assessment;
        $restricted = $this->restrictedMatters($report);
        $labels = config('legal_matters.ratings');
        $findings = $this->findings($report);

        return $assessment->ratings()->whereIn('source', ['legal', 'commercial'])->get()
            ->reject(fn ($r) => $r->source === 'legal' && in_array($r->matter_key, $restricted, true))
            ->map(function ($r) use ($labels, $findings) {
                $finding = $r->source === 'legal' && ! $r->overridden_at ? $findings->first(fn ($f) => $f->matter_key === $r->matter_key) : null;

                return [
                    'matter' => $r->label ?? $r->matter_key,
                    'key' => $r->matter_key,
                    'dimension' => $r->dimension,
                    'market' => $r->market,
                    'source' => $r->overridden_at ? 'Pinpoint assessment' : ($r->source === 'legal' ? 'Legal review' : 'Pinpoint analyst'),
                    'rating' => $r->rating,
                    'rating_label' => $r->rating === 'not_verifiable' ? 'Not verified' : ($labels[$r->rating] ?? $r->rating),
                    'points' => $r->points,
                    'finding' => $finding?->finding,
                    'evidence' => $finding?->evidence,
                    'kind' => $r->source,
                ];
            })->values()->all();
    }

    /** @return list<string> */
    private function restrictedMatters(Report $report): array
    {
        return PartnerRedFlag::query()
            ->whereIn('partner_work_order_id', PartnerWorkOrder::where('founder_id', $report->founder_id)->select('id'))
            ->where('is_restricted', true)->pluck('matter_key')->filter()->all();
    }

    private function findings(Report $report)
    {
        return PartnerFinding::query()
            ->whereIn('partner_work_order_id', PartnerWorkOrder::where('founder_id', $report->founder_id)->whereNotNull('findings_accepted_at')->select('id'))
            ->get();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function autoContent(Report $report): array
    {
        $assessment = $report->assessment;
        $founder = $report->founder;
        $rows = $this->ratingRows($report);
        $band = collect(config('assessment_scoring.bands'))->firstWhere('key', $assessment->band);
        $orders = PartnerWorkOrder::where('founder_id', $report->founder_id)->whereNotNull('findings_accepted_at')->with('firm:id,name,is_related_party')->get();

        return [
            'cover' => [
                'report_number' => $report->report_number,
                'version' => $report->version,
                'status' => $report->status,
                'company' => $founder?->company_name,
                'date' => now()->format('d M Y'),
                'overall_score' => $assessment->overall_score,
                'band' => $band['label'] ?? null,
                'band_meaning' => $band['meaning'] ?? null,
                'legal_review_firm' => $this->firmLine($orders),
                'footer' => str_replace(':company', (string) $founder?->company_name, config('report.footer')),
            ],
            'scope' => [
                'stage' => $assessment->stage,
                'jurisdictions' => $orders->pluck('jurisdictions')->flatten()->unique()->values()->all(),
                'statement' => config('report.text.scope'),
            ],
            'dimensions' => collect($assessment->dimension_scores ?? [])->map(fn ($d, $name) => ['dimension' => $name] + $d)->values()->all(),
            'legal' => array_values(array_filter($rows, fn ($r) => $r['kind'] === 'legal')),
            'commercial' => array_values(array_filter($rows, fn ($r) => $r['kind'] === 'commercial')),
            'open_matters' => collect($rows)->reject(fn ($r) => $r['rating'] === 'verified')->sortBy([['points', 'asc'], ['matter', 'asc']])
                ->map(fn ($r) => ['matter' => $r['matter'], 'rating_label' => $r['rating_label'], 'dimension' => $r['dimension']])->values()->all(),
            'verified_profile' => $this->publicEligibility(VerifiedProfileEligibility::check($assessment, $report)),
            'accuracy_review' => ['statement' => config('report.text.accuracy_review'), 'closes' => $report->review_closes_at?->format('d M Y')],
            'notices' => ['statement' => config('report.text.notices')],
            'appendix' => PartnerWorkOrderDocument::query()
                ->whereIn('partner_work_order_id', PartnerWorkOrder::where('founder_id', $report->founder_id)->whereNotNull('findings_accepted_at')->select('id'))
                ->with('document:id,original_filename,category')->get()
                ->map(fn ($d) => ['name' => $d->document?->original_filename, 'category' => $d->document?->category])->filter(fn ($d) => $d['name'])->unique('name')->values()->all(),
        ];
    }

    /**
     * What the founder and investors may read about eligibility. Reasons that would reveal a red flag or a hold (which can be
     * restricted) are replaced by a neutral line.
     *
     * @param  array{eligible: bool, reasons: list<string>}  $check
     * @return array{eligible: bool, reasons: list<string>}
     */
    private function publicEligibility(array $check): array
    {
        $safe = array_values(array_filter($check['reasons'], fn ($r) => ! preg_match('/red flag|hold/i', $r)));

        if (count($safe) < count($check['reasons'])) {
            $safe[] = 'Other requirements are not met.';
        }

        return ['eligible' => $check['eligible'], 'reasons' => $safe];
    }

    /** Names the firm only as the setting allows: by default only when it is related to Pinpoint. */
    private function firmLine($orders): ?string
    {
        $mode = config('report.name_firm');

        if ($mode === 'never') {
            return null;
        }

        $firms = $orders->map->firm->filter()->unique('id')->filter(fn ($f) => $mode === 'always' || $f->is_related_party);

        return $firms->isEmpty() ? null : $firms->pluck('name')->implode(', ');
    }
}

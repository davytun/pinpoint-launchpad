<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommercialRatingsRequest;
use App\Models\Assessment;
use App\Models\Founder;
use App\Services\AssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Founder desk: the analyst's commercial ratings for a founder's assessment, plus a read-only view of the other sources.
 */
class AssessmentRatingController extends Controller
{
    public function __construct(private readonly AssessmentService $assessments) {}

    public function show(Request $request, Founder $founder): Response
    {
        abort_unless($request->user()->canAccessFounder($founder->id), 403);

        $assessment = $this->assessments->forFounder($founder);

        if (! $assessment->ratings()->where('source', 'self_scan')->exists()) {
            $this->assessments->syncSelfScan($founder);
        }

        $ratings = $assessment->ratings()->get();
        $commercial = $ratings->where('source', 'commercial')->keyBy('matter_key');

        return Inertia::render('Admin/Assessments/Show', [
            'founder' => ['id' => $founder->id, 'company' => $founder->company_name ?? $founder->email],
            'assessment' => $this->summary($assessment->refresh()),
            'matters' => collect(config('assessment_scoring.commercial_matters'))
                ->filter(fn ($m) => $m['stage'] <= $assessment->stage)
                ->map(fn ($m) => ['key' => $m['key'], 'name' => $m['name'], 'dimension' => $m['dimension'], 'rating' => $commercial[$m['key']]->rating ?? null])
                ->values(),
            'extras' => $commercial->filter(fn ($r) => str_starts_with($r->matter_key, 'extra_'))
                ->map(fn ($r) => ['label' => $r->label, 'rating' => $r->rating])->values(),
            'max_extras' => config('assessment_scoring.max_extra_metrics'),
            'ratings' => collect(config('assessment_scoring.analyst_ratings'))
                ->mapWithKeys(fn ($k) => [$k => config('legal_matters.ratings')[$k]]),
            'sources' => collect(config('assessment_scoring.sources'))->map(fn ($s) => [
                'source' => $s, 'count' => $ratings->where('source', $s)->count(),
            ])->values(),
            'editable' => $assessment->status === 'draft',
        ]);
    }

    public function update(CommercialRatingsRequest $request, Founder $founder): RedirectResponse
    {
        abort_unless($request->user()->canAccessFounder($founder->id), 403);

        $assessment = $this->assessments->forFounder($founder);

        if ($assessment->status !== 'draft') {
            return back()->withErrors(['general' => 'This assessment is final and can no longer be changed.']);
        }

        $this->assessments->saveCommercial($assessment, $request->validated('ratings'), $request->validated('extras') ?? []);
        $this->assessments->syncSelfScan($founder);

        PartnerFirmController::audit($request, 'admin.assessment.commercial_saved', $assessment, ['founder_id' => $founder->id]);

        return back()->with('success', 'Ratings saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Assessment $a): array
    {
        $band = collect(config('assessment_scoring.bands'))->firstWhere('key', $a->band);

        return [
            'stage' => $a->stage,
            'version' => $a->version,
            'status' => $a->status,
            'dimension_scores' => $a->dimension_scores ?? [],
            'overall_score' => $a->overall_score,
            'band' => $band['label'] ?? null,
            'weights_missing' => $a->weight_set_id === null,
            'on_hold' => $a->on_hold,
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommercialRatingsRequest;
use App\Models\Assessment;
use App\Models\Founder;
use App\Services\AssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use App\Models\AssessmentRating;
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
            'rows' => $this->rows($ratings, $assessment),
            'overrides' => $this->overrides($assessment, $request->user()->getKey(), $ratings),
            'rating_options' => collect(config('legal_matters.ratings'))->except('red_flag'),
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
     * Every rating on the assessment with where it came from. Staff see the source; a changed rating reads "Pinpoint assessment".
     *
     * @param  Collection<int, AssessmentRating>  $ratings
     * @return list<array<string, mixed>>
     */
    private function rows($ratings, Assessment $assessment): array
    {
        $labels = config('legal_matters.ratings');
        $pending = $assessment->overrides()->where('status', 'pending')->pluck('assessment_rating_id')->all();
        $sourceNames = ['legal' => 'Law firm', 'commercial' => 'Analyst', 'self_scan' => 'Founder Self-Scan'];

        return $ratings->sortBy(['dimension', 'source'])->map(fn (AssessmentRating $r) => [
            'id' => $r->id,
            'label' => $r->label ?? $r->matter_key,
            'dimension' => $r->dimension,
            'market' => $r->market,
            'source' => $r->overridden_at ? 'Pinpoint assessment' : $sourceNames[$r->source],
            'rating' => $r->rating,
            'rating_label' => $r->rating === 'not_verifiable' ? 'Not verified' : ($labels[$r->rating] ?? $r->rating),
            'original_label' => $r->original_rating ? ($labels[$r->original_rating] ?? $r->original_rating) : null,
            'points' => $r->points,
            'pending' => in_array($r->id, $pending, true),
            'overridable' => $r->source === 'legal' && $r->rating !== 'red_flag' && $assessment->status === 'draft' && ! in_array($r->id, $pending, true),
        ])->values()->all();
    }

    /**
     * Pending change requests plus the last few decided, with whether the signed-in user may decide each.
     *
     * @param  Collection<int, AssessmentRating>  $ratings
     * @return list<array<string, mixed>>
     */
    private function overrides(Assessment $assessment, int $userId, $ratings): array
    {
        $labels = config('legal_matters.ratings');
        $isSuper = request()->user()->role === 'superadmin';

        return $assessment->overrides()->with('requester:id,name', 'decider:id,name')->latest()->limit(15)->get()->map(fn ($o) => [
            'id' => $o->id,
            'matter' => $ratings->firstWhere('id', $o->assessment_rating_id)?->label ?? 'Matter',
            'from' => $labels[$o->from_rating] ?? $o->from_rating,
            'to' => $labels[$o->to_rating] ?? $o->to_rating,
            'reason' => $o->reason,
            'status' => $o->status,
            'requested_by' => $o->requester?->name,
            'requested_at' => $o->created_at->format('d M Y, H:i'),
            'decided_by' => $o->decider?->name,
            'decision_note' => $o->decision_note,
            'can_decide' => $o->status === 'pending' && $isSuper && $o->requested_by !== $userId,
        ])->all();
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

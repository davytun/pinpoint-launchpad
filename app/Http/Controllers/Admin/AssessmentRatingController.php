<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommercialRatingsRequest;
use App\Models\Assessment;
use App\Models\Founder;
use App\Services\AssessmentService;
use App\Support\AnalystMatters;
use App\Support\AssessmentQuestionnaire;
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

        $ratings = $assessment->ratings()->whereIn('source', config('assessment_scoring.sources'))->get();
        $commercial = $ratings->where('source', 'commercial')->keyBy('matter_key');

        return Inertia::render('Admin/Assessments/Show', [
            'founder' => ['id' => $founder->id, 'company' => $founder->company_name ?? $founder->email],
            'submission' => [
                'founder_submitted_at' => $founder->documents_submitted_at?->toIso8601String(),
                'completed_at' => $founder->submission_completed_at?->toIso8601String(),
                'completed_by' => $founder->submission_completed_by ? \App\Models\User::whereKey($founder->submission_completed_by)->value('name') : null,
                'can_change' => $request->user()->role === 'superadmin',
            ],
            'assessment' => $this->summary($assessment->refresh(), $this->concealed($request, $assessment)),
            'hold' => $this->hold($request, $assessment),
            'report' => [
                'blockers' => app(\App\Services\ReportService::class)->blockers($founder),
                'open' => \App\Models\Report::where('founder_id', $founder->getKey())->whereIn('status', \App\Models\Report::OPEN_STATUSES)->value('id'),
            ],
            'matters' => collect(AnalystMatters::forStage($assessment->stage))
                ->map(fn ($m) => ['key' => $m['key'], 'name' => $m['name'], 'dimension' => $m['dimension'], 'area' => AnalystMatters::isArea($m), 'rating' => $commercial[$m['key']]->rating ?? null])
                ->values(),
            'questionnaire' => $this->questionnaire($request, $founder, $assessment),
            'extras' => $commercial->filter(fn ($r) => str_starts_with($r->matter_key, 'extra_'))
                ->map(fn ($r) => ['label' => $r->label, 'rating' => $r->rating])->values(),
            'max_extras' => config('assessment_scoring.max_extra_metrics'),
            'ratings' => collect(config('assessment_scoring.analyst_ratings'))
                ->mapWithKeys(fn ($k) => [$k => config('legal_matters.ratings')[$k]]),
            'sources' => collect(config('assessment_scoring.sources'))->map(fn ($s) => [
                'source' => $s, 'count' => $ratings->where('source', $s)->count(),
            ])->values(),
            'editable' => $assessment->status === 'draft',
            'rows' => $this->rows($ratings, $assessment, $this->concealed($request, $assessment)),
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

        PartnerFirmController::audit($request, 'admin.assessment.commercial_saved', $assessment, ['founder_id' => $founder->id]);

        return back()->with('success', 'Ratings saved.');
    }

    /**
     * The founder's answers per topic with the client's reviewer notes. Staff only: the notes never go to a founder.
     *
     * @return array<string, mixed>
     */
    private function questionnaire(Request $request, Founder $founder, Assessment $assessment): array
    {
        $answers = AssessmentQuestionnaire::answers($founder);
        $keys = AssessmentQuestionnaire::questionKeys($assessment->stage);

        return [
            'submitted_at' => AssessmentQuestionnaire::isSubmitted($founder) ? $founder->questionnaire_submitted_at->toIso8601String() : null,
            'answered' => count(array_intersect($keys, array_keys($answers))),
            'total' => count($keys),
            'can_reopen' => $request->user()->role === 'superadmin',
            'topics' => array_map(fn (array $t) => [
                'key' => $t['key'],
                'name' => $t['name'],
                'dimension' => $t['dimension'],
                'questions' => array_map(fn (array $q) => ['text' => $q['text'], 'answer' => $answers[$q['key']] ?? null], $t['questions']),
                'notes' => config('assessment_reviewer_notes')[$t['key']],
            ], AssessmentQuestionnaire::forStage($assessment->stage)),
        ];
    }

    /** A restricted red-flag hold hides scores and flag detail from everyone except superadmins. */
    private function concealed(Request $request, Assessment $assessment): bool
    {
        return $assessment->on_hold && $request->user()->role !== 'superadmin' && $assessment->hasRestrictedFlag();
    }

    /**
     * The red-flag hold card. Decisions are visible to superadmins only.
     *
     * @return array<string, mixed>
     */
    private function hold(Request $request, Assessment $assessment): array
    {
        $isSuper = $request->user()->role === 'superadmin';
        $decisions = $assessment->holdDecisions()->with('decider:id,name')->where('round', $assessment->hold_round)->oldest()->get();
        $labels = ['proceed' => 'Proceed', 'ask_founder' => 'Ask the founder', 'close_engagement' => 'Close the engagement'];

        return [
            'state' => $assessment->hold_state,
            'active' => $assessment->on_hold,
            'round' => $assessment->hold_round,
            'restricted' => $isSuper && $assessment->hasRestrictedFlag(),
            'can_decide' => $isSuper && $assessment->on_hold && ! $decisions->contains('decided_by', $request->user()->getKey()),
            'options' => $labels,
            'decisions' => $isSuper ? $decisions->map(fn ($d) => [
                'by' => $d->decider?->name, 'decision' => $labels[$d->decision] ?? $d->decision, 'reason' => $d->reason, 'at' => $d->created_at->format('d M Y, H:i'),
            ])->values() : [],
        ];
    }

    /**
     * Every rating on the assessment with where it came from. Staff see the source; a changed rating reads "Pinpoint assessment".
     *
     * @param  Collection<int, AssessmentRating>  $ratings
     * @return list<array<string, mixed>>
     */
    private function rows($ratings, Assessment $assessment, bool $concealed): array
    {
        $labels = config('legal_matters.ratings');
        $pending = $assessment->overrides()->where('status', 'pending')->pluck('assessment_rating_id')->all();
        $sourceNames = ['legal' => 'Law firm', 'commercial' => 'Analyst'];

        return $ratings->sortBy(['dimension', 'source'])->map(fn (AssessmentRating $r) => $concealed && $r->rating === 'red_flag' ? [
            // A restricted case: staff outside the superadmin desk see only that it is on hold.
            'id' => $r->id, 'label' => 'On hold', 'dimension' => '', 'market' => null, 'source' => '', 'rating' => 'on_hold', 'rating_label' => 'On hold',
            'original_label' => null, 'points' => null, 'pending' => false, 'overridable' => false,
        ] : [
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
    private function summary(Assessment $a, bool $concealed): array
    {
        $band = collect(config('assessment_scoring.bands'))->firstWhere('key', $a->band);

        if ($concealed) {
            return ['stage' => $a->stage, 'version' => $a->version, 'status' => $a->status, 'dimension_scores' => [], 'overall_score' => null, 'band' => null, 'weights_missing' => false, 'on_hold' => true];
        }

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

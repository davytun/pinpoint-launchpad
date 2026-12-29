<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentOverride;
use App\Models\AssessmentRating;
use App\Models\DiagnosticQuestion;
use App\Models\Founder;
use App\Models\PartnerFinding;
use App\Models\PartnerWorkOrder;
use App\Models\ScoringWeightSet;
use App\Support\LegalMatters;

/**
 * Collects ratings from the three sources (firm findings, analyst, Self-Scan) onto one assessment per founder and stage,
 * and recalculates the cached scores through ScoringEngine.
 */
class AssessmentService
{
    public function __construct(private readonly ScoringEngine $engine) {}

    /** The stage assessed: the paid tier's stage or the highest Work Order stage, whichever is higher. */
    public function stageFor(Founder $founder): int
    {
        $founder->loadMissing('payment');

        return max(
            PartnerWorkOrder::stageForTier($founder->payment?->tier),
            (int) PartnerWorkOrder::where('founder_id', $founder->getKey())->max('stage'),
        );
    }

    /** The open (draft) assessment for the founder and stage, created on first use. */
    public function forFounder(Founder $founder, ?int $stage = null): Assessment
    {
        $stage ??= $this->stageFor($founder);

        return Assessment::query()
            ->where('founder_id', $founder->getKey())->where('stage', $stage)->where('status', 'draft')
            ->latest('version')->first()
            ?? Assessment::create([
                'founder_id' => $founder->getKey(),
                'stage' => $stage,
                'status' => 'draft',
                'hold_state' => 'none',
                'hold_round' => 1,
                'version' => (int) Assessment::where('founder_id', $founder->getKey())->where('stage', $stage)->max('version') + 1,
            ]);
    }

    /** Copies the firm's accepted ratings for one Work Order onto the assessment. */
    public function syncLegal(PartnerWorkOrder $order): Assessment
    {
        $assessment = $this->forFounder($order->founder, $this->stageFor($order->founder));
        // Stage 3 matters repeat per market: one Work Order per market, so the market is the order's jurisdictions.
        $market = $order->stage >= 3 ? implode(', ', $order->jurisdictions ?? []) : null;

        foreach (PartnerFinding::where('partner_work_order_id', $order->getKey())->get() as $finding) {
            $matter = LegalMatters::find($finding->matter_key);

            if (! $matter || ! $finding->rating) {
                continue;
            }

            $this->put($assessment, $matter['key'], 'legal', $matter['dimension'], $finding->rating, $market, $matter['name']);
        }

        return $this->recalculate($assessment);
    }

    /**
     * Maps each Self-Scan answer to a rating by rank within its question: best option 100, next 65, the rest 25.
     * Only the dimensions the Self-Scan covers at this stage are used.
     */
    public function syncSelfScan(Founder $founder): Assessment
    {
        $assessment = $this->forFounder($founder);
        $dimensions = config('assessment_scoring.self_scan_dimensions')[$assessment->stage] ?? [];
        $answers = collect($founder->diagnosticSession?->answers ?? [])->keyBy('question_id');

        AssessmentRating::where('assessment_id', $assessment->getKey())->where('source', 'self_scan')->delete();

        foreach (DiagnosticQuestion::active()->get() as $question) {
            $dimension = ucfirst($question->pillar === 'need' ? 'network' : $question->pillar);
            $letter = strtoupper((string) ($answers[$question->id]['answer'] ?? ''));

            if (! in_array($dimension, $dimensions, true) || $letter === '') {
                continue;
            }

            $rating = $this->selfScanRating($question->options ?? [], $letter);

            if ($rating) {
                $this->put($assessment, "self_scan_{$question->id}", 'self_scan', $dimension, $rating, null, $question->question_text);
            }
        }

        return $this->recalculate($assessment);
    }

    /**
     * @param  list<array<string, mixed>>  $options
     */
    public function selfScanRating(array $options, string $letter): ?string
    {
        $ranked = collect($options)->pluck('points')->unique()->sortDesc()->values();
        $chosen = collect($options)->first(fn ($o) => strtoupper($o['letter'] ?? '') === $letter);

        if (! $chosen) {
            return null;
        }

        // A superadmin can fix the rating of an answer; otherwise it follows the answer's rank.
        if (in_array($chosen['assessment_rating'] ?? null, ['verified', 'minor_gap', 'material_gap'], true)) {
            return $chosen['assessment_rating'];
        }

        return match ($ranked->search($chosen['points'] ?? 0)) {
            0 => 'verified',
            1 => 'minor_gap',
            default => 'material_gap',
        };
    }

    /**
     * Saves the analyst's commercial ratings. Cleared (null) matters are removed; extras are replaced as a set.
     *
     * @param  array<string, string|null>  $ratings  matter key => rating
     * @param  list<array{label: string, rating: string}>  $extras
     */
    public function saveCommercial(Assessment $assessment, array $ratings, array $extras): Assessment
    {
        foreach (config('assessment_scoring.commercial_matters') as $matter) {
            if ($matter['stage'] > $assessment->stage || ! array_key_exists($matter['key'], $ratings)) {
                continue;
            }

            if ($ratings[$matter['key']] === null) {
                AssessmentRating::where('assessment_id', $assessment->getKey())->where('matter_key', $matter['key'])->where('source', 'commercial')->delete();

                continue;
            }

            $this->put($assessment, $matter['key'], 'commercial', $matter['dimension'], $ratings[$matter['key']], null, $matter['name']);
        }

        AssessmentRating::where('assessment_id', $assessment->getKey())->where('source', 'commercial')->where('matter_key', 'like', 'extra_%')->delete();

        foreach (array_slice($extras, 0, (int) config('assessment_scoring.max_extra_metrics')) as $i => $extra) {
            $this->put($assessment, 'extra_'.($i + 1), 'commercial', config('assessment_scoring.extra_metric_dimension'), $extra['rating'], null, $extra['label']);
        }

        return $this->recalculate($assessment);
    }

    /**
     * Applies an approved override: the rating changes, the original is kept, and the row is marked as Pinpoint's.
     */
    public function applyOverride(AssessmentOverride $override): Assessment
    {
        $rating = $override->rating;

        $rating->update([
            'original_rating' => $rating->original_rating ?? $rating->rating,
            'rating' => $override->to_rating,
            'points' => $this->engine->pointsFor($override->to_rating),
            'overridden_at' => now(),
        ]);

        return $this->recalculate($override->assessment);
    }

    public function recalculate(Assessment $assessment): Assessment
    {
        $weights = ScoringWeightSet::active();
        $result = $this->engine->calculate(
            $assessment->ratings()->get()->map(fn ($r) => $r->only(['matter_key', 'dimension', 'market', 'rating', 'not_applicable']))->all(),
            $weights?->weights,
        );

        $assessment->update([
            'dimension_scores' => $result['dimensions'],
            'overall_score' => $result['overall'],
            'band' => $result['band']['key'] ?? null,
            'weight_set_id' => $weights?->id,
            'calculated_at' => now(),
        ]);

        // Red-flag hold is decided by people, not by the arithmetic: the hold service owns it.
        app(AssessmentHoldService::class)->sync($assessment);

        return $assessment;
    }

    private function put(Assessment $assessment, string $key, string $source, string $dimension, string $rating, ?string $market, ?string $label): void
    {
        // A rating Pinpoint overrode (with a second superadmin's approval) is never replaced by a later sync.
        $existing = AssessmentRating::where(['assessment_id' => $assessment->getKey(), 'matter_key' => $key, 'source' => $source, 'market' => $market])->first();

        if ($existing?->overridden_at) {
            return;
        }

        AssessmentRating::updateOrCreate(
            ['assessment_id' => $assessment->getKey(), 'matter_key' => $key, 'source' => $source, 'market' => $market],
            ['dimension' => $dimension, 'rating' => $rating, 'points' => $this->engine->pointsFor($rating), 'not_applicable' => false, 'label' => $label],
        );
    }
}

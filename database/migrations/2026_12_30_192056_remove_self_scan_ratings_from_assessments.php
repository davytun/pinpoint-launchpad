<?php

use App\Models\Assessment;
use App\Models\Report;
use App\Models\ScoringWeightSet;
use App\Services\ScoringEngine;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Self-Scan answers no longer count towards the paid score. Drop those ratings and recalculate, except where a report
     * has already gone to the founder: an issued report never changes.
     */
    public function up(): void
    {
        $issued = Report::where('status', '!=', Report::DRAFT)->pluck('assessment_id');
        $weights = ScoringWeightSet::active();

        Assessment::whereNotIn('id', $issued)->whereHas('ratings', fn ($q) => $q->where('source', 'self_scan'))->get()
            ->each(function (Assessment $assessment) use ($weights) {
                $assessment->ratings()->where('source', 'self_scan')->delete();
                $result = app(ScoringEngine::class)->calculate(
                    $assessment->ratings()->get()->map(fn ($r) => $r->only(['matter_key', 'dimension', 'market', 'rating', 'not_applicable']))->all(),
                    $weights?->weights,
                );
                $assessment->update([
                    'dimension_scores' => $result['dimensions'],
                    'overall_score' => $result['overall'],
                    'band' => $result['band']['key'] ?? null,
                ]);
            });
    }

    public function down(): void
    {
        // The deleted ratings came from Self-Scan answers, which are still stored on the diagnostic session.
    }
};

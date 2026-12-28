<?php

namespace App\Services;

/**
 * Pure scoring rules, no database. Input is a flat list of ratings; output is dimension scores, overall score and band.
 *
 * A rating row: ['matter_key' => string, 'dimension' => string, 'market' => ?string, 'rating' => ?string, 'not_applicable' => bool]
 */
class ScoringEngine
{
    public function pointsFor(?string $rating): ?int
    {
        return $rating !== null ? (config('assessment_scoring.points')[$rating] ?? null) : null;
    }

    /**
     * @param  list<array<string, mixed>>  $ratings
     * @return array<string, array{score: int, matters: int, not_verified: int, red_flags: int}>
     */
    public function dimensionScores(array $ratings): array
    {
        // Points per matter: a matter repeated across markets is averaged first, so a market-heavy matter does not outweigh others.
        $matters = [];

        foreach ($ratings as $row) {
            $points = ($row['not_applicable'] ?? false) ? null : $this->pointsFor($row['rating'] ?? null);

            if ($points === null) {
                continue; // Not applicable at this stage or not rated yet: left out of the average.
            }

            $matters[$row['dimension']][$row['matter_key']]['points'][] = $points;
            $matters[$row['dimension']][$row['matter_key']]['ratings'][] = $row['rating'];
        }

        $notVerified = config('assessment_scoring.not_verified_ratings');
        $result = [];

        foreach (config('assessment_scoring.dimensions') as $dimension) {
            if (empty($matters[$dimension])) {
                continue;
            }

            $scores = [];
            $nv = 0;
            $flags = 0;

            foreach ($matters[$dimension] as $matter) {
                $scores[] = array_sum($matter['points']) / count($matter['points']);
                $nv += count(array_intersect($matter['ratings'], $notVerified)) > 0 ? 1 : 0;
                $flags += in_array('red_flag', $matter['ratings'], true) ? 1 : 0;
            }

            $result[$dimension] = [
                'score' => (int) round(array_sum($scores) / count($scores)),
                'matters' => count($scores),
                'not_verified' => $nv,
                'red_flags' => $flags,
            ];
        }

        return $result;
    }

    /**
     * Weighted average of the dimensions that have a score. Returns null when no weights are saved or nothing is scored.
     *
     * @param  array<string, array{score: int}>  $dimensionScores
     * @param  array<string, int|float>|null  $weights
     */
    public function overall(array $dimensionScores, ?array $weights): ?int
    {
        if (empty($weights)) {
            return null;
        }

        $total = 0.0;
        $weightSum = 0.0;

        foreach ($dimensionScores as $dimension => $data) {
            $weight = (float) ($weights[$dimension] ?? 0);
            $total += $data['score'] * $weight;
            $weightSum += $weight;
        }

        return $weightSum > 0 ? (int) round($total / $weightSum) : null;
    }

    /**
     * @return array{key: string, label: string, meaning: string}
     */
    public function band(int $score): array
    {
        foreach (config('assessment_scoring.bands') as $band) {
            if ($score >= $band['min']) {
                return ['key' => $band['key'], 'label' => $band['label'], 'meaning' => $band['meaning']];
            }
        }

        $last = collect(config('assessment_scoring.bands'))->last();

        return ['key' => $last['key'], 'label' => $last['label'], 'meaning' => $last['meaning']];
    }

    /**
     * Whole calculation. `on_hold` is true when any rating is a red flag.
     *
     * @param  list<array<string, mixed>>  $ratings
     * @param  array<string, int|float>|null  $weights
     * @return array{dimensions: array<string, mixed>, overall: ?int, band: ?array<string, string>, on_hold: bool, weights_missing: bool}
     */
    public function calculate(array $ratings, ?array $weights): array
    {
        $dimensions = $this->dimensionScores($ratings);
        $overall = $this->overall($dimensions, $weights);

        return [
            'dimensions' => $dimensions,
            'overall' => $overall,
            'band' => $overall !== null ? $this->band($overall) : null,
            'on_hold' => collect($ratings)->contains(fn ($r) => ($r['rating'] ?? null) === 'red_flag' && ! ($r['not_applicable'] ?? false)),
            'weights_missing' => empty($weights),
        ];
    }
}

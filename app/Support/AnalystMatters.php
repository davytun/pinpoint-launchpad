<?php

namespace App\Support;

/**
 * The matters an analyst rates, from config/assessment_scoring.php.
 *
 * Areas with no document-based matter at a stage (Agility, Network; also Alignment and Operations at Stage 1) are rated by
 * the analyst from the founder's assessment questionnaire, one rating per topic, averaged like any other matter. At Stage 3
 * they get one rating each, from evidence. Self-Scan answers never count.
 */
class AnalystMatters
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function forStage(int $stage): array
    {
        $matters = array_filter(config('assessment_scoring.commercial_matters'), fn (array $m) => $m['stage'] <= $stage);
        $topics = array_filter(
            AssessmentQuestionnaire::forStage($stage),
            fn (array $t) => in_array($t['dimension'], config("assessment_scoring.rated_from_answers.{$stage}", []), true),
        );

        return [
            ...array_values($matters),
            ...array_map(fn (array $t) => ['key' => $t['key'], 'name' => $t['name'], 'dimension' => $t['dimension'], 'area' => true], array_values($topics)),
        ];
    }

    /** Whether the matter is an area rating, rather than one commercial or financial matter. */
    public static function isArea(array $matter): bool
    {
        return $matter['area'] ?? false;
    }

    /**
     * Area ratings based on what the founder told us, not on documents: every area below Stage 3.
     *
     * @return list<string>
     */
    public static function founderReportedKeys(int $stage): array
    {
        return $stage >= 3 ? [] : array_column(array_filter(self::forStage($stage), self::isArea(...)), 'key');
    }
}

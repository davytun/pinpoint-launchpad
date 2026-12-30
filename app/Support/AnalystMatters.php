<?php

namespace App\Support;

/**
 * The matters an analyst rates, from config/assessment_scoring.php.
 *
 * Areas with no document-based matter at a stage (Agility, Network; also Alignment and Operations at Stage 1) are rated by
 * the analyst from the founder's assessment questionnaire, and at Stage 3 from evidence. Self-Scan answers never count.
 */
class AnalystMatters
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function forStage(int $stage): array
    {
        return array_values(array_filter(
            config('assessment_scoring.commercial_matters'),
            fn (array $m) => $m['stage'] <= $stage && $stage <= ($m['last_stage'] ?? $stage),
        ));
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

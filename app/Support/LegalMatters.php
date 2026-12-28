<?php

namespace App\Support;

/**
 * Reads the legal matter checklist from config/legal_matters.php.
 */
class LegalMatters
{
    /**
     * Matters included at a stage (cumulative).
     *
     * @return list<array{key: string, name: string, stage: int, dimension: string}>
     */
    public static function forStage(int $stage): array
    {
        return array_values(array_filter(
            config('legal_matters.matters'),
            fn (array $matter) => $matter['stage'] <= $stage,
        ));
    }

    /**
     * @return array{key: string, name: string, stage: int, dimension: string}|null
     */
    public static function find(string $key): ?array
    {
        foreach (config('legal_matters.matters') as $matter) {
            if ($matter['key'] === $key) {
                return $matter;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function ratings(): array
    {
        return config('legal_matters.ratings');
    }

    public static function wordCount(string $text): int
    {
        return (int) preg_match_all('/\S+/u', $text);
    }
}

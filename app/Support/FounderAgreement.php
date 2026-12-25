<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Single source of truth for the Founder Services Agreement.
 * The text lives in resources/legal/founder-services-agreement.md.
 */
class FounderAgreement
{
    public static function version(): string
    {
        return (string) config('legal.founder_agreement_version');
    }

    public static function markdown(): string
    {
        return (string) file_get_contents(config('legal.founder_agreement_path'));
    }

    /**
     * Render the agreement to HTML. $fields maps Order Form placeholders
     * (e.g. client_name) to the literal text to substitute — used to inject
     * BoldSign text tags for the PDF template, or real values for display.
     * The source file is trusted (repo-controlled), so raw HTML is allowed.
     *
     * @param  array<string, string>  $fields
     */
    public static function html(array $fields = []): string
    {
        $markdown = self::markdown();

        foreach ($fields as $key => $value) {
            $markdown = str_replace('{{'.$key.'}}', $value, $markdown);
        }

        return Str::markdown($markdown, ['html_input' => 'allow']);
    }

    public static function tierName(?string $paymentTier): string
    {
        return (string) config('legal.tier_map.'.$paymentTier, ucfirst((string) $paymentTier));
    }
}

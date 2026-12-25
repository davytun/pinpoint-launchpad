<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Single source of truth for the Founder Services Agreement.
 * The text lives in resources/legal/founder-services-agreement.md.
 */
class FounderAgreement
{
    /**
     * Order Form placeholders in the agreement text => field label.
     * These ids are the BoldSign form-field ids: BoldSignService sends a value for each,
     * and the template generator turns each into a BoldSign text tag. Ids must be unique.
     */
    public const FIELDS = [
        'client_name' => 'Client name',
        'rc_number' => 'RC number',
        'country' => 'Country of incorporation',
        'authorized_user' => 'Authorized User',
        'authorized_position' => 'Position',
        'tier_selected' => 'Service and tier',
        'jurisdictions' => 'Jurisdictions',
        'fee' => 'Fee and currency',
        'date' => 'Date',
        'paid_by_name' => 'Paid by (Client)',
        'signer_name' => 'Signer name',
        'signer_position' => 'Signer position',
        'signer_date' => 'Signing date',
    ];

    /** The one placeholder that is a signature rather than a pre-filled text field. */
    public const SIGNATURE = 'client_signature';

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
        // Render first, substitute after: tag syntax contains pipes, which would break markdown tables.
        $html = Str::markdown(self::markdown(), ['html_input' => 'allow']);

        foreach ($fields as $key => $value) {
            $html = str_replace('{{'.$key.'}}', $value, $html);
        }

        return $html;
    }

    public static function tierName(?string $paymentTier): string
    {
        return (string) config('legal.tier_map.'.$paymentTier, ucfirst((string) $paymentTier));
    }
}

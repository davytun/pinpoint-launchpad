<?php

namespace App\Console\Commands;

use App\Support\FounderAgreement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;

class GenerateAgreementTemplate extends Command
{
    protected $signature = 'agreement:generate-template';

    protected $description = 'Render the Founder Services Agreement to a PDF with BoldSign text tags, ready to upload as the BoldSign template';

    /** Field ids here must match the ids BoldSignService sends in existingFormFields. */
    public const FIELDS = [
        'client_name',
        'rc_number',
        'country',
        'authorized_user',
        'authorized_position',
        'tier_selected',
        'jurisdictions',
        'fee',
        'date',
    ];

    public function handle(): int
    {
        $tags = [];
        foreach (self::FIELDS as $field) {
            $tags[$field] = '{{t:'.$field.';r:y;ro:y;}}';
        }

        $pdf = Pdf::loadView('documents.founder-services-agreement', [
            // Keep the Order Form (and its signature blocks) together on its own page.
            'html' => str_replace('<h2>Schedule 2', '<h2 style="page-break-before: always">Schedule 2', FounderAgreement::html($tags)),
            'version' => FounderAgreement::version(),
        ]);
        $pdf->setPaper('A4', 'portrait');

        $path = storage_path('app/founder-services-agreement-template.pdf');
        $pdf->save($path);

        $this->info('Template generated at: '.$path);
        $this->info('Upload to BoldSign, add the Client signature + date fields, then set BOLDSIGN_TEMPLATE_ID.');

        return self::SUCCESS;
    }
}

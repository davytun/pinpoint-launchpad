<?php

namespace App\Console\Commands;

use App\Support\FounderAgreement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;

class GenerateAgreementTemplate extends Command
{
    protected $signature = 'agreement:generate-template';

    protected $description = 'Render the Founder Services Agreement to a clean PDF (blank gaps for the form fields), ready to upload as the BoldSign template';

    public function handle(): int
    {
        // Blank gaps, no tag text: fields are placed by hand in the BoldSign template editor
        // using the ids in FounderAgreement::FIELDS. Table cells stay empty; the signature
        // block keeps a ruled line to draw each field over.
        $blank = str_repeat('&nbsp;', 36);
        $line = str_repeat('_', 28);

        $tags = [];
        foreach (array_keys(FounderAgreement::FIELDS) as $id) {
            $tags[$id] = $blank;
        }
        foreach (['signer_name', 'signer_position', 'signer_date'] as $id) {
            $tags[$id] = $line;
        }
        $tags[FounderAgreement::SIGNATURE] = $line;

        $pdf = Pdf::loadView('documents.founder-services-agreement', [
            // Keep the Order Form (and its signature blocks) together on its own page.
            'html' => str_replace('<h2>Schedule 2', '<h2 style="page-break-before: always">Schedule 2', FounderAgreement::html($tags)),
            'version' => FounderAgreement::version(),
        ]);
        $pdf->setPaper('A4', 'portrait');

        $path = storage_path('app/founder-services-agreement-template.pdf');
        $pdf->save($path);

        $this->info('Template generated at: '.$path);
        $this->info('Upload to BoldSign as a template, place the fields by hand using the ids in FounderAgreement::FIELDS, then set BOLDSIGN_TEMPLATE_ID.');

        return self::SUCCESS;
    }
}

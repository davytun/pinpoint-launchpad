<?php

namespace App\Services;

use App\Support\Pdf\StampFpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Stamps a client PDF with the viewer's firm, name, time and Work Order reference on every page.
 *
 * The watermark is vector text: it deters and traces leaks, it cannot stop a determined person
 * with PDF tools or a screenshot. Pages are re-drawn by FPDI, so the free parser cannot read
 * PDF 1.5+ compressed cross-reference streams or encrypted files; those fail preflight and
 * need an admin-supplied "firm copy".
 */
class PartnerDocumentStamper
{
    /** Source files above this size are refused (FPDI needs about 3.5x the file size in memory). */
    public const MAX_BYTES = 25 * 1024 * 1024;

    /**
     * @param  array{firm: string, user: string, reference: string, viewed_at: string, view_id?: string}  $context
     */
    public function stamp(string $bytes, array $context): string
    {
        $this->raiseMemoryLimit(strlen($bytes));

        $pdf = new StampFpdi('P', 'pt');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetCompression(true);
        $pdf->SetTitle('Confidential - '.$this->latin($context['reference']));
        $pdf->SetAuthor('Pinpoint');
        $pdf->SetSubject('Viewed by '.$this->latin($context['user']).' ('.$this->latin($context['firm']).')');
        $pdf->SetCreator('Pinpoint Launchpad');
        if (isset($context['view_id'])) {
            $pdf->SetKeywords('view:'.$context['view_id']);
        }

        $pageCount = $pdf->setSourceFile(StreamReader::createByString($bytes));

        $lines = [
            $this->latin($context['firm']).' - '.$this->latin($context['user']),
            $context['viewed_at'].' - '.$this->latin($context['reference']),
        ];

        for ($i = 1; $i <= $pageCount; $i++) {
            $template = $pdf->importPage($i);
            $size = $pdf->getTemplateSize($template);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($template);
            $pdf->tileWatermark($lines);
        }

        return $pdf->Output('S');
    }

    /**
     * Dry-run stamp. Returns the page count, or throws if the file cannot be watermarked.
     */
    public function preflight(string $bytes): int
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new \RuntimeException('The file is larger than 25 MB.');
        }

        if (! str_starts_with(ltrim($bytes), '%PDF')) {
            throw new \RuntimeException('The file is not a PDF.');
        }

        $this->stamp($bytes, ['firm' => 'Preflight', 'user' => 'Preflight', 'reference' => 'WO-0000-0000', 'viewed_at' => 'check']);

        return $this->countPages($bytes);
    }

    private function countPages(string $bytes): int
    {
        $pdf = new StampFpdi('P', 'pt');

        return $pdf->setSourceFile(StreamReader::createByString($bytes));
    }

    private function raiseMemoryLimit(int $size): void
    {
        $needed = (int) ($size * 4.5) + 48 * 1024 * 1024;
        $current = $this->bytes((string) ini_get('memory_limit'));

        if ($current !== -1 && $current < $needed) {
            @ini_set('memory_limit', (string) $needed);
        }
    }

    private function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '-1') {
            return -1;
        }
        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function latin(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text);

        return $converted === false ? (string) preg_replace('/[^\x20-\x7E]/', '?', $text) : $converted;
    }
}

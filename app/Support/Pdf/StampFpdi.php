<?php

namespace App\Support\Pdf;

use setasign\Fpdi\Fpdi;

/**
 * FPDI with alpha transparency and a diagonal tiled text watermark.
 */
class StampFpdi extends Fpdi
{
    /** @var array<int, array{ca: float, CA: float, BM: string, n?: int}> */
    protected array $extgstates = [];

    public function setAlpha(float $alpha): void
    {
        $n = count($this->extgstates) + 1;
        $this->extgstates[$n] = ['ca' => $alpha, 'CA' => $alpha, 'BM' => '/Normal'];
        $this->_out('/GS'.$n.' gs');
    }

    /**
     * @param  list<string>  $lines
     */
    public function tileWatermark(array $lines, float $angleDeg = 35, float $gray = 0.45, float $alpha = 0.22): void
    {
        $w = $this->w;
        $h = $this->h;
        $k = $this->k;
        $this->SetFont('Helvetica', 'B', 13);
        $fontKey = '/F'.$this->CurrentFont['i'];
        $size = 13;

        $a = deg2rad($angleDeg);
        $c = cos($a);
        $s = sin($a);
        $cx = $w / 2 * $k;
        $cy = $h / 2 * $k;
        $diag = sqrt($w * $w + $h * $h) * $k;

        $this->_out('q');
        $this->setAlpha($alpha);
        $this->_out(sprintf('%.3F g', $gray));
        $this->_out(sprintf('%.5F %.5F %.5F %.5F %.2F %.2F cm', $c, $s, -$s, $c, $cx, $cy));

        $lineGap = 18;
        $rowGap = count($lines) * $lineGap + 90;
        $textWidth = 0;
        foreach ($lines as $l) {
            $textWidth = max($textWidth, $this->GetStringWidth($l));
        }
        $colGap = $textWidth + 70;

        $row = 0;
        for ($y = -$diag / 2; $y < $diag / 2; $y += $rowGap, $row++) {
            $offset = ($row % 2) * ($colGap / 2);
            for ($x = -$diag / 2 + $offset; $x < $diag / 2; $x += $colGap) {
                foreach ($lines as $i => $line) {
                    $this->_out(sprintf('BT %s %d Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET', $fontKey, $size, $x, $y - $i * $lineGap, $this->_escape($line)));
                }
            }
        }
        $this->_out('Q');
    }

    protected function _putextgstates(): void
    {
        for ($i = 1; $i <= count($this->extgstates); $i++) {
            $this->_newobj();
            $this->extgstates[$i]['n'] = $this->n;
            $this->_put('<</Type /ExtGState');
            $this->_put(sprintf('/ca %.3F', $this->extgstates[$i]['ca']));
            $this->_put(sprintf('/CA %.3F', $this->extgstates[$i]['CA']));
            $this->_put('/BM '.$this->extgstates[$i]['BM']);
            $this->_put('>>');
            $this->_put('endobj');
        }
    }

    protected function _putresourcedict()
    {
        parent::_putresourcedict();
        $this->_put('/ExtGState <<');
        foreach ($this->extgstates as $k => $gs) {
            $this->_put('/GS'.$k.' '.$gs['n'].' 0 R');
        }
        $this->_put('>>');
    }

    protected function _putresources()
    {
        $this->_putextgstates();
        parent::_putresources();
    }
}

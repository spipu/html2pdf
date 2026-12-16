<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the barcodes and the QR codes
 */
class BarcodeRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private Layout $layout;
    private ?DebugInterface $debug = null;

    public function __construct(TcpdfProxy $pdf, ParsingCss $parsingCss, Layout $layout)
    {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->layout = $layout;
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->debug = $debug;
    }

    public function drawBarcode(array $properties): void
    {
        $properties['style']['color'] = $properties['style']['color'] ?? '#000000';

        $this->openStyle('barcode', $properties);

        $posX = $this->pdf->GetX();
        $posY = $this->pdf->GetY();
        $hasLabel = (($properties['label'] ?? 'label') !== 'none');

        // the height depends on the label
        [$width, $height] = $this->pdf->myBarcode(
            $properties['value'] ?? '0',
            strtoupper($properties['type'] ?? 'C39'),
            $posX,
            $posY,
            ($this->parsingCss->value['width'] ?: 50.),
            ($this->parsingCss->value['height'] ?: 10.),
            ($hasLabel ? $this->parsingCss->value['font-size'] : null),
            $this->parsingCss->value['color'],
            $properties['dimension'] ?? '1D'
        );

        $this->layout->addElement($posX, $posY, $width, $height);
        $this->pdf->SetXY($posX + $width, $posY);

        $this->closeStyle();
    }

    public function drawQrcode(array $properties): void
    {
        if ($this->debug !== null) {
            $this->debug->addStep('QRCODE');
        }

        $value = $properties['value'] ?? '';
        if ($value === '') {
            return;
        }

        $level = $properties['ec'] ?? 'H';
        if (!in_array($level, ['L', 'M', 'Q', 'H'], true)) {
            $level = 'H';
        }

        // the border is drawn by TCPDF
        $hasBorder = (($properties['style']['border'] ?? '') !== 'none');
        unset($properties['style']['border']);
        $properties['style']['color'] = $properties['style']['color'] ?? '#000000';
        $properties['style']['background-color'] = $properties['style']['background-color'] ?? '#FFFFFF';

        $this->openStyle('qrcode', $properties);

        $posX = $this->pdf->GetX();
        $posY = $this->pdf->GetY();
        $size = (max($this->parsingCss->value['width'], $this->parsingCss->value['height']) ?: 50.);

        if (!$this->layout->isMeasuring()) {
            $style = [
                'fgcolor' => $this->parsingCss->value['color'],
                'bgcolor' => $this->parsingCss->value['background']['color'],
                'border'  => $hasBorder,
                'padding' => ($hasBorder ? 'auto' : 0),
            ];
            $this->pdf->write2DBarcode($value, 'QRCODE,'.$level, $posX, $posY, $size, $size, $style);
        }

        $this->layout->addElement($posX, $posY, $size, $size);
        $this->pdf->SetX($posX + $size);

        $this->closeStyle();
    }

    private function openStyle(string $tagName, array $properties): void
    {
        $this->parsingCss->save();
        $this->parsingCss->analyse($tagName, $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();
    }

    private function closeStyle(): void
    {
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
    }
}

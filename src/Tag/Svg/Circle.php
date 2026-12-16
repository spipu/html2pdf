<?php
/**
 * Html2Pdf Library - Tag class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tag\Svg;

use Spipu\Html2Pdf\Tag\AbstractSvgTag;

class Circle extends AbstractSvgTag
{
    public function getName(): string
    {
        return 'circle';
    }

    protected function drawSvg(array $properties): void
    {
        $styles = $this->parsingCss->getSvgStyle($this->getName(), $properties);
        $style = $this->pdf->svgSetStyle($styles);

        $cx = 0.;
        if (isset($properties['cx'])) {
            $cx = $this->cssConverter->convertToMM($properties['cx'], $this->renderers->getSvg()->getProperty('w'));
        }

        $cy = 0.;
        if (isset($properties['cy'])) {
            $cy = $this->cssConverter->convertToMM($properties['cy'], $this->renderers->getSvg()->getProperty('h'));
        }

        $r = 0.;
        if (isset($properties['r'])) {
            $r = $this->cssConverter->convertToMM($properties['r'], $this->renderers->getSvg()->getProperty('w'));
        }

        // a value that can not be converted: nothing to draw
        if (($cx === null) || ($cy === null) || ($r === null)) {
            return;
        }

        $this->pdf->svgEllipse($cx, $cy, $r, $r, $style);
    }
}

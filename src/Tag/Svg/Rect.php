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
namespace Spipu\Html2Pdf\Tag\Svg;

use Spipu\Html2Pdf\Tag\AbstractSvgTag;

/**
 * Tag Rect
 */
class Rect extends AbstractSvgTag
{
    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return 'rect';
    }

    /**
     * @inheritdoc
     */
    protected function drawSvg(array $properties): void
    {
        $styles = $this->parsingCss->getSvgStyle($this->getName(), $properties);
        $style = $this->pdf->svgSetStyle($styles);

        $x = 0.;
        if (isset($properties['x'])) {
            $x = $this->cssConverter->convertToMM($properties['x'], $this->svgDrawer->getProperty('w'));
        }

        $y = 0.;
        if (isset($properties['y'])) {
            $y = $this->cssConverter->convertToMM($properties['y'], $this->svgDrawer->getProperty('h'));
        }

        $w = 0.;
        if (isset($properties['w'])) {
            $w = $this->cssConverter->convertToMM($properties['w'], $this->svgDrawer->getProperty('w'));
        }

        $h = 0.;
        if (isset($properties['h'])) {
            $h = $this->cssConverter->convertToMM($properties['h'], $this->svgDrawer->getProperty('h'));
        }

        // a value that can not be converted: nothing to draw
        if (($x === null) || ($y === null) || ($w === null) || ($h === null)) {
            return;
        }

        $this->pdf->svgRect($x, $y, $w, $h, $style);
    }
}

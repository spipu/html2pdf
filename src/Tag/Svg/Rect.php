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

class Rect extends AbstractSvgTag
{
    public function getName(): string
    {
        return 'rect';
    }

    protected function drawSvg(array $properties): void
    {
        $styles = $this->parsingCss->getSvgStyle($this->getName(), $properties);
        $style = $this->getDrawer()->setStyle($styles);

        $distances = $this->readDistances($properties, ['x' => 'w', 'y' => 'h', 'w' => 'w', 'h' => 'h']);
        if ($distances === null) {
            return;
        }

        [$x, $y, $width, $height] = $distances;
        $this->getDrawer()->drawRect($x, $y, $width, $height, $style);
    }
}

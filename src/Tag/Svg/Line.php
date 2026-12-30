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

class Line extends AbstractSvgTag
{
    public function getName(): string
    {
        return 'line';
    }

    protected function drawSvg(array $properties): void
    {
        $styles = $this->parsingCss->getSvgStyle($this->getName(), $properties);
        $styles['fill'] = null;
        $style = $this->getDrawer()->setStyle($styles);

        $distances = $this->readDistances($properties, ['x1' => 'w', 'y1' => 'h', 'x2' => 'w', 'y2' => 'h']);
        if ($distances === null) {
            return;
        }

        [$startX, $startY, $endX, $endY] = $distances;
        $this->getDrawer()->drawLine($startX, $startY, $endX, $endY, $style);
    }
}

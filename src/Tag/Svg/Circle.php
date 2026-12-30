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
        $style = $this->getDrawer()->setStyle($styles);

        $distances = $this->readDistances($properties, ['cx' => 'w', 'cy' => 'h', 'r' => 'w']);
        if ($distances === null) {
            return;
        }

        [$centerX, $centerY, $radius] = $distances;
        $this->getDrawer()->drawEllipse($centerX, $centerY, $radius, $radius, $style);
    }
}

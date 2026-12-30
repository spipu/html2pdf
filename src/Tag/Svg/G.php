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

class G extends AbstractSvgTag
{
    public function getName(): string
    {
        return 'g';
    }

    public function open(array $properties): bool
    {
        if ($this->renderers->getSvg()->isMeasuringLine()) {
            return false;
        }

        $this->openSvg($properties);
        $this->drawSvg($properties);

        return true;
    }

    public function close(array $properties): bool
    {
        $this->closeSvg();

        return true;
    }

    protected function drawSvg(array $properties): void
    {
        $styles = $this->parsingCss->getSvgStyle($this->getName(), $properties);
        $this->getDrawer()->setStyle($styles);
    }
}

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

namespace Spipu\Html2Pdf\Tag;

use Spipu\Html2Pdf\Parsing\SvgValues;

/**
 * SVG tags drawn from a list of points
 */
abstract class AbstractSvgPointsTag extends AbstractSvgTag
{
    protected function drawSvg(array $properties): void
    {
        $this->drawActions($this->readPoints($properties['points'] ?? ''), $properties);
    }

    /**
     * @param string $points points attribute of the tag
     *
     * @return array<int, array> drawing actions, see SvgPathDrawer::draw
     */
    protected function readPoints(string $points): array
    {
        $svg = $this->renderers->getSvg();

        $actions = [];
        foreach (array_chunk(SvgValues::split($points), 2) as $point) {
            // a lone last coordinate is ignored
            if (count($point) < 2) {
                break;
            }

            $actions[] = [
                ($actions === [] ? 'M' : 'L'),
                $this->cssConverter->convertToMM($point[0], $svg->getProperty('w')),
                $this->cssConverter->convertToMM($point[1], $svg->getProperty('h')),
            ];
        }

        if (($actions !== []) && $this->isClosed()) {
            $actions[] = ['z'];
        }

        return $actions;
    }

    /**
     * @return bool true to join the last point to the first one
     */
    abstract protected function isClosed(): bool;
}

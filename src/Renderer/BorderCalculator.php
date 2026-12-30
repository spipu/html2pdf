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

/**
 * Compute the widths and the rounded corners of the borders read by the CSS parser
 */
class BorderCalculator
{
    /**
     * Get the width in mm of the border of each side: l, t, r and b
     *
     * @return array<string, float>
     */
    public function getWidths(array $border): array
    {
        $widths = [];
        foreach (['l', 't', 'r', 'b'] as $side) {
            $widths[$side] = (float) $border[$side]['width'];
        }

        return $widths;
    }

    public function isRounded(array $border): bool
    {
        foreach ($border['radius'] as $values) {
            if (((float) $values[0] > 0) && ((float) $values[1] > 0)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the radius in mm of each corner of a rectangle, null for a square corner.
     * Like in CSS, the radius are reduced together when they are too big for the rectangle
     *
     * @return array<string, float[]|null>
     */
    public function getRadius(array $border, float $width, float $height): array
    {
        $radius = [];
        foreach (['tl', 'tr', 'br', 'bl'] as $corner) {
            $radius[$corner] = [
                $this->convertRadius($border['radius'][$corner][0], $width),
                $this->convertRadius($border['radius'][$corner][1], $height),
            ];
            if (($radius[$corner][0] <= 0) || ($radius[$corner][1] <= 0)) {
                $radius[$corner] = [0., 0.];
            }
        }

        $ratio = min(
            $this->getRatio($width, $radius['tl'][0] + $radius['tr'][0]),
            $this->getRatio($width, $radius['bl'][0] + $radius['br'][0]),
            $this->getRatio($height, $radius['tl'][1] + $radius['bl'][1]),
            $this->getRatio($height, $radius['tr'][1] + $radius['br'][1])
        );

        foreach ($radius as $corner => [$horizontal, $vertical]) {
            $radius[$corner] = null;
            if (($horizontal > 0) && ($ratio > 0)) {
                $radius[$corner] = [$horizontal * $ratio, $vertical * $ratio];
            }
        }

        return $radius;
    }

    /**
     * Get the radius of the corners of an area that is inside a rectangle
     *
     * @param array<string, float[]|null> $radius radius of the corners: tl, tr, br and bl, null for a square corner
     * @param array<string, float> $margins distances between the sides of the rectangle and of the area: l, t, r and b
     *
     * @return array<string, float[]|null>
     */
    public function reduceRadius(array $radius, array $margins): array
    {
        foreach ($radius as $corner => $values) {
            if ($values === null) {
                continue;
            }

            // the corner tl is on the sides t and l
            $horizontal = $values[0] - $margins[$corner[1]];
            $vertical = $values[1] - $margins[$corner[0]];

            $radius[$corner] = null;
            if (($horizontal > 0) && ($vertical > 0)) {
                $radius[$corner] = [$horizontal, $vertical];
            }
        }

        return $radius;
    }

    /**
     * @param float|string $radius distance in mm, or percentage of the side
     * @param float $side size of the side, in mm
     */
    private function convertRadius(float|string $radius, float $side): float
    {
        if (is_string($radius)) {
            return (float) $radius * $side / 100.;
        }

        return $radius;
    }

    private function getRatio(float $side, float $sumRadius): float
    {
        if (($sumRadius <= 0.) || ($sumRadius <= $side)) {
            return 1.;
        }

        return max(0., $side / $sumRadius);
    }
}

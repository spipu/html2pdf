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

use Spipu\Html2Pdf\Model\BorderSide;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the sides and the corners of the borders: solid, double, dashed or dotted
 */
class BorderRenderer
{
    private TcpdfProxy $pdf;

    public function __construct(TcpdfProxy $pdf)
    {
        $this->pdf = $pdf;
    }

    /**
     * Draw the rounded corner at the start of a side
     *
     * @param BorderSide $side side that starts with the corner
     * @param string $type type of the border to use
     */
    public function drawCorner(BorderSide $side, string $type): void
    {
        $this->pdf->SetFillColorArray($side->color);

        $points = $side->getCornerPoints();
        if ($type === 'double') {
            $this->drawDoubleCorner($points);
            return;
        }

        $this->drawCurve($points);
    }

    public function drawSide(BorderSide $side): void
    {
        $this->pdf->SetFillColorArray($side->color);

        switch ($side->type) {
            case 'solid':
                $this->drawSolidSide($side);
                break;

            case 'double':
                $this->drawDoubleSide($side);
                break;

            case 'dashed':
                $this->drawSquareCorners($side);
                $this->drawDashes($side, $side->width * 3.);
                break;

            case 'dotted':
                $this->drawSquareCorners($side);
                $this->drawDashes($side, $side->width);
                break;
        }
    }

    /**
     * Like the lines of a double border, each curve has a third of the width
     *
     * @param array $points see BorderSide::getCornerPoints
     */
    private function drawDoubleCorner(array $points): void
    {
        if (count($points) === 5) {
            [$ext1, $ext2, $int1, $int2, $center] = $points;

            $this->drawCurve([$ext1, $ext2, $this->getThird($ext1, $int1), $this->getThird($ext2, $int2), $center]);
            $this->drawCurve([$this->getThird($int1, $ext1), $this->getThird($int2, $ext2), $int1, $int2, $center]);
            return;
        }

        // the radius is smaller than the border: only the external side is a curve
        [$ext1, $ext2, $int, $center] = $points;
        $angle = (($ext1[0] === $center[0]) ? [$ext2[0], $ext1[1]] : [$ext1[0], $ext2[1]]);
        $extAngle = $this->getThird($angle, $int);

        $this->drawCurve([$ext1, $ext2, $extAngle, $center]);
        $this->drawPolygon([$ext1, $this->getThird($ext1, $int), $extAngle]);
        $this->drawPolygon([$ext2, $this->getThird($ext2, $int), $extAngle]);
        $this->drawPolygon([$this->getThird($int, $ext1), $this->getThird($int, $angle), $this->getThird($int, $ext2), $int]);
    }

    private function drawSolidSide(BorderSide $side): void
    {
        [$ext1, $ext2, $int2, $int1] = $side->getLinePoints();

        $this->drawPolygon(array_filter([$side->getStartCorner(), $ext1, $ext2, $side->getEndCorner(), $int2, $int1]));
    }

    /**
     * Two lines: each one has a third of the width
     */
    private function drawDoubleSide(BorderSide $side): void
    {
        [$ext1, $ext2, $int2, $int1] = $side->getLinePoints();
        $start = $side->getStartCorner();
        $end = $side->getEndCorner();

        if (($start !== null) && ($end !== null)) {
            $this->drawPolygon([
                $this->getThird($int1, $start),
                $this->getThird($int1, $ext1),
                $this->getThird($int2, $ext2),
                $this->getThird($int2, $end),
                $int2,
                $int1,
            ]);
            $this->drawPolygon([
                $start,
                $this->getThird($start, $ext1),
                $this->getThird($end, $ext2),
                $end,
                $this->getThird($end, $int2),
                $this->getThird($start, $int1),
            ]);
            return;
        }

        $start ??= $ext1;
        $end ??= $ext2;
        $this->drawPolygon([$this->getThird($int1, $start), $this->getThird($int2, $end), $int2, $int1]);
        $this->drawPolygon([$start, $end, $this->getThird($end, $int2), $this->getThird($start, $int1)]);
    }

    /**
     * The square corners of a dashed or dotted side are always filled
     */
    private function drawSquareCorners(BorderSide $side): void
    {
        [$ext1, $ext2, $int2, $int1] = $side->getLinePoints();

        if ($side->getStartCorner() !== null) {
            $this->drawPolygon([$side->getStartCorner(), $ext1, $int1]);
        }
        if ($side->getEndCorner() !== null) {
            $this->drawPolygon([$ext2, $side->getEndCorner(), $int2]);
        }
    }

    /**
     * Draw the dashes from the middle of the side to its two ends
     *
     * @param BorderSide $side side to draw
     * @param float $size length of a dash, and of the space between two dashes, in mm
     */
    private function drawDashes(BorderSide $side, float $size): void
    {
        [$ext1, $ext2, $int2, $int1] = $side->getLinePoints();

        $axis = ($side->isVertical ? 1 : 0);
        $halfLength = abs(($ext2[$axis] - $ext1[$axis]) * 0.5);

        $outside = $ext1;
        $outside[$axis] = ($ext2[$axis] + $ext1[$axis]) * 0.5;
        $inside = $int1;
        $inside[$axis] = ($int1[$axis] + $int2[$axis]) * 0.5;

        // a side that is too short for two dashes starts with a space
        $isOddDrawn = ($halfLength / $size < 0.5);

        for ($index = 0; $halfLength - $size * ($index - 0.5) > 0; $index++) {
            if (($index % 2 === 1) !== $isOddDrawn) {
                continue;
            }

            $start = max(-$halfLength, $size * ($index - 0.5));
            $end = min($halfLength, $size * ($index + 0.5));
            $this->drawDash($outside, $inside, $axis, $start, $end);

            // the first dash is on the middle
            if ($index > 0) {
                $this->drawDash($outside, $inside, $axis, -$start, -$end);
            }
        }
    }

    /**
     * @param array $outside middle of the external line
     * @param array $inside middle of the internal line
     * @param int $axis 0 for a horizontal side, 1 for a vertical one
     * @param float $start distance from the middle to the start of the dash, in mm
     * @param float $end distance from the middle to the end of the dash, in mm
     */
    private function drawDash(array $outside, array $inside, int $axis, float $start, float $end): void
    {
        $points = [$outside, $outside, $inside, $inside];
        $points[0][$axis] += $start;
        $points[1][$axis] += $end;
        $points[2][$axis] += $end;
        $points[3][$axis] += $start;

        $this->drawPolygon($points);
    }

    /**
     * @param array $points see BorderSide::getCornerPoints
     */
    private function drawCurve(array $points): void
    {
        if (count($points) === 5) {
            $this->pdf->drawCurve(...array_merge(...$points));
            return;
        }

        $this->pdf->drawCorner(...array_merge(...$points));
    }

    private function drawPolygon(array $points): void
    {
        $this->pdf->Polygon(array_merge(...$points), 'F');
    }

    /**
     * Point at a third of the way between 2 points
     *
     * @return array{0: float, 1: float}
     */
    private function getThird(array $from, array $to): array
    {
        return [($to[0] - $from[0]) * 0.33 + $from[0], ($to[1] - $from[1]) * 0.33 + $from[1]];
    }
}

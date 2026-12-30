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

use Spipu\Html2Pdf\Exception\HtmlParsingException;

/**
 * Draw the SVG paths: lines, curves and arcs that follow each other. The distances are in mm
 */
class SvgPathDrawer
{
    private SvgDrawer $drawer;

    // start of the current part of the path: the Z action goes back to it
    private float $startX;
    private float $startY;

    // last position
    private float $x;
    private float $y;

    // last direction point of the last curve: the S and T actions continue it
    private float $directionX;
    private float $directionY;

    private string $lastType;

    public function __construct(SvgDrawer $drawer)
    {
        $this->drawer = $drawer;
    }

    /**
     * @param array<int, array> $actions letter of each action, like in the d attribute of a path tag, then its values
     * @param string $style see SvgDrawer::setStyle
     *
     * @throws HtmlParsingException
     */
    public function draw(array $actions, string $style): void
    {
        $this->startPath();

        foreach ($actions as $action) {
            $name = array_shift($action);
            $type = strtoupper($name);
            if ($type !== $name) {
                $action = $this->getAbsoluteValues($type, $action);
            }

            $this->drawAction($type, $action, $name);
            $this->lastType = $type;
        }

        $this->drawer->endPath($style);
    }

    private function startPath(): void
    {
        $this->startX = 0.;
        $this->startY = 0.;
        $this->x = 0.;
        $this->y = 0.;
        $this->directionX = 0.;
        $this->directionY = 0.;
        $this->lastType = '';
    }

    /**
     * The positions of an action in lower case start from the last position
     *
     * @param string $type action, in upper case
     * @param array $values values of the action
     */
    private function getAbsoluteValues(string $type, array $values): array
    {
        switch ($type) {
            case 'H':
                return [$this->x + $values[0]];

            case 'V':
                return [$this->y + $values[0]];

            case 'A':
                $values[5] += $this->x;
                $values[6] += $this->y;
                return $values;
        }

        foreach ($values as $index => $value) {
            $values[$index] = $value + (($index % 2 === 0) ? $this->x : $this->y);
        }

        return $values;
    }

    /**
     * @param string $type action, in upper case
     * @param array $values values of the action, with absolute positions
     * @param string $name action written in the HTML
     *
     * @throws HtmlParsingException
     */
    private function drawAction(string $type, array $values, string $name): void
    {
        switch ($type) {
            case 'M':
                [$this->startX, $this->startY] = $values;
                [$this->x, $this->y] = $values;
                $this->drawer->moveTo($this->x, $this->y);
                break;

            case 'Z':
                $this->drawLine($this->startX, $this->startY);
                break;

            case 'L':
                $this->drawLine(...$values);
                break;

            case 'H':
                $this->drawLine($values[0], $this->y);
                break;

            case 'V':
                $this->drawLine($this->x, $values[0]);
                break;

            case 'C':
                $this->drawCurve(...$values);
                break;

            case 'S':
                $this->drawCurve(...$this->getNextDirection(['C', 'S']), ...$values);
                break;

            case 'Q':
                $this->drawQuadraticCurve(...$values);
                break;

            case 'T':
                $this->drawQuadraticCurve(...$this->getNextDirection(['Q', 'T']), ...$values);
                break;

            case 'A':
                [$radiusX, $radiusY, $angle, $isLarge, $isClockwise, $endX, $endY] = $values;
                $this->drawArc($radiusX, $radiusY, $angle, (bool) $isLarge, (bool) $isClockwise, $endX, $endY);
                break;

            default:
                $e = new HtmlParsingException('SVG Path Error : ['.$name.'] is unknown');
                $e->setInvalidTag('POLYGON');
                throw $e;
        }
    }

    /**
     * First direction point of a curve that continues the previous one: the opposite of the last one
     *
     * @param string[] $types types of the curves that can be continued
     *
     * @return array{0: float, 1: float}
     */
    private function getNextDirection(array $types): array
    {
        if (!in_array($this->lastType, $types, true)) {
            return [$this->x, $this->y];
        }

        return [2. * $this->x - $this->directionX, 2. * $this->y - $this->directionY];
    }

    private function drawLine(float $endX, float $endY): void
    {
        $this->drawer->lineTo($endX, $endY);

        $this->x = $endX;
        $this->y = $endY;
    }

    /**
     * @param float $x1 horizontal position of the first direction point, in mm
     * @param float $y1 vertical position of the first direction point, in mm
     * @param float $x2 horizontal position of the second direction point, in mm
     * @param float $y2 vertical position of the second direction point, in mm
     * @param float $endX horizontal position of the end, in mm
     * @param float $endY vertical position of the end, in mm
     */
    private function drawCurve(float $x1, float $y1, float $x2, float $y2, float $endX, float $endY): void
    {
        $this->drawer->curveTo($x1, $y1, $x2, $y2, $endX, $endY);

        $this->directionX = $x2;
        $this->directionY = $y2;
        $this->x = $endX;
        $this->y = $endY;
    }

    /**
     * Bezier curve with only one direction point: a PDF needs two of them
     *
     * @param float $directionX horizontal position of the direction point, in mm
     * @param float $directionY vertical position of the direction point, in mm
     * @param float $endX horizontal position of the end, in mm
     * @param float $endY vertical position of the end, in mm
     */
    private function drawQuadraticCurve(float $directionX, float $directionY, float $endX, float $endY): void
    {
        $this->drawer->curveTo(
            $this->x + ($directionX - $this->x) * 2. / 3.,
            $this->y + ($directionY - $this->y) * 2. / 3.,
            $endX + ($directionX - $endX) * 2. / 3.,
            $endY + ($directionY - $endY) * 2. / 3.,
            $endX,
            $endY
        );

        $this->directionX = $directionX;
        $this->directionY = $directionY;
        $this->x = $endX;
        $this->y = $endY;
    }

    /**
     * The calculation is the one of the SVG specification, appendix "Elliptical arc"
     *
     * @param float $radiusX horizontal radius, in mm
     * @param float $radiusY vertical radius, in mm
     * @param float $angle rotation of the ellipse, in degrees
     * @param bool $isLarge true for the longest of the two arcs of the ellipse
     * @param bool $isClockwise direction of the arc
     * @param float $endX horizontal position of the end, in mm
     * @param float $endY vertical position of the end, in mm
     */
    private function drawArc(
        float $radiusX,
        float $radiusY,
        float $angle,
        bool $isLarge,
        bool $isClockwise,
        float $endX,
        float $endY
    ): void {
        $radiusX = abs($radiusX);
        $radiusY = abs($radiusY);
        if (($radiusX === 0.) || ($radiusY === 0.) || (($this->x === $endX) && ($this->y === $endY))) {
            $this->drawLine($endX, $endY);
            return;
        }

        $rotation = deg2rad($angle);
        $cos = cos($rotation);
        $sin = sin($rotation);

        // start of the arc, from the middle of the two points and without the rotation, for a circle with a radius of 1
        $middleX = ($this->x - $endX) / 2.;
        $middleY = ($this->y - $endY) / 2.;
        $unitX = ($cos * $middleX + $sin * $middleY) / $radiusX;
        $unitY = ($cos * $middleY - $sin * $middleX) / $radiusY;

        // the ellipse is enlarged if it is too small to join the two points
        $distance = $unitX * $unitX + $unitY * $unitY;
        if ($distance > 1.) {
            $scale = sqrt($distance);
            $radiusX *= $scale;
            $radiusY *= $scale;
            $unitX /= $scale;
            $unitY /= $scale;
            $distance = 1.;
        }

        // center of this circle
        $ratio = sqrt((1. - $distance) / $distance);
        if ($isLarge === $isClockwise) {
            $ratio = -$ratio;
        }
        $centerX = $ratio * $unitY;
        $centerY = -$ratio * $unitX;

        $startAngle = atan2($unitY - $centerY, $unitX - $centerX);
        $endAngle = atan2(-$unitY - $centerY, -$unitX - $centerX);
        if ($isClockwise && ($endAngle < $startAngle)) {
            $endAngle += 2. * M_PI;
        }
        if (!$isClockwise && ($endAngle > $startAngle)) {
            $endAngle -= 2. * M_PI;
        }

        $this->drawer->arcTo(
            $cos * $centerX * $radiusX - $sin * $centerY * $radiusY + ($this->x + $endX) / 2.,
            $sin * $centerX * $radiusX + $cos * $centerY * $radiusY + ($this->y + $endY) / 2.,
            $radiusX,
            $radiusY,
            $startAngle,
            $endAngle,
            $rotation
        );

        $this->x = $endX;
        $this->y = $endY;
    }
}

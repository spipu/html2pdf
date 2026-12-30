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
 * One side of a border, seen clockwise: its corner is at its start, and its previous side ends there.
 * The same calculation is used for the four sides, with distances along the side and towards the inside. In mm
 */
class BorderSide
{
    public readonly bool $isVertical;
    public readonly float $width;
    public readonly string $type;
    public readonly array $color;

    /**
     * Start of the side, its direction, and the direction of the inside of the rectangle
     *
     * @var array{x: float, y: float, alongX: int, alongY: int, insideX: int, insideY: int}
     */
    private array $axis;

    private float $length;
    private float $previousWidth;
    private float $nextWidth;

    /**
     * Radius along the side and towards the inside, null for a square corner
     */
    private ?array $startRadius;
    private ?array $endRadius;
    private ?array $startInnerRadius;
    private ?array $endInnerRadius;

    /**
     * @param array{x: float, y: float, alongX: int, alongY: int, insideX: int, insideY: int} $axis start of the side, its direction, and the direction of the inside
     * @param float $length length of the side, in mm
     * @param array $border border of the side
     * @param array $previous border of the side before it
     * @param array $next border of the side after it
     * @param array{start: float[]|null, end: float[]|null, startInner: float[]|null, endInner: float[]|null} $radius external and internal radius of the corners at the start and at the end of the side, null for a square corner
     */
    public function __construct(array $axis, float $length, array $border, array $previous, array $next, array $radius)
    {
        $this->axis = $axis;
        $this->length = $length;
        $this->isVertical = ($axis['alongX'] === 0);

        $this->width = (float) $border['width'];
        $this->type = (string) $border['type'];
        $this->color = $border['color'] ?? [null];
        $this->previousWidth = (float) $previous['width'];
        $this->nextWidth = (float) $next['width'];

        $this->startRadius = $this->orientRadius($radius['start']);
        $this->endRadius = $this->orientRadius($radius['end']);
        $this->startInnerRadius = $this->orientRadius($radius['startInner']);
        $this->endInnerRadius = $this->orientRadius($radius['endInner']);
    }

    public function isVisible(): bool
    {
        return (($this->width > 0.) && ($this->color[0] !== null));
    }

    public function hasRoundedStart(): bool
    {
        return ($this->startRadius !== null);
    }

    /**
     * Ends of the external curve of the corner, then ends of its internal curve
     * (or only one point if the radius is smaller than the borders), then center
     *
     * @return array<int, float[]>
     */
    public function getCornerPoints(): array
    {
        [$along, $inside] = $this->startRadius;

        $points = [$this->getPoint(0., $inside), $this->getPoint($along, 0.)];
        if ($this->startInnerRadius !== null) {
            $points[] = $this->getPoint($this->previousWidth, $inside);
            $points[] = $this->getPoint($along, $this->width);
        } else {
            $points[] = $this->getPoint($this->previousWidth, $this->width);
        }
        $points[] = $this->getPoint($along, $inside);

        return $points;
    }

    /**
     * External corner at the start of the side, null if it is rounded
     *
     * @return float[]|null
     */
    public function getStartCorner(): ?array
    {
        return (($this->startRadius === null) ? $this->getPoint(0., 0.) : null);
    }

    /**
     * External corner at the end of the side, null if it is rounded
     *
     * @return float[]|null
     */
    public function getEndCorner(): ?array
    {
        return (($this->endRadius === null) ? $this->getPoint($this->length, 0.) : null);
    }

    /**
     * Part of the side between its corners: external start, external end, internal end, internal start
     *
     * @return array{0: float[], 1: float[], 2: float[], 3: float[]}
     */
    public function getLinePoints(): array
    {
        return [
            $this->getPoint($this->startRadius[0] ?? $this->previousWidth, 0.),
            $this->getPoint($this->length - ($this->endRadius[0] ?? $this->nextWidth), 0.),
            $this->getPoint($this->length - $this->nextWidth - ($this->endInnerRadius[0] ?? 0.), $this->width),
            $this->getPoint($this->previousWidth + ($this->startInnerRadius[0] ?? 0.), $this->width),
        ];
    }

    /**
     * @param float[]|null $radius horizontal and vertical radius
     *
     * @return float[]|null radius along the side, then towards the inside
     */
    private function orientRadius(?array $radius): ?array
    {
        if (($radius === null) || !$this->isVertical) {
            return $radius;
        }

        return array_reverse($radius);
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function getPoint(float $along, float $inside): array
    {
        return [
            $this->axis['x'] + $this->axis['alongX'] * $along + $this->axis['insideX'] * $inside,
            $this->axis['y'] + $this->axis['alongY'] * $along + $this->axis['insideY'] * $inside,
        ];
    }
}

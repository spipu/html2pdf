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

use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the simple SVG shapes, with their style and the current transformations. The distances are in mm.
 * The other shapes are drawn by SvgPathDrawer
 */
class SvgDrawer
{
    private const int ARC_SEGMENTS = 8; // number of bezier curves used to draw an arc

    private const array IDENTITY = [
        1.,
        0.,
        0.,
        1.,
        0.,
        0.,
    ];

    private TcpdfProxy $pdf;

    /**
     * Matrices of the opened tags, each one with the transformations of its parents
     *
     * @var array<int, float[]>
     */
    private array $matrices = [];

    public function __construct(TcpdfProxy $pdf)
    {
        $this->pdf = $pdf;
    }

    /**
     * @param float[]|null $matrix transformation of a tag, added to the ones of its parents. Null if it has none
     */
    public function addTransform(?array $matrix): void
    {
        $this->matrices[] = SvgTransform::multiply($this->getMatrix(), $matrix ?? self::IDENTITY);
    }

    public function removeTransform(): void
    {
        array_pop($this->matrices);
    }

    /**
     * Use a style for the next shapes
     *
     * @param array $styles SVG style, see Css::getSvgStyle
     *
     * @return string F to fill, D to draw the outline, N to draw nothing, empty if there is no style
     */
    public function setStyle(array $styles): string
    {
        $style = '';

        if (isset($styles['fill'][0])) {
            $this->pdf->SetFillColorArray($styles['fill']);
            $style .= 'F';
        }

        if (isset($styles['stroke'][0]) && $styles['stroke-width']) {
            $this->pdf->SetDrawColorArray($styles['stroke']);
            $this->pdf->SetLineWidth($styles['stroke-width']);
            $style .= 'D';
        }

        // the opacity of the previous shape must not be kept
        $opacity = $styles['fill-opacity'] ?? 1.;
        if ((float) $this->pdf->getAlpha()['ca'] !== $opacity) {
            $this->pdf->setAlpha(1., 'Normal', $opacity);
        }

        if (($style === '') && (($styles['fill'] !== null) || ($styles['stroke'] !== null))) {
            return 'N';
        }

        return $style;
    }

    /**
     * @param float $x position of the left side, in mm
     * @param float $y position of the top side, in mm
     * @param float $width width, in mm
     * @param float $height height, in mm
     * @param string $style see setStyle
     */
    public function drawRect(float $x, float $y, float $width, float $height, string $style): void
    {
        $this->moveTo($x, $y);
        $this->lineTo($x + $width, $y);
        $this->lineTo($x + $width, $y + $height);
        $this->lineTo($x, $y + $height);
        $this->lineTo($x, $y);
        $this->endPath($style);
    }

    /**
     * @param float $startX horizontal position of the start, in mm
     * @param float $startY vertical position of the start, in mm
     * @param float $endX horizontal position of the end, in mm
     * @param float $endY vertical position of the end, in mm
     * @param string $style see setStyle
     */
    public function drawLine(float $startX, float $startY, float $endX, float $endY, string $style): void
    {
        $this->moveTo($startX, $startY);
        $this->lineTo($endX, $endY);
        $this->endPath($style);
    }

    /**
     * @param float $centerX horizontal position of the center, in mm
     * @param float $centerY vertical position of the center, in mm
     * @param float $radiusX horizontal radius, in mm
     * @param float $radiusY vertical radius, in mm
     * @param string $style see setStyle
     */
    public function drawEllipse(float $centerX, float $centerY, float $radiusX, float $radiusY, string $style): void
    {
        $this->moveTo($centerX + $radiusX, $centerY);
        $this->arcTo($centerX, $centerY, $radiusX, $radiusY, 0., 2. * M_PI);
        $this->endPath($style);
    }

    /**
     * Start a path at a position
     */
    public function moveTo(float $x, float $y): void
    {
        $this->pdf->addCommand($this->formatPoint($x, $y).' m');
    }

    /**
     * Line from the last position
     */
    public function lineTo(float $x, float $y): void
    {
        $this->pdf->addCommand($this->formatPoint($x, $y).' l');
    }

    /**
     * Bezier curve from the last position
     *
     * @param float $x1 horizontal position of the first direction point, in mm
     * @param float $y1 vertical position of the first direction point, in mm
     * @param float $x2 horizontal position of the second direction point, in mm
     * @param float $y2 vertical position of the second direction point, in mm
     * @param float $endX horizontal position of the end, in mm
     * @param float $endY vertical position of the end, in mm
     */
    public function curveTo(float $x1, float $y1, float $x2, float $y2, float $endX, float $endY): void
    {
        $this->pdf->addCommand(
            $this->formatPoint($x1, $y1).' '.$this->formatPoint($x2, $y2).' '.$this->formatPoint($endX, $endY).' c'
        );
    }

    /**
     * Arc of an ellipse, from the last position, that must be the start of the arc
     *
     * @param float $centerX horizontal position of the center, in mm
     * @param float $centerY vertical position of the center, in mm
     * @param float $radiusX horizontal radius, in mm
     * @param float $radiusY vertical radius, in mm
     * @param float $startAngle angle of the start, in radians
     * @param float $endAngle angle of the end, in radians
     * @param float $rotation rotation of the ellipse around its center, in radians
     */
    public function arcTo(
        float $centerX,
        float $centerY,
        float $radiusX,
        float $radiusY,
        float $startAngle,
        float $endAngle,
        float $rotation = 0.
    ): void {
        $step = ($endAngle - $startAngle) / self::ARC_SEGMENTS;
        $length = $step / 3.;

        $cos = cos($rotation);
        $sin = sin($rotation);

        // position on the arc, and direction of the arc at this position
        $getPoint = static fn (float $angle): array => [
            $centerX + $radiusX * cos($angle) * $cos - $radiusY * sin($angle) * $sin,
            $centerY + $radiusX * cos($angle) * $sin + $radiusY * sin($angle) * $cos,
            -$radiusX * sin($angle) * $cos - $radiusY * cos($angle) * $sin,
            -$radiusX * sin($angle) * $sin + $radiusY * cos($angle) * $cos,
        ];

        [$startX, $startY, $startDirectionX, $startDirectionY] = $getPoint($startAngle);
        for ($index = 1; $index <= self::ARC_SEGMENTS; $index++) {
            [$endX, $endY, $endDirectionX, $endDirectionY] = $getPoint($index * $step + $startAngle);

            $this->curveTo(
                $startX + $startDirectionX * $length,
                $startY + $startDirectionY * $length,
                $endX - $endDirectionX * $length,
                $endY - $endDirectionY * $length,
                $endX,
                $endY
            );

            [$startX, $startY, $startDirectionX, $startDirectionY] = [$endX, $endY, $endDirectionX, $endDirectionY];
        }
    }

    /**
     * Draw the current path
     *
     * @param string $style see setStyle
     */
    public function endPath(string $style): void
    {
        $commands = ['F' => 'f', 'FD' => 'B', 'N' => 'n'];

        $this->pdf->addCommand($commands[$style] ?? 'S');
    }

    /**
     * @return float[] transformations of the current tag and of its parents
     */
    private function getMatrix(): array
    {
        return $this->matrices[count($this->matrices) - 1] ?? self::IDENTITY;
    }

    /**
     * Apply the transformations to a position, then convert it into the unit of the PDF, that starts at the bottom of the page
     */
    private function formatPoint(float $x, float $y): string
    {
        $matrix = $this->getMatrix();
        $pageX = $x * $matrix[0] + $y * $matrix[2] + $matrix[4];
        $pageY = $x * $matrix[1] + $y * $matrix[3] + $matrix[5];

        return sprintf('%.2F %.2F', $pageX * $this->pdf->getK(), ($this->pdf->getH() - $pageY) * $this->pdf->getK());
    }
}

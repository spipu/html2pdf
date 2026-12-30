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
use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Model\BorderSide;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the background and the borders of the blocks
 */
class RectangleRenderer
{
    protected const float LOOSE = 0.01; // in mm

    // for each side of a rectangle, clockwise: the sides next to it, and the corners at its start and at its end
    protected const array SIDE_NEIGHBOURS = [
        'l' => ['previous' => 'b', 'next' => 't', 'start' => 'bl', 'end' => 'tl'],
        't' => ['previous' => 'l', 'next' => 'r', 'start' => 'tl', 'end' => 'tr'],
        'r' => ['previous' => 't', 'next' => 'b', 'start' => 'tr', 'end' => 'br'],
        'b' => ['previous' => 'r', 'next' => 'l', 'start' => 'br', 'end' => 'bl'],
    ];

    protected BackgroundRenderer $backgroundRenderer;
    protected BorderCalculator $borderCalculator;
    protected BorderRenderer $borderRenderer;
    protected Layout $layout;
    protected TcpdfProxy $pdf;

    public function __construct(
        TcpdfProxy $pdf,
        Layout $layout,
        BorderCalculator $borderCalculator,
        BackgroundRenderer $backgroundRenderer,
        BorderRenderer $borderRenderer
    ) {
        $this->pdf = $pdf;
        $this->layout = $layout;
        $this->borderCalculator = $borderCalculator;
        $this->backgroundRenderer = $backgroundRenderer;
        $this->borderRenderer = $borderRenderer;
    }

    /**
     * Hide what is drawn outside the inner area of a rectangle, with its rounded corners.
     * To end with TcpdfProxy::clippingPathStop()
     *
     * @param array $border borders read by the CSS parser
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param float $width width, in mm
     * @param float $height height, in mm
     * @param array<string, float> $margins distances between the sides of the rectangle and of its inner area: l, t, r and b
     */
    public function startInnerClipping(array $border, float $x, float $y, float $width, float $height, array $margins): void
    {
        $radius = $this->borderCalculator->getRadius($border, $width, $height);
        $radius = $this->borderCalculator->reduceRadius($radius, $margins);

        $this->pdf->clippingPathStart(
            $x + $margins['l'],
            $y + $margins['t'],
            $width - $margins['l'] - $margins['r'],
            $height - $margins['t'] - $margins['b'],
            $radius['tl'],
            $radius['tr'],
            $radius['bl'],
            $radius['br']
        );
    }

    /**
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param float $w width with the margins, in mm
     * @param float $h height with the margins, in mm
     * @param array $border borders read by the CSS parser
     * @param float $margin external margin of the rectangle, in mm
     * @param array $background background read by the CSS parser
     *
     * @throws ImageException
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    public function draw(
        float $x,
        float $y,
        float $w,
        float $h,
        array $border,
        float $margin,
        array $background
    ): void {
        if ($this->layout->isMeasuring()) {
            return;
        }

        $x += $margin;
        $y += $margin;
        $w -= $margin * 2;
        $h -= $margin * 2;

        $widths = $this->borderCalculator->getWidths($border);
        $radius = $this->borderCalculator->getRadius($border, $w, $h);
        $innerRadius = $this->borderCalculator->reduceRadius($radius, $widths);

        if ($background['color']) {
            $this->backgroundRenderer->drawColor($background['color'], $x, $y, $w, $h, $radius);
        }

        if ($background['image']) {
            $this->backgroundRenderer->drawImage(
                $background,
                $x + $widths['l'],
                $y + $widths['t'],
                $w - $widths['l'] - $widths['r'],
                $h - $widths['b'] - $widths['t'],
                $innerRadius
            );
        }

        $this->drawBorders($x, $y, $w, $h, $border, $radius, $innerRadius);

        if ($background['color']) {
            $this->pdf->SetFillColorArray($background['color']);
        }
    }

    /**
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param float $w width, in mm
     * @param float $h height, in mm
     * @param array $border borders read by the CSS parser
     * @param array $radius external radius of the corners: tl, tr, br and bl, null for a square corner
     * @param array $innerRadius internal radius of the corners: tl, tr, br and bl, null for a square corner
     */
    protected function drawBorders(float $x, float $y, float $w, float $h, array $border, array $radius, array $innerRadius): void
    {
        // the borders are a little larger, to leave no space with the background
        $x -= self::LOOSE;
        $y -= self::LOOSE;
        $w += 2. * self::LOOSE;
        $h += 2. * self::LOOSE;
        foreach (array_keys(self::SIDE_NEIGHBOURS) as $name) {
            if ($border[$name]['width']) {
                $border[$name]['width'] += 2. * self::LOOSE;
            }
        }

        // clockwise: each side starts at its corner
        $axes = [
            'l' => ['x' => $x, 'y' => $y + $h, 'alongX' => 0, 'alongY' => -1, 'insideX' => 1, 'insideY' => 0],
            't' => ['x' => $x, 'y' => $y, 'alongX' => 1, 'alongY' => 0, 'insideX' => 0, 'insideY' => 1],
            'r' => ['x' => $x + $w, 'y' => $y, 'alongX' => 0, 'alongY' => 1, 'insideX' => -1, 'insideY' => 0],
            'b' => ['x' => $x + $w, 'y' => $y + $h, 'alongX' => -1, 'alongY' => 0, 'insideX' => 0, 'insideY' => -1],
        ];

        $sides = [];
        foreach (self::SIDE_NEIGHBOURS as $name => $neighbours) {
            $sides[$name] = new BorderSide(
                $axes[$name],
                (in_array($name, ['l', 'r'], true) ? $h : $w),
                $border[$name],
                $border[$neighbours['previous']],
                $border[$neighbours['next']],
                [
                    'start'      => $radius[$neighbours['start']],
                    'end'        => $radius[$neighbours['end']],
                    'startInner' => $innerRadius[$neighbours['start']],
                    'endInner'   => $innerRadius[$neighbours['end']],
                ]
            );
        }

        foreach ($sides as $name => $side) {
            $previous = $sides[self::SIDE_NEIGHBOURS[$name]['previous']];
            if ($side->hasRoundedStart() && ($side->isVisible() || $previous->isVisible())) {
                // the corner has the color of the side, and its type if it has a border
                $this->borderRenderer->drawCorner($side, (($side->width > 0.) ? $side->type : $previous->type));
            }
        }

        foreach ($sides as $side) {
            if ($side->isVisible()) {
                $this->borderRenderer->drawSide($side);
            }
        }
    }
}

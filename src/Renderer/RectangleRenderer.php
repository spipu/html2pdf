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
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the background and the borders of the blocks
 */
class RectangleRenderer
{
    protected const MAX_BACKGROUND_IMAGES = 10000;

    protected ImageLoader $imageLoader;
    protected Layout $layout;
    protected TcpdfProxy $pdf;

    public function __construct(TcpdfProxy $pdf, Layout $layout, ImageLoader $imageLoader)
    {
        $this->pdf = $pdf;
        $this->layout = $layout;
        $this->imageLoader = $imageLoader;
    }

    public function setImageLoader(ImageLoader $imageLoader): void
    {
        $this->imageLoader = $imageLoader;
    }

    /**
     * Get the radius in mm of each corner of a rectangle, null for a square corner.
     * Like in CSS, the radius are reduced together when they are too big for the rectangle
     *
     * @return array<string, float[]|null>
     */
    protected function getRadius(array $border, float $width, float $height): array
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
            $this->getRadiusRatio($width, $radius['tl'][0] + $radius['tr'][0]),
            $this->getRadiusRatio($width, $radius['bl'][0] + $radius['br'][0]),
            $this->getRadiusRatio($height, $radius['tl'][1] + $radius['bl'][1]),
            $this->getRadiusRatio($height, $radius['tr'][1] + $radius['br'][1])
        );

        foreach ($radius as $corner => [$horizontal, $vertical]) {
            $radius[$corner] = null;
            if (($horizontal > 0) && ($ratio > 0)) {
                $radius[$corner] = [$horizontal * $ratio, $vertical * $ratio];
            }
        }

        return $radius;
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
     * Hide what is drawn outside the inner area of a rectangle, with its rounded corners.
     * To end with TcpdfProxy::clippingPathStop()
     *
     * @param array $border
     * @param float $x
     * @param float $y
     * @param float $width
     * @param float $height
     * @param array<string, float> $margins distances between the sides of the rectangle and of its inner area: l, t, r and b
     */
    public function startInnerClipping(array $border, float $x, float $y, float $width, float $height, array $margins): void
    {
        $radius = $this->reduceRadius($this->getRadius($border, $width, $height), $margins);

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
     * Get the radius of the corners of an area that is inside a rectangle
     *
     * @param array<string, float[]|null> $radius
     * @param array<string, float> $margins distances between the sides of the rectangle and of the area: l, t, r and b
     *
     * @return array<string, float[]|null>
     */
    protected function reduceRadius(array $radius, array $margins): array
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
     * $radius distance in mm, or percentage of the side
     */
    protected function convertRadius(float|string $radius, float $side): float
    {
        if (is_string($radius)) {
            return (float) $radius * $side / 100.;
        }

        return $radius;
    }

    protected function getRadiusRatio(float $side, float $sumRadius): float
    {
        if ($sumRadius <= $side) {
            return 1.;
        }

        return max(0., $side / $sumRadius);
    }

    /**
     * $margin external margin of the rectangle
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

        // add the margin
        $x+= $margin;
        $y+= $margin;
        $w-= $margin*2;
        $h-= $margin*2;

        // the external and internal radius of the corners
        $outRadius = $this->getRadius($border, $w, $h);
        $inRadius = $this->reduceRadius(
            $outRadius,
            [
                'l' => (float) $border['l']['width'],
                't' => (float) $border['t']['width'],
                'r' => (float) $border['r']['width'],
                'b' => (float) $border['b']['width'],
            ]
        );
        ['tl' => $outTL, 'tr' => $outTR, 'br' => $outBR, 'bl' => $outBL] = $outRadius;
        ['tl' => $inTL, 'tr' => $inTR, 'br' => $inBR, 'bl' => $inBL] = $inRadius;

        // prepare the background color
        $pdfStyle = '';
        if ($background['color']) {
            $this->pdf->SetFillColorArray($background['color']);
            $pdfStyle.= 'F';
        }

        // if we have a background to fill => fill it with a path (because of the radius)
        if ($pdfStyle) {
            $this->pdf->clippingPathStart($x, $y, $w, $h, $outTL, $outTR, $outBL, $outBR);
            $this->pdf->Rect($x, $y, $w, $h, $pdfStyle);
            $this->pdf->clippingPathStop();
        }

        // prepare the background image
        if ($background['image']) {
            $iName      = $background['image'];
            $iPosition  = $background['position'] ?? [0., 0.];
            $iRepeat    = $background['repeat'] ?? [true, true];

            // size of the background without the borders
            $bX = $x;
            $bY = $y;
            $bW = $w;
            $bH = $h;

            if ($border['b']['width']) {
                $bH-= $border['b']['width'];
            }
            if ($border['l']['width']) {
                $bW-= $border['l']['width'];
                $bX+= $border['l']['width'];
            }
            if ($border['t']['width']) {
                $bH-= $border['t']['width'];
                $bY+= $border['t']['width'];
            }
            if ($border['r']['width']) {
                $bW-= $border['r']['width'];
            }

            // WARNING : if URL, "allow_url_fopen" must be turned to "on" in php.ini
            $imageInfos = $this->imageLoader->getBackgroundImageSize($iName);
            $iFile = null;
            if ($imageInfos !== null) {
                $iFile = $this->imageLoader->getImageFile($iName);
            }

            if (($iFile !== null) && ($imageInfos[0] > 0) && ($imageInfos[1] > 0)) {
                // convert the size of the image from pixel to the unit of the PDF
                $imageWidth    = 72./96.*$imageInfos[0]/$this->pdf->getK();
                $imageHeight    = 72./96.*$imageInfos[1]/$this->pdf->getK();
                [$imageWidth, $imageHeight] = $this->getBackgroundSize($background['size'] ?? null, $imageWidth, $imageHeight, $bW, $bH);

                // prepare the position of the backgroung
                if ($iRepeat[0]) {
                    $iPosition[0] = $bX;
                } elseif (preg_match('/^([-]?[0-9\.]+)%/isU', (string) $iPosition[0], $match)) {
                    $iPosition[0] = $bX + $match[1]*($bW-$imageWidth)/100;
                } else {
                    $iPosition[0] = $bX+$iPosition[0];
                }

                if ($iRepeat[1]) {
                    $iPosition[1] = $bY;
                } elseif (preg_match('/^([-]?[0-9\.]+)%/isU', (string) $iPosition[1], $match)) {
                    $iPosition[1] = $bY + $match[1]*($bH-$imageHeight)/100;
                } else {
                    $iPosition[1] = $bY+$iPosition[1];
                }

                $imageXmin = $bX;
                $imageXmax = $bX+$bW;
                $imageYmin = $bY;
                $imageYmax = $bY+$bH;

                if (!$iRepeat[0] && !$iRepeat[1]) {
                    $imageXmin =     $iPosition[0];
                    $imageXmax =     $iPosition[0]+$imageWidth;
                    $imageYmin =     $iPosition[1];
                    $imageYmax =     $iPosition[1]+$imageHeight;
                } elseif ($iRepeat[0] && !$iRepeat[1]) {
                    $imageYmin =     $iPosition[1];
                    $imageYmax =     $iPosition[1]+$imageHeight;
                } elseif (!$iRepeat[0] && $iRepeat[1]) {
                    $imageXmin =     $iPosition[0];
                    $imageXmax =     $iPosition[0]+$imageWidth;
                }

                // a rounding must not add an image after the end of the block
                $imageXmax -= 0.001;
                $imageYmax -= 0.001;

                // too many repeated images would make the PDF huge and slow to generate
                $nbImages = ceil(max(0., $imageXmax - $imageXmin) / $imageWidth)
                    * ceil(max(0., $imageYmax - $imageYmin) / $imageHeight);
                if ($nbImages <= self::MAX_BACKGROUND_IMAGES) {
                    // build the path to display the image (because of radius)
                    $this->pdf->clippingPathStart($bX, $bY, $bW, $bH, $inTL, $inTR, $inBL, $inBR);

                    // repeat the image
                    for ($iY=$imageYmin; $iY<$imageYmax; $iY+=$imageHeight) {
                        for ($iX=$imageXmin; $iX<$imageXmax; $iX+=$imageWidth) {
                            $this->pdf->Image($iFile, $iX, $iY, $imageWidth, $imageHeight, '', '');
                        }
                    }

                    // end of the path
                    $this->pdf->clippingPathStop();
                }
            }
        }

        // adding some loose (0.01mm)
        $loose = 0.01;
        $x-= $loose;
        $y-= $loose;
        $w+= 2.*$loose;
        $h+= 2.*$loose;
        if ($border['l']['width']) {
            $border['l']['width']+= 2.*$loose;
        }
        if ($border['t']['width']) {
            $border['t']['width']+= 2.*$loose;
        }
        if ($border['r']['width']) {
            $border['r']['width']+= 2.*$loose;
        }
        if ($border['b']['width']) {
            $border['b']['width']+= 2.*$loose;
        }

        // prepare the test on borders
        $testBl = ($border['l']['width'] && $border['l']['color'][0] !== null);
        $testBt = ($border['t']['width'] && $border['t']['color'][0] !== null);
        $testBr = ($border['r']['width'] && $border['r']['color'][0] !== null);
        $testBb = ($border['b']['width'] && $border['b']['color'][0] !== null);

        // draw the radius bottom-left
        if (is_array($outBL) && ($testBb || $testBl)) {
            if ($inBL) {
                $curve = [];
                $curve[] = $x+$outBL[0];
                $curve[] = $y+$h;
                $curve[] = $x;
                $curve[] = $y+$h-$outBL[1];
                $curve[] = $x+$outBL[0];
                $curve[] = $y+$h-$border['b']['width'];
                $curve[] = $x+$border['l']['width'];
                $curve[] = $y+$h-$outBL[1];
                $curve[] = $x+$outBL[0];
                $curve[] = $y+$h-$outBL[1];
            } else {
                $curve = [];
                $curve[] = $x+$outBL[0];
                $curve[] = $y+$h;
                $curve[] = $x;
                $curve[] = $y+$h-$outBL[1];
                $curve[] = $x+$border['l']['width'];
                $curve[] = $y+$h-$border['b']['width'];
                $curve[] = $x+$outBL[0];
                $curve[] = $y+$h-$outBL[1];
            }
            $this->drawCurve($curve, $border['l']['color'], $this->getCornerType($border['l'], $border['b']));
        }

        // draw the radius left-top
        if (is_array($outTL) && ($testBt || $testBl)) {
            if ($inTL) {
                $curve = [];
                $curve[] = $x;
                $curve[] = $y+$outTL[1];
                $curve[] = $x+$outTL[0];
                $curve[] = $y;
                $curve[] = $x+$border['l']['width'];
                $curve[] = $y+$outTL[1];
                $curve[] = $x+$outTL[0];
                $curve[] = $y+$border['t']['width'];
                $curve[] = $x+$outTL[0];
                $curve[] = $y+$outTL[1];
            } else {
                $curve = [];
                $curve[] = $x;
                $curve[] = $y+$outTL[1];
                $curve[] = $x+$outTL[0];
                $curve[] = $y;
                $curve[] = $x+$border['l']['width'];
                $curve[] = $y+$border['t']['width'];
                $curve[] = $x+$outTL[0];
                $curve[] = $y+$outTL[1];
            }
            $this->drawCurve($curve, $border['t']['color'], $this->getCornerType($border['t'], $border['l']));
        }

        // draw the radius top-right
        if (is_array($outTR) && ($testBt || $testBr)) {
            if ($inTR) {
                $curve = [];
                $curve[] = $x+$w-$outTR[0];
                $curve[] = $y;
                $curve[] = $x+$w;
                $curve[] = $y+$outTR[1];
                $curve[] = $x+$w-$outTR[0];
                $curve[] = $y+$border['t']['width'];
                $curve[] = $x+$w-$border['r']['width'];
                $curve[] = $y+$outTR[1];
                $curve[] = $x+$w-$outTR[0];
                $curve[] = $y+$outTR[1];
            } else {
                $curve = [];
                $curve[] = $x+$w-$outTR[0];
                $curve[] = $y;
                $curve[] = $x+$w;
                $curve[] = $y+$outTR[1];
                $curve[] = $x+$w-$border['r']['width'];
                $curve[] = $y+$border['t']['width'];
                $curve[] = $x+$w-$outTR[0];
                $curve[] = $y+$outTR[1];
            }
            $this->drawCurve($curve, $border['r']['color'], $this->getCornerType($border['r'], $border['t']));
        }

        // draw the radius right-bottom
        if (is_array($outBR) && ($testBb || $testBr)) {
            if ($inBR) {
                $curve = [];
                $curve[] = $x+$w;
                $curve[] = $y+$h-$outBR[1];
                $curve[] = $x+$w-$outBR[0];
                $curve[] = $y+$h;
                $curve[] = $x+$w-$border['r']['width'];
                $curve[] = $y+$h-$outBR[1];
                $curve[] = $x+$w-$outBR[0];
                $curve[] = $y+$h-$border['b']['width'];
                $curve[] = $x+$w-$outBR[0];
                $curve[] = $y+$h-$outBR[1];
            } else {
                $curve = [];
                $curve[] = $x+$w;
                $curve[] = $y+$h-$outBR[1];
                $curve[] = $x+$w-$outBR[0];
                $curve[] = $y+$h;
                $curve[] = $x+$w-$border['r']['width'];
                $curve[] = $y+$h-$border['b']['width'];
                $curve[] = $x+$w-$outBR[0];
                $curve[] = $y+$h-$outBR[1];
            }
            $this->drawCurve($curve, $border['b']['color'], $this->getCornerType($border['b'], $border['r']));
        }

        // draw the left border
        if ($testBl) {
            $pt = [];
            $pt[] = $x;
            $pt[] = $y+$h;
            $pt[] = $x;
            $pt[] = $y+$h-$border['b']['width'];
            $pt[] = $x;
            $pt[] = $y+$border['t']['width'];
            $pt[] = $x;
            $pt[] = $y;
            $pt[] = $x+$border['l']['width'];
            $pt[] = $y+$border['t']['width'];
            $pt[] = $x+$border['l']['width'];
            $pt[] = $y+$h-$border['b']['width'];

            $radius = 3;
            if (is_array($outBL)) {
                $radius-=1;
                $pt[3] -= $outBL[1] - $border['b']['width'];
                if ($inBL) {
                    $pt[11]-= $inBL[1];
                }
                unset($pt[0]);
                unset($pt[1]);
            }
            if (is_array($outTL)) {
                $radius-=2;
                $pt[5] += $outTL[1]-$border['t']['width'];
                if ($inTL) {
                    $pt[9] += $inTL[1];
                }
                unset($pt[6]);
                unset($pt[7]);
            }

            $pt = array_values($pt);
            $this->drawLine($pt, $border['l']['color'], $border['l']['type'], $border['l']['width'], $radius);
        }

        // draw the top border
        if ($testBt) {
            $pt = [];
            $pt[] = $x;
            $pt[] = $y;
            $pt[] = $x+$border['l']['width'];
            $pt[] = $y;
            $pt[] = $x+$w-$border['r']['width'];
            $pt[] = $y;
            $pt[] = $x+$w;
            $pt[] = $y;
            $pt[] = $x+$w-$border['r']['width'];
            $pt[] = $y+$border['t']['width'];
            $pt[] = $x+$border['l']['width'];
            $pt[] = $y+$border['t']['width'];

            $radius = 3;
            if (is_array($outTL)) {
                $radius-=1;
                $pt[2] += $outTL[0] - $border['l']['width'];
                if ($inTL) {
                    $pt[10]+= $inTL[0];
                }
                unset($pt[0]);
                unset($pt[1]);
            }
            if (is_array($outTR)) {
                $radius-=2;
                $pt[4] -= $outTR[0] - $border['r']['width'];
                if ($inTR) {
                    $pt[8] -= $inTR[0];
                }
                unset($pt[6]);
                unset($pt[7]);
            }

            $pt = array_values($pt);
            $this->drawLine($pt, $border['t']['color'], $border['t']['type'], $border['t']['width'], $radius);
        }

        // draw the right border
        if ($testBr) {
            $pt = [];
            $pt[] = $x+$w;
            $pt[] = $y;
            $pt[] = $x+$w;
            $pt[] = $y+$border['t']['width'];
            $pt[] = $x+$w;
            $pt[] = $y+$h-$border['b']['width'];
            $pt[] = $x+$w;
            $pt[] = $y+$h;
            $pt[] = $x+$w-$border['r']['width'];
            $pt[] = $y+$h-$border['b']['width'];
            $pt[] = $x+$w-$border['r']['width'];
            $pt[] = $y+$border['t']['width'];

            $radius = 3;
            if (is_array($outTR)) {
                $radius-=1;
                $pt[3] += $outTR[1] - $border['t']['width'];
                if ($inTR) {
                    $pt[11]+= $inTR[1];
                }
                unset($pt[0]);
                unset($pt[1]);
            }
            if (is_array($outBR)) {
                $radius-=2;
                $pt[5] -= $outBR[1] - $border['b']['width'];
                if ($inBR) {
                    $pt[9] -= $inBR[1];
                }
                unset($pt[6]);
                unset($pt[7]);
            }

            $pt = array_values($pt);
            $this->drawLine($pt, $border['r']['color'], $border['r']['type'], $border['r']['width'], $radius);
        }

        // draw the bottom border
        if ($testBb) {
            $pt = [];
            $pt[] = $x+$w;
            $pt[] = $y+$h;
            $pt[] = $x+$w-$border['r']['width'];
            $pt[] = $y+$h;
            $pt[] = $x+$border['l']['width'];
            $pt[] = $y+$h;
            $pt[] = $x;
            $pt[] = $y+$h;
            $pt[] = $x+$border['l']['width'];
            $pt[] = $y+$h-$border['b']['width'];
            $pt[] = $x+$w-$border['r']['width'];
            $pt[] = $y+$h-$border['b']['width'];

            $radius = 3;
            if (is_array($outBL)) {
                $radius-=2;
                $pt[4] += $outBL[0] - $border['l']['width'];
                if ($inBL) {
                    $pt[8] += $inBL[0];
                }
                unset($pt[6]);
                unset($pt[7]);
            }
            if (is_array($outBR)) {
                $radius-=1;
                $pt[2] -= $outBR[0] - $border['r']['width'];
                if ($inBR) {
                    $pt[10]-= $inBR[0];
                }
                unset($pt[0]);
                unset($pt[1]);

            }

            $pt = array_values($pt);
            $this->drawLine($pt, $border['b']['color'], $border['b']['type'], $border['b']['width'], $radius);
        }

        if ($background['color']) {
            $this->pdf->SetFillColorArray($background['color']);
        }
    }

    /**
     * Size of the background image, in mm
     *
     * $size see CssConverter::convertBackgroundSize
     * $imageWidth and $imageHeight own size of the image
     *
     * @return float[] width, height
     */
    protected function getBackgroundSize(
        string|array|null $size,
        float $imageWidth,
        float $imageHeight,
        float $blockWidth,
        float $blockHeight
    ): array {
        if (($size === null) || ($blockWidth <= 0.) || ($blockHeight <= 0.)) {
            return [$imageWidth, $imageHeight];
        }

        $ratios = [$blockWidth / $imageWidth, $blockHeight / $imageHeight];
        switch ($size) {
            case 'contain':
                $width = $imageWidth * min($ratios);
                $height = $imageHeight * min($ratios);
                break;

            case 'cover':
                $width = $imageWidth * max($ratios);
                $height = $imageHeight * max($ratios);
                break;

            default:
                $width = $this->getBackgroundDistance($size[0], $blockWidth);
                $height = $this->getBackgroundDistance($size[1], $blockHeight);
                // auto: keep the ratio of the image
                if ($width === null) {
                    $width = $height * $imageWidth / $imageHeight;
                }
                if ($height === null) {
                    $height = $width * $imageHeight / $imageWidth;
                }
                break;
        }

        // never less than 1px, to limit the number of repeated images
        return [max($width, 25.4 / 96.), max($height, 25.4 / 96.)];
    }

    /**
     * $distance distance in mm, percentage of the block, or null for auto
     */
    protected function getBackgroundDistance(float|string|null $distance, float $blockDistance): ?float
    {
        if (is_string($distance)) {
            return (float) rtrim($distance, '%') * $blockDistance / 100.;
        }

        return $distance;
    }

    /**
     * Type of a corner: the one of the side that gives its color, if it has a border
     */
    protected function getCornerType(array $side, array $otherSide): string
    {
        if (!$side['width']) {
            return $otherSide['type'];
        }

        return $side['type'];
    }

    /**
     * draw a curve (for border radius)
     *
     * $pt ends of the external curve, then ends of the internal curve (or only one point if there is no internal curve), then center
     */
    protected function drawCurve(array $pt, array $color, string $type): void
    {
        $this->pdf->SetFillColorArray($color);

        if ($type === 'double') {
            $this->drawDoubleCurve($pt);
            return;
        }

        if (count($pt) === 10) {
            $this->pdf->drawCurve($pt[0], $pt[1], $pt[2], $pt[3], $pt[4], $pt[5], $pt[6], $pt[7], $pt[8], $pt[9]);
        } else {
            $this->pdf->drawCorner($pt[0], $pt[1], $pt[2], $pt[3], $pt[4], $pt[5], $pt[6], $pt[7]);
        }
    }

    /**
     * draw the 2 curves of a double border: like its lines, each one has a third of the width
     */
    protected function drawDoubleCurve(array $pt): void
    {
        $ext1 = [$pt[0], $pt[1]];
        $ext2 = [$pt[2], $pt[3]];

        if (count($pt) === 10) {
            $int1 = [$pt[4], $pt[5]];
            $int2 = [$pt[6], $pt[7]];
            $center = [$pt[8], $pt[9]];

            $this->pdf->drawCurve(...$ext1, ...$ext2, ...$this->getThird($ext1, $int1), ...$this->getThird($ext2, $int2), ...$center);
            $this->pdf->drawCurve(...$this->getThird($int1, $ext1), ...$this->getThird($int2, $ext2), ...$int1, ...$int2, ...$center);
            return;
        }

        // the radius is smaller than the border: only the external side is a curve
        $int = [$pt[4], $pt[5]];
        $center = [$pt[6], $pt[7]];
        $angle = (($ext1[0] === $center[0]) ? [$ext2[0], $ext1[1]] : [$ext1[0], $ext2[1]]);

        $extAngle = $this->getThird($angle, $int);
        $this->pdf->drawCorner(...$ext1, ...$ext2, ...$extAngle, ...$center);
        $this->pdf->Polygon([...$ext1, ...$this->getThird($ext1, $int), ...$extAngle], 'F');
        $this->pdf->Polygon([...$ext2, ...$this->getThird($ext2, $int), ...$extAngle], 'F');
        $this->pdf->Polygon(
            [...$this->getThird($int, $ext1), ...$this->getThird($int, $angle), ...$this->getThird($int, $ext2), ...$int],
            'F'
        );
    }

    /**
     * Point at a third of the way between 2 points
     *
     * @return array{0: float, 1: float}
     */
    protected function getThird(array $from, array $to): array
    {
        return [($to[0] - $from[0]) * 0.33 + $from[0], ($to[1] - $from[1]) * 0.33 + $from[1]];
    }

    /**
     * draw a line with a specific type, and specific start and end for radius
     *
     * $type (dashed, dotted, double, solid)
     * $radius (binary from 0 to 3 with 1=>start with a radius, 2=>end with a radius)
     */
    protected function drawLine(array $pt, array $color, string $type, float $width, int $radius = 3): void
    {
        $this->pdf->SetFillColorArray($color);

        // if dashed or dotted
        if ($type === 'dashed' || $type === 'dotted') {
            // clean the end of the line, if radius
            if ($radius === 1) {
                $tmp = [];
                $tmp[]=$pt[0];
                $tmp[]=$pt[1];
                $tmp[]=$pt[2];
                $tmp[]=$pt[3];
                $tmp[]=$pt[8];
                $tmp[]=$pt[9];
                $this->pdf->Polygon($tmp, 'F');

                $tmp = [];
                $tmp[]=$pt[2];
                $tmp[]=$pt[3];
                $tmp[]=$pt[4];
                $tmp[]=$pt[5];
                $tmp[]=$pt[6];
                $tmp[]=$pt[7];
                $tmp[]=$pt[8];
                $tmp[]=$pt[9];
                $pt = $tmp;
            } elseif ($radius === 2) {
                $tmp = [];
                $tmp[]=$pt[2];
                $tmp[]=$pt[3];
                $tmp[]=$pt[4];
                $tmp[]=$pt[5];
                $tmp[]=$pt[6];
                $tmp[]=$pt[7];
                $this->pdf->Polygon($tmp, 'F');

                $tmp = [];
                $tmp[]=$pt[0];
                $tmp[]=$pt[1];
                $tmp[]=$pt[2];
                $tmp[]=$pt[3];
                $tmp[]=$pt[6];
                $tmp[]=$pt[7];
                $tmp[]=$pt[8];
                $tmp[]=$pt[9];
                $pt = $tmp;
            } elseif ($radius === 3) {
                $tmp = [];
                $tmp[]=$pt[0];
                $tmp[]=$pt[1];
                $tmp[]=$pt[2];
                $tmp[]=$pt[3];
                $tmp[]=$pt[10];
                $tmp[]=$pt[11];
                $this->pdf->Polygon($tmp, 'F');

                $tmp = [];
                $tmp[]=$pt[4];
                $tmp[]=$pt[5];
                $tmp[]=$pt[6];
                $tmp[]=$pt[7];
                $tmp[]=$pt[8];
                $tmp[]=$pt[9];
                $this->pdf->Polygon($tmp, 'F');

                $tmp = [];
                $tmp[]=$pt[2];
                $tmp[]=$pt[3];
                $tmp[]=$pt[4];
                $tmp[]=$pt[5];
                $tmp[]=$pt[8];
                $tmp[]=$pt[9];
                $tmp[]=$pt[10];
                $tmp[]=$pt[11];
                $pt = $tmp;
            }

            // horisontal or vertical line
            if ($pt[2] === $pt[0]) {
                $l = abs(($pt[3]-$pt[1])*0.5);
                $px = 0.;
                $py = $width;
                $x1 = $pt[0];
                $y1 = ($pt[3]+$pt[1])*0.5;
                $x2 = $pt[6];
                $y2 = ($pt[7]+$pt[5])*0.5;
            } else {
                $l = abs(($pt[2]-$pt[0])*0.5);
                $px = $width;
                $py = 0.;
                $x1 = ($pt[2]+$pt[0])*0.5;
                $y1 = $pt[1];
                $x2 = ($pt[6]+$pt[4])*0.5;
                $y2 = $pt[7];
            }

            // if dashed : 3x bigger than dotted
            if ($type === 'dashed') {
                $px = $px*3.;
                $py = $py*3.;
            }
            $mode = ($l/($px+$py)<.5);

            // display the dotted/dashed line
            for ($i=0; $l-($px+$py)*($i-0.5)>0; $i++) {
                if (($i%2 === 1) === $mode) {
                    $j = $i-0.5;
                    $lx1 = $px*$j;
                    if ($lx1<-$l) {
                        $lx1 =-$l;
                    }
                    $ly1 = $py*$j;
                    if ($ly1<-$l) {
                        $ly1 =-$l;
                    }
                    $lx2 = $px*($j+1);
                    if ($lx2>$l) {
                        $lx2 = $l;
                    }
                    $ly2 = $py*($j+1);
                    if ($ly2>$l) {
                        $ly2 = $l;
                    }

                    $tmp = [];
                    $tmp[] = $x1+$lx1;
                    $tmp[] = $y1+$ly1;
                    $tmp[] = $x1+$lx2;
                    $tmp[] = $y1+$ly2;
                    $tmp[] = $x2+$lx2;
                    $tmp[] = $y2+$ly2;
                    $tmp[] = $x2+$lx1;
                    $tmp[] = $y2+$ly1;
                    $this->pdf->Polygon($tmp, 'F');

                    if ($j>0) {
                        $tmp = [];
                        $tmp[] = $x1-$lx1;
                        $tmp[] = $y1-$ly1;
                        $tmp[] = $x1-$lx2;
                        $tmp[] = $y1-$ly2;
                        $tmp[] = $x2-$lx2;
                        $tmp[] = $y2-$ly2;
                        $tmp[] = $x2-$lx1;
                        $tmp[] = $y2-$ly1;
                        $this->pdf->Polygon($tmp, 'F');
                    }
                }
            }
        } elseif ($type === 'double') {
            // with only one radius, the second point is on the line between its two ends: it is not needed
            if (count($pt) === 10) {
                array_splice($pt, 2, 2);
            }

            // if double, 2 lines : 0=>1/3 and 2/3=>1
            $pt1 = $pt;
            $pt2 = $pt;

            if (count($pt) === 12) {
                // line 1
                $pt1[0] = ($pt[0]-$pt[10])*0.33 + $pt[10];
                $pt1[1] = ($pt[1]-$pt[11])*0.33 + $pt[11];
                $pt1[2] = ($pt[2]-$pt[10])*0.33 + $pt[10];
                $pt1[3] = ($pt[3]-$pt[11])*0.33 + $pt[11];
                $pt1[4] = ($pt[4]-$pt[8])*0.33 + $pt[8];
                $pt1[5] = ($pt[5]-$pt[9])*0.33 + $pt[9];
                $pt1[6] = ($pt[6]-$pt[8])*0.33 + $pt[8];
                $pt1[7] = ($pt[7]-$pt[9])*0.33 + $pt[9];
                $pt2[10]= ($pt[10]-$pt[0])*0.33 + $pt[0];
                $pt2[11]= ($pt[11]-$pt[1])*0.33 + $pt[1];

                // line 2
                $pt2[2] = ($pt[2] -$pt[0])*0.33 + $pt[0];
                $pt2[3] = ($pt[3] -$pt[1])*0.33 + $pt[1];
                $pt2[4] = ($pt[4] -$pt[6])*0.33 + $pt[6];
                $pt2[5] = ($pt[5] -$pt[7])*0.33 + $pt[7];
                $pt2[8] = ($pt[8] -$pt[6])*0.33 + $pt[6];
                $pt2[9] = ($pt[9] -$pt[7])*0.33 + $pt[7];
            } else {
                // line 1
                $pt1[0] = ($pt[0]-$pt[6])*0.33 + $pt[6];
                $pt1[1] = ($pt[1]-$pt[7])*0.33 + $pt[7];
                $pt1[2] = ($pt[2]-$pt[4])*0.33 + $pt[4];
                $pt1[3] = ($pt[3]-$pt[5])*0.33 + $pt[5];

                // line 2
                $pt2[6] = ($pt[6]-$pt[0])*0.33 + $pt[0];
                $pt2[7] = ($pt[7]-$pt[1])*0.33 + $pt[1];
                $pt2[4] = ($pt[4]-$pt[2])*0.33 + $pt[2];
                $pt2[5] = ($pt[5]-$pt[3])*0.33 + $pt[3];
            }
            $this->pdf->Polygon($pt1, 'F');
            $this->pdf->Polygon($pt2, 'F');
        } elseif ($type === 'solid') {
            // solid line : draw directly the polygon
            $this->pdf->Polygon($pt, 'F');
        }
    }
}

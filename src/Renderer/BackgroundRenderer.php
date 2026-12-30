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
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the background color and the background image of a rectangle
 */
class BackgroundRenderer
{
    private const int MAX_IMAGES = 10000;

    private TcpdfProxy $pdf;
    private ImageLoader $imageLoader;

    public function __construct(TcpdfProxy $pdf, ImageLoader $imageLoader)
    {
        $this->pdf = $pdf;
        $this->imageLoader = $imageLoader;
    }

    /**
     * @param array $color color to use
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param float $width width, in mm
     * @param float $height height, in mm
     * @param array $radius radius of the corners: tl, tr, br and bl, null for a square corner
     */
    public function drawColor(array $color, float $x, float $y, float $width, float $height, array $radius): void
    {
        $this->pdf->SetFillColorArray($color);

        $this->startClipping($x, $y, $width, $height, $radius);
        $this->pdf->Rect($x, $y, $width, $height, 'F');
        $this->pdf->clippingPathStop();
    }

    /**
     * @param array $background background read by the CSS parser, with an image
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param float $width width, in mm
     * @param float $height height, in mm
     * @param array $radius radius of the corners: tl, tr, br and bl, null for a square corner
     *
     * @throws ImageException
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    public function drawImage(array $background, float $x, float $y, float $width, float $height, array $radius): void
    {
        $pixels = $this->imageLoader->getBackgroundImageSize($background['image']);
        if (($pixels === null) || ($pixels[0] <= 0) || ($pixels[1] <= 0)) {
            return;
        }

        $file = $this->imageLoader->getImageFile($background['image']);
        if ($file === null) {
            return;
        }

        // convert the size of the image from pixel to the unit of the PDF
        $imageWidth = 72. / 96. * $pixels[0] / $this->pdf->getK();
        $imageHeight = 72. / 96. * $pixels[1] / $this->pdf->getK();
        [$imageWidth, $imageHeight] = $this->getBackgroundSize($background['size'] ?? null, $imageWidth, $imageHeight, $width, $height);

        $position = $background['position'] ?? [0., 0.];
        $repeat = $background['repeat'] ?? [true, true];
        [$minX, $maxX] = $this->getImageLimits($repeat[0], $position[0], $x, $width, $imageWidth);
        [$minY, $maxY] = $this->getImageLimits($repeat[1], $position[1], $y, $height, $imageHeight);

        // too many repeated images would make the PDF huge and slow to generate
        $nbImages = ceil(max(0., $maxX - $minX) / $imageWidth) * ceil(max(0., $maxY - $minY) / $imageHeight);
        if ($nbImages > self::MAX_IMAGES) {
            return;
        }

        $this->startClipping($x, $y, $width, $height, $radius);
        for ($posY = $minY; $posY < $maxY; $posY += $imageHeight) {
            for ($posX = $minX; $posX < $maxX; $posX += $imageWidth) {
                $this->pdf->Image($file, $posX, $posY, $imageWidth, $imageHeight, '', '');
            }
        }
        $this->pdf->clippingPathStop();
    }

    private function startClipping(float $x, float $y, float $width, float $height, array $radius): void
    {
        $this->pdf->clippingPathStart($x, $y, $width, $height, $radius['tl'], $radius['tr'], $radius['bl'], $radius['br']);
    }

    /**
     * Start and end of the images, on one direction
     *
     * @param bool $isRepeated true if the image is repeated in this direction
     * @param float|string $position distance in mm, or percentage of the free space
     * @param float $start position of the block, in mm
     * @param float $size size of the block, in mm
     * @param float $imageSize size of the image, in mm
     *
     * @return array{0: float, 1: float}
     */
    private function getImageLimits(bool $isRepeated, float|string $position, float $start, float $size, float $imageSize): array
    {
        // a rounding must not add an image after the end of the block
        $margin = 0.001;

        if ($isRepeated) {
            return [$start, $start + $size - $margin];
        }

        if (is_string($position)) {
            $position = (float) rtrim($position, '%') * ($size - $imageSize) / 100;
        }

        return [$start + $position, $start + $position + $imageSize - $margin];
    }

    /**
     * Size of the background image, in mm
     *
     * @param string|array|null $size see CssConverter::convertBackgroundSize
     * @param float $imageWidth own width of the image, in mm
     * @param float $imageHeight own height of the image, in mm
     * @param float $blockWidth width of the block, in mm
     * @param float $blockHeight height of the block, in mm
     *
     * @return float[] width, height
     */
    private function getBackgroundSize(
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
     * @param float|string|null $distance distance in mm, percentage of the block, or null for auto
     * @param float $blockDistance size of the block, in mm
     */
    private function getBackgroundDistance(float|string|null $distance, float $blockDistance): ?float
    {
        if (is_string($distance)) {
            return (float) rtrim($distance, '%') * $blockDistance / 100.;
        }

        return $distance;
    }
}

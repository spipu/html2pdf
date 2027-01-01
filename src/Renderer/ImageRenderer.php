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

use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Exception\SecurityException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssBorderConverter;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the images
 */
class ImageRenderer
{
    private BorderCalculator $borderCalculator;
    private CssBorderConverter $borderConverter;
    private ImageLoader $imageLoader;
    private Layout $layout;
    private LinkRenderer $linkRenderer;
    private ParsingCss $parsingCss;
    private TcpdfProxy $pdf;
    private RectangleRenderer $rectangleRenderer;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        Layout $layout,
        LinkRenderer $linkRenderer,
        RectangleRenderer $rectangleRenderer,
        BorderCalculator $borderCalculator,
        CssBorderConverter $borderConverter,
        ImageLoader $imageLoader
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->layout = $layout;
        $this->linkRenderer = $linkRenderer;
        $this->rectangleRenderer = $rectangleRenderer;
        $this->borderCalculator = $borderCalculator;
        $this->borderConverter = $borderConverter;
        $this->imageLoader = $imageLoader;
    }

    /**
     * @throws ImageException
     * @throws SecurityException
     * @throws RemoteFileException
     */
    public function draw(array $properties): bool
    {
        $this->parsingCss->save();
        $this->parsingCss->style['width'] = 0;
        $this->parsingCss->style['height'] = 0;
        $this->parsingCss->analyse('img', $properties);
        if (isset($properties['#sub_li'])) {
            $this->removeBox();
        }

        $image = $this->imageLoader->getImage(str_replace('&amp;', '&', $properties['src']));
        [$width, $height] = $this->getSize($image['width'], $image['height']);

        // the borders and the paddings are around the image
        $innerMargins = $this->getInnerMargins();
        $width += $innerMargins['l'] + $innerMargins['r'];
        $height += $innerMargins['t'] + $innerMargins['b'];

        // the position depends on the real size, not only on the one of the CSS style
        $this->parsingCss->style['width'] = $width;
        $this->parsingCss->style['height'] = $height;
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();

        if ($this->parsingCss->style['position'] === 'absolute') {
            $this->drawAbsolute($image['src'], $width, $height, $innerMargins);

            return true;
        }

        if (!$this->moveToImage($width, $height)) {
            return false;
        }

        $posX = $this->pdf->GetX();
        $posY = $this->pdf->GetY();
        if (isset($properties['#sub_li'])) {
            // put the small bullets at the bottom of the text
            $posY += max(0., 0.80 * $this->parsingCss->style['font-size'] - $height);
        }

        $lineY = $posY - $this->parsingCss->style['margin']['t'];
        $posX = $this->getAlignedX($posX, $lineY, $width);

        if (!$this->layout->isMeasuring()) {
            $this->drawWithBorders($image['src'], $posX, $posY, $width, $height, $innerMargins);
        }

        $margin = $this->parsingCss->style['margin'];
        $this->moveAfterImage(
            $posX - $margin['l'],
            $posY - $margin['t'],
            $width + ($margin['l'] + $margin['r']),
            $height + ($margin['t'] + $margin['b']),
            $lineY
        );

        $isFloat = ($this->parsingCss->getFloat() !== null);
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
        $this->layout->maxE++;
        $this->layout->nbFinalSpacings = 0;

        // the current line is now next to the float
        if ($isFloat && ($this->parsingCss->style['text-align'] !== 'left')) {
            $this->layout->startLine();
        }

        return true;
    }

    /**
     * The image of a bullet has the style of its cell, that already draws the borders and adds the paddings
     */
    private function removeBox(): void
    {
        foreach (['l', 't', 'r', 'b'] as $side) {
            $this->parsingCss->style['border'][$side] = $this->borderConverter->getNoBorder();
            $this->parsingCss->style['padding'][$side] = 0;
        }
        foreach (['tl', 'tr', 'br', 'bl'] as $corner) {
            $this->parsingCss->style['border']['radius'][$corner] = [0, 0];
        }
    }

    /**
     * Border and padding of the image
     *
     * @return array<string, float>
     */
    private function getInnerMargins(): array
    {
        $margins = $this->borderCalculator->getWidths($this->parsingCss->style['border']);
        foreach ($this->parsingCss->style['padding'] as $side => $padding) {
            $margins[$side] += (float) $padding;
        }

        return $margins;
    }

    /**
     * Get the width and the height to use in mm, from the size of the image in pixels and from the CSS style
     *
     * @return array{0: float, 1: float}
     */
    private function getSize(int $imageWidth, int $imageHeight): array
    {
        $style = $this->parsingCss->style;
        $imageWidth = $imageWidth / $this->pdf->getK();
        $imageHeight = $imageHeight / $this->pdf->getK();
        $ratio = $imageWidth / $imageHeight;

        $width = $style['width'];
        $height = $style['height'];
        if (!$width && !$height) {
            // convert px to pt
            $width = 72. / 96. * $imageWidth;
            $height = 72. / 96. * $imageHeight;
        }
        if (!$width) {
            $width = $height * $ratio;
        }
        if (!$height) {
            $height = $width / $ratio;
        }

        if (isset($style['max-width']) && ($style['max-width'] < $width)) {
            $width = $style['max-width'];
            if (!$style['height']) {
                $height = $width / $ratio;
            }
        }
        if (isset($style['max-height']) && ($style['max-height'] < $height)) {
            $height = $style['max-height'];
            if (!$style['width']) {
                $width = $height * $ratio;
            }
        }

        return [$width, $height];
    }

    /**
     * Move to the position of the image, on a new line or on a new page if it does not fit
     */
    private function moveToImage(float $width, float $height): bool
    {
        // a float starts on a new line
        $isFloat = ($this->parsingCss->getFloat() !== null);
        $isNewLine = false;
        if ($isFloat && $this->layout->maxH && !$this->layout->finishLine()) {
            return false;
        }

        $maxX = $this->layout->getLineEnd($this->pdf->getW() - $this->pdf->getrMargin());
        if (!$isFloat && $this->layout->maxH && ($this->pdf->GetX() + $width > $maxX)) {
            if ($this->layout->isForOneLine) {
                $this->layout->isLineFull = true;

                return false;
            }
            $this->layout->finishPreviousLine();
            $isNewLine = true;
        }

        $maxY = $this->pdf->getH() - $this->pdf->getbMargin();
        if (!$this->layout->isInOverflow && ($this->pdf->GetY() + $height > $maxY)) {
            $this->layout->newPage();
            $isNewLine = true;
        }

        // the position of the new line depends on the image too
        if ($isNewLine && !$isFloat) {
            $this->layout->startLineWithCurrentTag();
        }

        return true;
    }

    /**
     * Get the position of the image: on the left or on the right of its parent for a float, on the right for a bullet, else the current one
     */
    private function getAlignedX(float $posX, float $lineY, float $width): float
    {
        $float = $this->parsingCss->getFloat();
        if ($float === 'left') {
            return $this->layout->getLineMargins($lineY)[0] + $this->parsingCss->style['margin']['l'];
        }
        if (($float !== 'right') && ($this->parsingCss->style['text-align'] !== 'li_right')) {
            return $posX;
        }

        $parentX = $posX;
        $parentWidth = $this->parsingCss->getParentStyle()['width'];
        if (!$parentWidth) {
            $parentX = $this->pdf->getlMargin();
            $parentWidth = $this->layout->getAvailableWidth();
        }
        if ($float === 'right') {
            [$left, $right] = $this->layout->getLineMargins($lineY);
            $parentX = $left;
            $parentWidth = $right - $left;
        }

        if ($parentWidth <= $width) {
            return $posX;
        }

        $margin = $this->parsingCss->style['margin'];

        return $parentX + $parentWidth - $width - $margin['r'] - $margin['l'];
    }

    /**
     * An absolute image is not on the line: what follows continues from the position before it
     *
     * @param string|null $source path or address of the image, null if it can not be loaded
     * @param float $width width with the borders and the padding, in mm
     * @param float $height height with the borders and the padding, in mm
     * @param array<string, float> $innerMargins borders and padding: l, t, r and b, in mm
     *
     * @throws ImageException
     * @throws SecurityException
     * @throws RemoteFileException
     */
    private function drawAbsolute(?string $source, float $width, float $height, array $innerMargins): void
    {
        $style = $this->parsingCss->style;
        if (!$this->layout->isMeasuring()) {
            $this->drawWithBorders($source, $style['x'], $style['y'], $width, $height, $innerMargins);
        }

        $this->pdf->SetXY($style['xc'], $style['yc']);
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
    }

    /**
     * Draw the image cut on its rounded corners, and its borders
     *
     * @param string|null $source path or address of the image, null if it can not be loaded
     * @param float $posX horizontal position, in mm
     * @param float $posY vertical position, in mm
     * @param float $width width with the borders and the padding, in mm
     * @param float $height height with the borders and the padding, in mm
     * @param array<string, float> $innerMargins borders and padding: l, t, r and b, in mm
     *
     * @throws ImageException
     * @throws SecurityException
     * @throws RemoteFileException
     */
    private function drawWithBorders(?string $source, float $posX, float $posY, float $width, float $height, array $innerMargins): void
    {
        $border = $this->parsingCss->style['border'];
        $isRounded = $this->borderCalculator->isRounded($border);
        if ($isRounded) {
            $this->rectangleRenderer->startInnerClipping($border, $posX, $posY, $width, $height, $innerMargins);
        }

        $imageX = $posX + $innerMargins['l'];
        $imageY = $posY + $innerMargins['t'];
        $imageWidth = $width - $innerMargins['l'] - $innerMargins['r'];
        $imageHeight = $height - $innerMargins['t'] - $innerMargins['b'];

        $this->drawFile($source, $imageX, $imageY, $imageWidth, $imageHeight);

        if ($isRounded) {
            $this->pdf->clippingPathStop();
        }

        $noBackground = ['color' => null, 'image' => null];
        $this->rectangleRenderer->draw($posX, $posY, $width, $height, $border, 0., $noBackground);
    }

    /**
     * Draw the image, or a gray area if it can not be loaded
     *
     * @throws ImageException
     * @throws SecurityException
     * @throws RemoteFileException
     */
    private function drawFile(?string $source, float $posX, float $posY, float $width, float $height): void
    {
        $file = null;
        if ($source !== null) {
            $file = $this->imageLoader->getImageFile($source);
        }
        if ($file === null) {
            $this->pdf->SetFillColorArray([240, 220, 220]);
            $this->pdf->Rect($posX, $posY, $width, $height, 'F');
            return;
        }

        $this->pdf->Image($file, $posX, $posY, $width, $height, '', $this->linkRenderer->getCurrent());
    }

    private function moveAfterImage(float $posX, float $posY, float $width, float $height, float $lineY): void
    {
        $float = $this->parsingCss->getFloat();
        if ($float === null) {
            $this->pdf->SetX($posX + $width);
            $this->layout->addArea($posX, $posY, $width, $height);
            return;
        }

        // the text continues next to the float. The X of a right float is not the real max of the line
        if ($float === 'left') {
            $this->layout->maxX = max($this->layout->maxX, $posX + $width);
        }
        $this->layout->maxY = max($this->layout->maxY, $posY + $height);
        $this->layout->addFloatMargins($float, $posX, $posY, $posX + $width, $posY + $height);

        $this->pdf->SetXY($this->layout->getLineMargins($lineY)[0], $lineY);
    }
}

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
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Security\FileLoader;

/**
 * Draw the images
 */
class ImageRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private Layout $layout;
    private LinkRenderer $linkRenderer;
    private FileLoader $fileLoader;

    private bool $testIsImage = true;
    private ?string $fallbackImage = null;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        Layout $layout,
        LinkRenderer $linkRenderer,
        FileLoader $fileLoader
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->layout = $layout;
        $this->linkRenderer = $linkRenderer;
        $this->fileLoader = $fileLoader;
    }

    public function setFileLoader(FileLoader $fileLoader): void
    {
        $this->fileLoader = $fileLoader;
    }

    /**
     * Test if the images exist
     */
    public function setTestIsImage(bool $mode): void
    {
        $this->testIsImage = $mode;
    }

    /**
     * Image to use instead of the missing ones, when their existence is not tested
     */
    public function setFallbackImage(?string $fallbackImage): void
    {
        $this->fallbackImage = $fallbackImage;
    }

    /**
     * @throws ImageException
     * @throws HtmlParsingException
     */
    public function draw(array $properties): bool
    {
        $this->parsingCss->save();
        $this->parsingCss->value['width'] = 0;
        $this->parsingCss->value['height'] = 0;
        $this->parsingCss->value['border'] = ['type' => 'none', 'width' => 0, 'color' => [0, 0, 0]];
        $this->parsingCss->value['background'] = ['color' => null, 'image' => null, 'position' => null, 'repeat' => null, 'size' => null];
        $this->parsingCss->analyse('img', $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();

        $image = $this->getImage(str_replace('&amp;', '&', $properties['src']));
        [$width, $height] = $this->getSize($image['width'], $image['height']);

        if (!$this->moveToImage($width, $height)) {
            return false;
        }

        $posX = $this->pdf->GetX();
        $posY = $this->pdf->GetY();
        if (isset($properties['#sub_li'])) {
            // put the small bullets at the bottom of the text
            $posY += max(0., 0.80 * $this->parsingCss->value['font-size'] - $height);
        }

        $lineY = $posY - $this->parsingCss->value['margin']['t'];
        $posX = $this->getAlignedX($posX, $lineY, $width);

        if (!$this->layout->isMeasuring()) {
            $this->drawFile($image['src'], $posX, $posY, $width, $height);
        }

        $margin = $this->parsingCss->value['margin'];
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
        if ($isFloat && ($this->parsingCss->value['text-align'] !== 'left')) {
            $this->layout->startLine();
        }

        return true;
    }

    /**
     * Get the source and the size in pixels of the image to draw. The source is null if a gray area must be drawn
     *
     * @return array{src: string|null, width: int, height: int}
     *
     * @throws ImageException
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    private function getImage(string $source): array
    {
        $infos = $this->getImageSize($source);
        if ($infos !== null) {
            return ['src' => $source, 'width' => $infos[0], 'height' => $infos[1]];
        }

        if ($this->testIsImage) {
            throw $this->createException('Unable to get the size of the image', $source);
        }

        if (!$this->fallbackImage) {
            return ['src' => null, 'width' => 16, 'height' => 16];
        }

        $infos = $this->fileLoader->getImageSize($this->fallbackImage);
        if ($infos === null) {
            throw $this->createException('Unable to get the size of the fallback image', $this->fallbackImage);
        }

        return ['src' => $this->fallbackImage, 'width' => $infos[0], 'height' => $infos[1]];
    }

    /**
     * Size of the image, null if it can not be loaded. A remote image that can not be loaded raises an exception,
     * except if the existence of the images is not tested.
     *
     * @return array{0: int, 1: int}|null
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    private function getImageSize(string $source): ?array
    {
        try {
            return $this->fileLoader->getImageSize($source);
        } catch (RemoteFileException $exception) {
            if ($this->testIsImage) {
                throw $exception;
            }
        }

        return null;
    }

    private function createException(string $message, string $source): ImageException
    {
        $exception = new ImageException($message.' ['.$source.']');
        $exception->setImage($source);

        return $exception;
    }

    /**
     * Get the width and the height to use in mm, from the size of the image in pixels and from the CSS style
     *
     * @return array{0: float, 1: float}
     */
    private function getSize(int $imageWidth, int $imageHeight): array
    {
        $value = $this->parsingCss->value;
        $imageWidth = $imageWidth / $this->pdf->getK();
        $imageHeight = $imageHeight / $this->pdf->getK();
        $ratio = $imageWidth / $imageHeight;

        $width = $value['width'];
        $height = $value['height'];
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

        if (isset($value['max-width']) && ($value['max-width'] < $width)) {
            $width = $value['max-width'];
            if (!$value['height']) {
                $height = $width / $ratio;
            }
        }
        if (isset($value['max-height']) && ($value['max-height'] < $height)) {
            $height = $value['max-height'];
            if (!$value['width']) {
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
            return $this->layout->getLineMargins($lineY)[0] + $this->parsingCss->value['margin']['l'];
        }
        if (($float !== 'right') && ($this->parsingCss->value['text-align'] !== 'li_right')) {
            return $posX;
        }

        $parentX = $posX;
        $parentWidth = $this->parsingCss->getOldValues()['width'];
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

        $margin = $this->parsingCss->value['margin'];

        return $parentX + $parentWidth - $width - $margin['r'] - $margin['l'];
    }

    /**
     * Draw the image, or a gray area if it can not be loaded
     *
     * @throws HtmlParsingException
     */
    private function drawFile(?string $source, float $posX, float $posY, float $width, float $height): void
    {
        $file = (($source === null) ? null : $this->fileLoader->getImageFile($source));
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

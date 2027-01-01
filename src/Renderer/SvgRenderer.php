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

use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Model\HtmlContent;
use Spipu\Html2Pdf\Model\SvgMatrix;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\SvgValueParser;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

class SvgRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private HtmlContent $htmlContent;
    private Layout $layout;
    private RectangleRenderer $rectangleRenderer;
    private BorderCalculator $borderCalculator;
    private SvgDrawer $drawer;
    private SvgPathDrawer $pathDrawer;
    private SvgTransform $svgTransform;
    private SvgValueParser $valueParser;
    private ?DebugInterface $debug = null;

    /**
     * Position and size of the current draw tag, in mm, null outside a draw tag
     *
     * @var array{x: float, y: float, w: float, h: float}|null
     */
    private ?array $properties = null;

    /**
     * Used area of the document before the current draw tag: maximum X, maximum Y, and height of the line
     *
     * @var array{0: float, 1: float, 2: float}
     */
    private array $savedArea = [0., 0., 0.];

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        HtmlContent $htmlContent,
        Layout $layout,
        RectangleRenderer $rectangleRenderer,
        BorderCalculator $borderCalculator,
        SvgDrawer $drawer,
        SvgPathDrawer $pathDrawer,
        SvgTransform $svgTransform,
        SvgValueParser $valueParser
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->htmlContent = $htmlContent;
        $this->layout = $layout;
        $this->rectangleRenderer = $rectangleRenderer;
        $this->borderCalculator = $borderCalculator;
        $this->drawer = $drawer;
        $this->pathDrawer = $pathDrawer;
        $this->svgTransform = $svgTransform;
        $this->valueParser = $valueParser;
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->debug = $debug;
    }

    /**
     * Open the area in which the SVG tags are drawn
     *
     * @throws HtmlParsingException
     */
    public function openDraw(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return $this->addDrawToLine($properties);
        }

        $this->addDebugStep(true);

        $this->parsingCss->save();
        $this->parsingCss->analyse('draw', $properties);
        $this->parsingCss->fontSet();

        $this->savedArea = [$this->layout->maxX, $this->layout->maxY, $this->layout->maxH];

        $this->moveToDraw();

        $style = $this->parsingCss->style;
        if ($style['height'] !== null) {
            $this->rectangleRenderer->draw(
                $style['x'],
                $style['y'],
                (float) $style['width'],
                $style['height'],
                $style['border'],
                0.,
                $style['background']
            );
        }

        $border = $style['border'];
        $width = $style['width'] - ($border['l']['width'] + $border['r']['width']);
        $height = $style['height'] - ($border['t']['width'] + $border['b']['width']);
        $posX = $style['x'] + $border['l']['width'];
        $posY = $style['y'] + $border['t']['width'];

        $this->parsingCss->style['width'] = $width;
        $this->parsingCss->style['height'] = $height;

        $this->rectangleRenderer->startInnerClipping(
            $border,
            $style['x'],
            $style['y'],
            (float) $style['width'],
            (float) $style['height'],
            $this->borderCalculator->getWidths($border)
        );
        $this->layout->saveMargins($posX, 0., $this->pdf->getW() - $posX - $width);
        $this->pdf->SetXY($posX, $posY);

        $this->startDrawing(['x' => $posX, 'y' => $posY, 'w' => $width, 'h' => $height]);

        return true;
    }

    public function closeDraw(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->stopDrawing();

        $style = $this->parsingCss->style;
        [$this->layout->maxX, $this->layout->maxY, $this->layout->maxH] = $this->savedArea;

        $isAbsolute = ($style['position'] === 'absolute');
        if ($isAbsolute) {
            $this->pdf->SetXY($style['xc'], $style['yc']);
            $this->layout->loadMax();
        }
        if (!$isAbsolute) {
            $width = $style['width'] + $style['border']['l']['width'] + $style['border']['r']['width'];
            $height = $style['height'] + $style['border']['t']['width'] + $style['border']['b']['width'];

            $this->pdf->SetXY($style['x'] + $width, $style['y']);
            $this->layout->addElement($style['x'], $style['y'], $width, $height);
        }

        $this->parsingCss->load();
        $this->parsingCss->fontSet();
        $this->layout->loadMargins();

        if (($style['display'] !== 'inline') && !$isAbsolute) {
            $this->layout->finishLine();
        }

        $this->addDebugStep(false);

        return true;
    }

    /**
     * @param array{x: float, y: float, w: float, h: float} $properties position and size of the drawing, in mm
     *
     * @throws HtmlParsingException
     */
    public function startDrawing(array $properties): void
    {
        if ($this->isDrawing()) {
            throw new HtmlParsingException('We are already in a draw tag', 'draw');
        }

        $this->properties = $properties;

        // init translate matrix : (0,0) => (x, y)
        $this->drawer->addTransform(new SvgMatrix(1., 0., 0., 1., $this->getProperty('x'), $this->getProperty('y')));
        $this->pdf->setAlpha(1.);
    }

    public function stopDrawing(): void
    {
        $this->properties = null;

        $this->pdf->setAlpha(1.);
        $this->drawer->removeTransform();
        $this->pdf->clippingPathStop();
    }

    /**
     * The next line is measured from the content of a draw tag: it happens when this draw tag starts a new line.
     * The SVG tags do not use any place on the line, and can not be drawn
     */
    public function isMeasuringLine(): bool
    {
        return $this->layout->isForOneLine;
    }

    public function isDrawing(): bool
    {
        return is_array($this->properties);
    }

    public function getDrawer(): SvgDrawer
    {
        return $this->drawer;
    }

    public function getPathDrawer(): SvgPathDrawer
    {
        return $this->pathDrawer;
    }

    public function getValueParser(): SvgValueParser
    {
        return $this->valueParser;
    }

    /**
     * @param string $key x, y, w or h
     */
    public function getProperty(string $key): float
    {
        return $this->properties[$key];
    }

    /**
     * @return SvgMatrix|null null if there is no transformation
     */
    public function prepareTransform(string $transform): ?SvgMatrix
    {
        return $this->svgTransform->getMatrix($transform, $this->getProperty('w'), $this->getProperty('h'));
    }

    /**
     * Only the line is measured: an inline draw tag is one of its elements, without its content
     *
     * @return bool false if the tag ends the line
     */
    private function addDrawToLine(array $properties): bool
    {
        $this->parsingCss->save();
        $this->parsingCss->analyse('draw', $properties);
        $style = $this->parsingCss->style;
        $this->parsingCss->load();

        $isAbsolute = ($style['position'] === 'absolute');
        if (($style['display'] !== 'inline') && !$isAbsolute) {
            return false;
        }

        // an absolute tag is not on the line
        if (!$isAbsolute && !$this->layout->addInlineTag((float) $style['width'], (float) $style['margin']['l'])) {
            return false;
        }

        $this->htmlContent->moveToClosingTag();

        return true;
    }

    /**
     * Move to the position of the draw tag, on a new line or on a new page if it does not fit
     */
    private function moveToDraw(): void
    {
        $width = $this->parsingCss->style['width'];
        $height = $this->parsingCss->style['height'];
        $isInFlow = !$this->parsingCss->style['position'];
        $isInline = ($this->parsingCss->style['display'] === 'inline');
        $isNewLine = false;

        if (!$this->layout->maxH && !$isInline && ($this->parsingCss->style['position'] !== 'absolute')) {
            $this->layout->moveToLineStart();
        }

        if ($isInFlow) {
            $maxX = $this->layout->getLineEnd($this->pdf->getW() - $this->pdf->getrMargin());
            if (($width < $this->layout->getAvailableWidth()) && ($this->pdf->GetX() + $width >= $maxX)) {
                $this->layout->finishPreviousLine();
                $isNewLine = true;
            }
            if (!$this->layout->isInOverflow && $this->layout->newPageIfNeeded((float) $height)) {
                $isNewLine = true;
            }
        }

        if ($isNewLine && $isInline) {
            $this->layout->startLineWithCurrentTag();
        }
        if ($isNewLine && !$isInline) {
            $this->layout->moveToLineStart();
        }

        $this->layout->centerElement($width);
        $this->parsingCss->setPosition();

        if (!$isInFlow) {
            $this->layout->saveMax();
            $this->layout->resetMax();
        }
    }

    private function addDebugStep(bool $level): void
    {
        if ($this->debug !== null) {
            $this->debug->addStep('DRAW', $level);
        }
    }
}

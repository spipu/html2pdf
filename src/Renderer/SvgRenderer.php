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

use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\HtmlContent;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

class SvgRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private HtmlContent $htmlContent;
    private CssConverter $cssConverter;
    private Layout $layout;
    private RectangleRenderer $rectangleRenderer;
    private ?DebugInterface $debug = null;

    /**
     * Position and size of the current draw tag, in mm, null outside of a draw tag
     *
     * @var array{x: float, y: float, w: float, h: float}|null
     */
    private ?array $properties = null;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        HtmlContent $htmlContent,
        CssConverter $cssConverter,
        Layout $layout,
        RectangleRenderer $rectangleRenderer
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->htmlContent = $htmlContent;
        $this->cssConverter = $cssConverter;
        $this->layout = $layout;
        $this->rectangleRenderer = $rectangleRenderer;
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

        $this->parsingCss->value['old_maxX'] = $this->layout->maxX;
        $this->parsingCss->value['old_maxY'] = $this->layout->maxY;
        $this->parsingCss->value['old_maxH'] = $this->layout->maxH;

        $this->moveToDraw();

        $value = $this->parsingCss->value;
        if ($value['height'] !== null) {
            $this->rectangleRenderer->draw(
                $value['x'],
                $value['y'],
                (float) $value['width'],
                $value['height'],
                $value['border'],
                0.,
                $value['background']
            );
        }

        $border = $value['border'];
        $width = $value['width'] - ($border['l']['width'] + $border['r']['width']);
        $height = $value['height'] - ($border['t']['width'] + $border['b']['width']);
        $posX = $value['x'] + $border['l']['width'];
        $posY = $value['y'] + $border['t']['width'];

        $this->parsingCss->value['width'] = $width;
        $this->parsingCss->value['height'] = $height;

        $this->rectangleRenderer->startInnerClipping(
            $border,
            $value['x'],
            $value['y'],
            (float) $value['width'],
            (float) $value['height'],
            [
                'l' => (float) $border['l']['width'],
                't' => (float) $border['t']['width'],
                'r' => (float) $border['r']['width'],
                'b' => (float) $border['b']['width'],
            ]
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

        $value = $this->parsingCss->value;
        $this->layout->maxX = $value['old_maxX'];
        $this->layout->maxY = $value['old_maxY'];
        $this->layout->maxH = $value['old_maxH'];

        $isAbsolute = ($value['position'] === 'absolute');
        if ($isAbsolute) {
            $this->pdf->SetXY($value['xc'], $value['yc']);
            $this->layout->loadMax();
        }
        if (!$isAbsolute) {
            $width = $value['width'] + $value['border']['l']['width'] + $value['border']['r']['width'];
            $height = $value['height'] + $value['border']['t']['width'] + $value['border']['b']['width'];

            $this->pdf->SetXY($value['x'] + $width, $value['y']);
            $this->layout->addElement($value['x'], $value['y'], $width, $height);
        }

        $this->parsingCss->load();
        $this->parsingCss->fontSet();
        $this->layout->loadMargins();

        if (($value['display'] !== 'inline') && !$isAbsolute) {
            $this->layout->finishLine();
        }

        $this->addDebugStep(false);

        return true;
    }

    /**
     * @param array{x: float, y: float, w: float, h: float} $properties
     *
     * @throws HtmlParsingException
     */
    public function startDrawing(array $properties): void
    {
        if ($this->isDrawing()) {
            $e = new HtmlParsingException('We are already in a draw tag');
            $e->setInvalidTag('draw');
            throw $e;
        }

        $this->properties = $properties;

        // init the translate matrix : (0,0) => (x, y)
        $this->pdf->doTransform([1,0,0,1,$this->getProperty('x'),$this->getProperty('y')]);
        $this->pdf->setAlpha(1.);
    }

    public function stopDrawing(): void
    {
        $this->properties = null;

        $this->pdf->setAlpha(1.);
        $this->pdf->undoTransform();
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

    /**
     * $key x, y, w or h
     */
    public function getProperty(string $key): float
    {
        return $this->properties[$key];
    }

    /**
     * @return float[]|null matrix of the transformation, null if there is none
     */
    public function prepareTransform(string $transform): ?array
    {
        if (!$transform) {
            return null;
        }

        // sections must be like scale(...)
        if (!preg_match_all('/([a-z]+)\(([^\)]*)\)/isU', $transform, $match)) {
            return null;
        }

        $actions = [];

        $amountMatches = count($match[0]);
        for ($k=0; $k < $amountMatches; $k++) {
            $name = strtolower($match[1][$k]);

            $values = [];
            $string = trim($match[2][$k]);
            if ($string !== '') {
                $values = explode(',', $string);
            }
            foreach ($values as $key => $value) {
                $value = trim($value);
                if ($value === '') {
                    unset($values[$key]);
                    continue;
                }

                $values[$key] = $value;
            }

            // prepare the matrix, depending on the action
            switch ($name) {
                case 'scale':
                    if (!array_key_exists(0, $values)) {
                        $values[0] = 1.;
                    }

                    if (!array_key_exists(1, $values)) {
                        $values[1] = $values[0];
                    }

                    $values[0] = floatval($values[0]);
                    $values[1] = floatval($values[1]);

                    $actions[] = [$values[0],0.,0.,$values[1],0.,0.];
                    break;

                case 'translate':
                    if (!array_key_exists(0, $values)) {
                        $values[0] = 0.;
                    }

                    if (!array_key_exists(1, $values)) {
                        $values[1] = 0.;
                    }

                    $values[0] = $this->cssConverter->convertToMM($values[0], $this->getProperty('w'));
                    $values[1] = $this->cssConverter->convertToMM($values[1], $this->getProperty('h'));

                    $actions[] = [1.,0.,0.,1.,$values[0],$values[1]];
                    break;

                case 'rotate':
                    if (!array_key_exists(0, $values)) {
                        $values[0] = 0.;
                    }
                    if (!array_key_exists(1, $values)) {
                        $values[1] = 0.;
                    }
                    if (!array_key_exists(2, $values)) {
                        $values[2] = 0.;
                    }

                    $values[0] = floatval($values[0])*M_PI/180.;
                    $values[1] = $this->cssConverter->convertToMM($values[1], $this->getProperty('w'));
                    $values[2] = $this->cssConverter->convertToMM($values[2], $this->getProperty('h'));

                    if ($values[1] || $values[2]) {
                        $actions[] = [1.,0.,0.,1.,-$values[1],-$values[2]];
                    }

                    $actions[] = [cos($values[0]),sin($values[0]),-sin($values[0]),cos($values[0]),0.,0.];

                    if ($values[1] || $values[2]) {
                        $actions[] = [1.,0.,0.,1.,$values[1],$values[2]];
                    }
                    break;

                case 'skewx':
                    if (!array_key_exists(0, $values)) {
                        $values[0] = 0.;
                    }

                    $values[0] = floatval($values[0])*M_PI/180.;

                    $actions[] = [1.,0.,tan($values[0]),1.,0.,0.];
                    break;

                case 'skewy':
                    if (!array_key_exists(0, $values)) {
                        $values[0] = 0.;
                    }

                    $values[0] = floatval($values[0])*M_PI/180.;

                    $actions[] = [1.,tan($values[0]),0.,1.,0.,0.];
                    break;

                case 'matrix':
                    if (!array_key_exists(0, $values)) {
                        $values[0] = 0.;
                    }

                    if (!array_key_exists(1, $values)) {
                        $values[1] = 0.;
                    }

                    if (!array_key_exists(2, $values)) {
                        $values[2] = 0.;
                    }

                    if (!array_key_exists(3, $values)) {
                        $values[3] = 0.;
                    }

                    if (!array_key_exists(4, $values)) {
                        $values[4] = 0.;
                    }

                    if (!array_key_exists(5, $values)) {
                        $values[5] = 0.;
                    }

                    $values[0] = floatval($values[0]);
                    $values[1] = floatval($values[1]);
                    $values[2] = floatval($values[2]);
                    $values[3] = floatval($values[3]);
                    $values[4] = $this->cssConverter->convertToMM($values[4], $this->getProperty('w'));
                    $values[5] = $this->cssConverter->convertToMM($values[5], $this->getProperty('h'));

                    $actions[] = $values;
                    break;
            }
        }

        if (!$actions) {
            return null;
        }

        $m = $actions[0];
        unset($actions[0]);

        // foreach matrix => multiply to the last matrix
        foreach ($actions as $n) {
            $m = [
                $m[0]*$n[0]+$m[2]*$n[1],
                $m[1]*$n[0]+$m[3]*$n[1],
                $m[0]*$n[2]+$m[2]*$n[3],
                $m[1]*$n[2]+$m[3]*$n[3],
                $m[0]*$n[4]+$m[2]*$n[5]+$m[4],
                $m[1]*$n[4]+$m[3]*$n[5]+$m[5]
            ];
        }

        return $m;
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
        $value = $this->parsingCss->value;
        $this->parsingCss->load();

        $isAbsolute = ($value['position'] === 'absolute');
        if (($value['display'] !== 'inline') && !$isAbsolute) {
            return false;
        }

        // an absolute tag is not on the line
        if (!$isAbsolute && !$this->layout->addInlineTag((float) $value['width'], (float) $value['margin']['l'])) {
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
        $width = $this->parsingCss->value['width'];
        $height = $this->parsingCss->value['height'];
        $isInFlow = !$this->parsingCss->value['position'];
        $isInline = ($this->parsingCss->value['display'] === 'inline');
        $isNewLine = false;

        if (!$this->layout->maxH && !$isInline && ($this->parsingCss->value['position'] !== 'absolute')) {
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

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
use Spipu\Html2Pdf\Exception\BlockException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Model\ContentSize;
use Spipu\Html2Pdf\Model\HtmlContent;
use Spipu\Html2Pdf\Model\Node;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the div, and all the tags that are displayed like a div
 */
class BlockRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private HtmlContent $htmlContent;
    private Layout $layout;
    private RectangleRenderer $rectangleRenderer;
    private ?DebugInterface $debug = null;

    /**
     * State of the line that contains each opened block, to continue it after the block
     *
     * @var array<int, array{wordSpacing: float, finalSpacePosition: int|null}>
     */
    private array $savedLines = [];

    /**
     * Used area of the document before each opened block with a hidden overflow
     *
     * @var array<int, array{maxX: float, maxY: float, maxH: float, isInOverflow: bool}>
     */
    private array $savedAreas = [];

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        HtmlContent $htmlContent,
        Layout $layout,
        RectangleRenderer $rectangleRenderer
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->htmlContent = $htmlContent;
        $this->layout = $layout;
        $this->rectangleRenderer = $rectangleRenderer;
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->debug = $debug;
    }

    /**
     * @param array $properties attributes of the tag
     * @param string $tagName name of the tag displayed as a block
     *
     * @throws BlockException if the block does not fit on a page
     */
    public function open(array $properties, string $tagName = 'div'): bool
    {
        $this->parsingCss->save();
        $this->parsingCss->analyse($tagName, $properties);
        $this->parsingCss->fontSet();

        // only the line is measured: an inline block is one of its elements, the other ones end it, except the absolute ones
        if ($this->layout->isForOneLine && !$this->isInline()) {
            $isAbsolute = ($this->parsingCss->style['position'] === 'absolute');
            $this->cancelOpen();
            if ($isAbsolute) {
                // it is not on the line
                $this->htmlContent->moveToClosingTag();
            }

            return $isAbsolute;
        }

        $this->addDebugStep($tagName, true);

        // corrections calculated by openFieldset
        $this->parsingCss->style['margin']['t'] += $properties['#moveTop'] ?? 0;
        $this->parsingCss->style['margin']['l'] += $properties['#moveLeft'] ?? 0;
        $this->parsingCss->style['margin']['b'] += $properties['#moveDown'] ?? 0;

        $contentWidth = 0.;
        $contentHeight = 0.;
        $nbPages = 1;
        $nodes = $this->htmlContent->getLevel($this->htmlContent->position);
        if (count($nodes) > 0) {
            $size = $this->measureContent($nodes);
            $contentWidth = $size->width;
            $contentHeight = $size->height;
            $nbPages = $size->nbPages;
        }

        $margins = $this->getInnerMargins();
        $width = $contentWidth + ($margins['l'] + $margins['r'] + 0.001);
        $height = $contentHeight + ($margins['t'] + $margins['b'] + 0.001);

        $overflow = ($this->parsingCss->style['overflow'] === 'hidden');
        $overflowWidth = null;
        if ($overflow) {
            $overflowWidth = max($width, $this->parsingCss->style['width']);
        }
        if (!$overflow) {
            $this->parsingCss->style['width'] = max($width, $this->parsingCss->style['width']);
            $this->parsingCss->style['height'] = max($height, $this->parsingCss->style['height']);
        }

        // a quarter turn swaps the width and the height of the block on the page. Its content is written before the rotation
        $width = $this->parsingCss->style['width'];
        $height = $this->parsingCss->style['height'];
        if ($this->isQuarterTurn()) {
            [$width, $height] = [$height, $width];
        }

        if ($this->layout->isForOneLine) {
            return $this->addBlockToLine($width);
        }

        // the content that is not displayed can be higher than the page
        $this->checkHeight($tagName, (float) $height, ($overflow ? 1 : $nbPages));

        if ($overflow) {
            $this->startOverflow();
        }

        $this->moveToBlock($properties, $tagName, $width, $height);
        $this->savedLines[] = [
            'wordSpacing'        => $this->pdf->getWordSpacing(),
            'finalSpacePosition' => $this->layout->finalSpacePosition,
        ];
        $this->startRotation($width, $height);
        $this->drawBackground();

        if ($overflow) {
            $this->rectangleRenderer->startInnerClipping(
                $this->parsingCss->style['border'],
                $this->parsingCss->style['x'],
                $this->parsingCss->style['y'],
                (float) $this->parsingCss->style['width'],
                (float) $this->parsingCss->style['height'],
                $margins
            );
        }

        $this->parsingCss->style['width'] -= $margins['l'] + $margins['r'];
        $this->parsingCss->style['height'] -= $margins['t'] + $margins['b'];

        $areaWidth = $this->parsingCss->style['width'];
        if ($overflow) {
            $areaWidth = $overflowWidth - ($margins['l'] + $margins['r']);
            $this->parsingCss->style['x'] += $this->getOverflowCorrection($contentWidth);
        }

        $posX = $this->parsingCss->style['x'] + $margins['l'];
        $posY = $this->parsingCss->style['y'] + $margins['t'] + $this->getVerticalCorrection($contentHeight);

        $this->layout->saveMargins($posX, 0., $this->pdf->getW() - $posX - $areaWidth);
        $this->pdf->SetXY($posX, $posY);
        $this->layout->startLine();

        return true;
    }

    /**
     * Open a fieldset: the legend, if there is one, is displayed on its top border
     *
     * @author Pavel Kochman
     */
    public function openFieldset(array $properties): bool
    {
        $this->parsingCss->save();
        $this->parsingCss->analyse('fieldset', $properties);

        $position = $this->findLegend();
        if ($position !== null) {
            $height = $this->layout->measure($this->getLegendNodes($position))->height;

            $style = $this->parsingCss->style;
            $move = $style['padding']['t'] + $style['border']['t']['width'] + 0.03;

            $properties['#moveTop'] = $height / 2;

            // the measure of a line shares the nodes of its document: it must not change them
            $legend = $this->htmlContent->nodes[$position];
            if ($this->layout->isForOneLine) {
                $legend = clone $legend;
                $this->htmlContent->nodes[$position] = $legend;
            }
            $legend->setParam('#moveTop', - ($height / 2 + $move));
            $legend->setParam('#moveLeft', 2 - $style['border']['l']['width'] - $style['padding']['l']);
            $legend->setParam('#moveDown', $move);
        }

        $this->parsingCss->load();

        return $this->open($properties, 'fieldset');
    }

    public function close(string $tagName = 'div'): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        if ($this->parsingCss->style['overflow'] === 'hidden') {
            $this->stopOverflow();
        }

        if ($this->parsingCss->style['rotate']) {
            $this->pdf->stopTransform();
        }

        $this->moveAfterBlock();

        $isAbsolute = ($this->parsingCss->style['position'] === 'absolute');
        $newLineAfter = (($this->parsingCss->style['display'] !== 'inline') && !$isAbsolute);
        $newPageAfter = ($this->parsingCss->style['page-break-after'] === 'always');

        $this->parsingCss->load();
        $this->parsingCss->fontSet();
        $this->layout->loadMargins();

        // the line continues after the block, with its own spacing
        $line = array_pop($this->savedLines);
        if (!$newLineAfter) {
            $this->layout->finalSpacePosition = $line['finalSpacePosition'];
            if ($line['wordSpacing'] !== $this->pdf->getWordSpacing()) {
                $this->pdf->setWordSpacing($line['wordSpacing']);
            }
        }

        if ($newPageAfter) {
            $this->layout->newPage();
        }
        if ($newLineAfter && !$newPageAfter) {
            $this->layout->finishLine();
        }

        $this->addDebugStep($tagName, false);

        return true;
    }

    /**
     * Open a preformatted text: a block on its own line, with a fixed width font
     */
    public function openPre(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        // default font, the CSS of the tag can change it
        $this->parsingCss->save();
        $this->parsingCss->style['font-family'] = 'courier';

        return $this->open($properties, 'pre');
    }

    public function closePre(): bool
    {
        if (!$this->close('pre')) {
            return false;
        }

        $this->layout->finishLine();
        $this->parsingCss->load();
        $this->parsingCss->fontSet();

        return true;
    }

    /**
     * Border and padding of the block
     */
    private function getInnerMargins(): array
    {
        $margins = [];
        foreach (['l', 'r', 't', 'b'] as $side) {
            $margins[$side] = $this->parsingCss->style['border'][$side]['width'] + $this->parsingCss->style['padding'][$side] + 0.03;
        }

        return $margins;
    }

    private function isQuarterTurn(): bool
    {
        return in_array($this->parsingCss->style['rotate'], [90, 270], true);
    }

    private function startOverflow(): void
    {
        $this->savedAreas[] = [
            'maxX'         => $this->layout->maxX,
            'maxY'         => $this->layout->maxY,
            'maxH'         => $this->layout->maxH,
            'isInOverflow' => $this->layout->isInOverflow,
        ];
        $this->layout->isInOverflow = true;
    }

    private function stopOverflow(): void
    {
        $area = array_pop($this->savedAreas);
        $this->layout->maxX = $area['maxX'];
        $this->layout->maxY = $area['maxY'];
        $this->layout->maxH = $area['maxH'];
        $this->layout->isInOverflow = $area['isInOverflow'];
        $this->pdf->clippingPathStop();
    }

    /**
     * Move to the position of the block, on a new line or on a new page if it does not fit
     */
    private function moveToBlock(array $properties, string $tagName, ?float $width, ?float $height): void
    {
        if ($this->parsingCss->style['page-break-before'] === 'always') {
            $this->layout->newPage();
        }

        $startsLine = $this->startsLine($tagName);
        if ($startsLine) {
            if ($this->layout->maxH) {
                $this->layout->finishPreviousLine();
            }
            $this->layout->moveToLineStart();
        }

        $endX = round($this->pdf->GetX() + $width, 6);
        $endY = round($this->pdf->GetY() + $height, 6);
        $width = round((float) $width, 6);
        $height = round((float) $height, 6);

        $maxWidth = round($this->layout->getAvailableWidth(), 6);
        $maxHeight = round($this->pdf->getH() - $this->pdf->gettMargin() - $this->pdf->getbMargin(), 6);
        $maxX = round($this->layout->getLineEnd($this->pdf->getW() - $this->pdf->getrMargin()), 6);
        $maxY = round($this->pdf->getH() - $this->pdf->getbMargin(), 6);

        $isInFlow = !$this->parsingCss->style['position'];
        $isNewLine = false;
        if ($isInFlow) {
            if (($width < $maxWidth) && ($endX >= $maxX)) {
                $this->layout->finishPreviousLine();
                $isNewLine = true;
            }

            $samePage = str_contains($properties['class'] ?? '', 'html2pdf-same-page');
            if (($height < $maxHeight) && ($endY >= $maxY) && !$this->layout->isInOverflow && !$samePage) {
                $this->layout->newPage();
                $isNewLine = true;
            }
        }

        if ($isNewLine && $this->isInline()) {
            $this->layout->startLineWithCurrentTag();
        }

        if ($startsLine) {
            $this->layout->moveToLineStart();
        }

        $this->layout->centerElement($width);
        $this->parsingCss->setPosition();

        if (!$isInFlow) {
            $this->layout->saveMax();
            $this->layout->resetMax();
        }
    }

    /**
     * A block starts a new line, except if it is displayed inline or if it has an absolute position.
     * A legend after a text stays on the first line: it is displayed on the top border of its fieldset
     */
    private function startsLine(string $tagName): bool
    {
        if ($this->isInline() || ($this->parsingCss->style['position'] === 'absolute')) {
            return false;
        }

        return ($tagName !== 'legend') || !$this->layout->maxH;
    }

    private function isInline(): bool
    {
        return ($this->parsingCss->style['display'] === 'inline') && ($this->parsingCss->style['position'] !== 'absolute');
    }

    /**
     * Only the line is measured: the block is one of its elements, without its content
     *
     * @return bool false if the block ends the line
     */
    private function addBlockToLine(?float $width): bool
    {
        $margin = $this->parsingCss->style['margin'];
        $this->cancelOpen();

        if (!$this->layout->addInlineTag((float) $width, $margin['l'] + $margin['r'])) {
            return false;
        }

        $this->htmlContent->moveToClosingTag();

        return true;
    }

    /**
     * A block can not be split on several pages
     *
     * @throws BlockException
     */
    private function checkHeight(string $tagName, float $height, int $nbPages): void
    {
        $maxHeight = $this->pdf->getH() - $this->layout->marginTop - $this->layout->marginBottom;
        if (($nbPages > 1) || (round($height, 6) > round($maxHeight, 6))) {
            throw new BlockException('The content of the '.strtoupper($tagName).' tag does not fit on only one page');
        }
    }

    /**
     * Measure the content of the current block
     */
    private function measureContent(array $nodes): ContentSize
    {
        $margins = $this->getInnerMargins();
        $width = $this->parsingCss->style['width'] - $margins['l'] - $margins['r'];
        if ($width <= 0.) {
            return $this->layout->measure($nodes);
        }

        // like when the content is drawn: its widths in percent do not include the padding and the borders of the block
        $this->parsingCss->save();
        $this->parsingCss->style['width'] = $width;
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $this->parsingCss->style['padding'][$side] = 0.;
            $this->parsingCss->style['border'][$side]['width'] = 0.;
        }
        $size = $this->layout->measure($nodes);
        $this->parsingCss->load();

        return $size;
    }

    private function cancelOpen(): void
    {
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
    }

    /**
     * Move after the block, and add it to the used area
     */
    private function moveAfterBlock(): void
    {
        $style = $this->parsingCss->style;
        if ($style['position'] === 'absolute') {
            $this->pdf->SetXY($style['xc'], $style['yc']);
            $this->layout->loadMax();
            return;
        }

        $margins = $this->getInnerMargins();
        $width = $style['width'] + $margins['l'] + $margins['r'] + $style['margin']['r'];
        $height = $style['height'] + $margins['t'] + $margins['b'] + $style['margin']['b'];
        if ($this->isQuarterTurn()) {
            [$width, $height] = [$height, $width];
        }

        $this->pdf->SetXY($style['x'] + $width, $style['y']);
        $this->layout->addArea($style['x'], $style['y'], $width, $height);
    }

    private function startRotation(?float $width, ?float $height): void
    {
        $angle = $this->parsingCss->style['rotate'];
        if (!$angle) {
            return;
        }

        $moveX = 0.;
        $moveY = 0.;
        switch ($angle) {
            case 90:
                $moveX = -$height;
                break;

            case 180:
                $moveX = -$width;
                $moveY = -$height;
                break;

            case 270:
                $moveY = -$width;
                break;
        }

        $this->pdf->startTransform();
        $this->pdf->setRotation($angle);
        $this->pdf->setTranslate($moveX, $moveY);
    }

    private function drawBackground(): void
    {
        $style = $this->parsingCss->style;
        if ($style['height'] === null) {
            return;
        }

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

    /**
     * Horizontal correction when the content is larger than a block with a hidden overflow
     */
    private function getOverflowCorrection(float $contentWidth): float
    {
        if ($this->layout->isMeasuring()) {
            return 0.;
        }

        $correction = 0.;
        switch ($this->parsingCss->style['text-align']) {
            case 'right':
                $correction = $this->parsingCss->style['width'] - $contentWidth;
                break;

            case 'center':
                $correction = ($this->parsingCss->style['width'] - $contentWidth) * 0.5;
                break;
        }

        return min(0., $correction);
    }

    private function getVerticalCorrection(float $contentHeight): float
    {
        if ($this->layout->isMeasuring()) {
            return 0.;
        }

        switch ($this->parsingCss->style['vertical-align']) {
            case 'bottom':
                return $this->parsingCss->style['height'] - $contentHeight;

            case 'middle':
                return ($this->parsingCss->style['height'] - $contentHeight) * 0.5;
        }

        return 0.;
    }

    /**
     * Find the position of the legend of the current fieldset, null if there is none
     */
    private function findLegend(): ?int
    {
        $nbNodes = count($this->htmlContent->nodes);
        for ($position = $this->htmlContent->position + 1; $position < $nbNodes; $position++) {
            $node = $this->htmlContent->nodes[$position];
            if ($node->getName() === 'fieldset') {
                return null;
            }
            if (($node->getName() === 'legend') && !$node->isClose()) {
                return $position;
            }
        }

        return null;
    }

    /**
     * Get the nodes to execute to measure a legend, until its end
     *
     * @return Node[]
     */
    private function getLegendNodes(int $position): array
    {
        $nodes = [];
        foreach ($this->htmlContent->getLevel($position - 1) as $node) {
            $nodes[] = $node;
            if (($node->getName() === 'legend') && $node->isClose()) {
                break;
            }
        }

        return $nodes;
    }

    private function addDebugStep(string $tagName, bool $level): void
    {
        if ($this->debug !== null) {
            $this->debug->addStep(strtoupper($tagName), $level);
        }
    }
}

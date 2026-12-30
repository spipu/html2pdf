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

namespace Spipu\Html2Pdf\Layout;

use Closure;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Model\ContentSize;
use Spipu\Html2Pdf\Model\Node;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Where we are in the document, and where the next element goes: used area, margins, line breaks, page breaks,
 * and measure of a content before drawing it. Each document has its own one.
 */
class Layout
{
    // the margins of the first line of an indented paragraph are used only on this part of its height
    public const float INDENT_HEIGHT_RATIO = 0.1;

    private const float ROUNDING = 0.01; // in mm

    public bool $isTableMeasure = false;     // the cells of a table (or a list) are being measured, before drawing them
    public bool $isSubDocument = false;      // we are in a sub document, used to measure a content
    public bool $isForOneLine = false;       // we are in a sub document, used to measure the next line only: the tags that end the line return false
    public bool $isInOverflow = false;
    public bool $isInFooter = false;
    public bool $isNewPageNeeded = false;    // the space after a block did not fit: the next element starts a new page
    public bool $isAfterFloat = false;       // we are just after a float

    // position in the code of the text that ends the current line with a space: like in HTML, this space is not drawn
    public ?int $finalSpacePosition = null;

    // used when only a line is measured, to justify it
    public bool $isLineFull = false;         // the next tag does not fit on the line
    public int $nbSpacings = 0;              // number of spaces on the line
    public int $nbFinalSpacings = 0;         // number of these spaces that are at the end of the line

    /**
     * Left and right margins of the current paragraph
     *
     * @var array{0: float, 1: float}|null
     */
    public ?array $paragraphMargins = null;

    public ?string $previousClosedTag = null; // name of the previous tag, if it was a closing one

    public float $maxX = 0.;     // maximum X of the current zone
    public float $maxY = 0.;     // maximum Y of the current zone
    public int $maxE = 0;        // number of elements in the current zone
    public float $maxH = 0.;     // maximum height of the line in the current zone
    public float $currentH = 0.; // height of the current line

    // a line with form fields is aligned on a baseline, like in HTML: height above and below it, 0 without fields
    public float $maxAscent = 0.;
    public float $maxDescent = 0.;
    public float $currentAscent = 0.;

    public float $defaultLeft = 0.;
    public float $defaultTop = 0.;
    public float $defaultRight = 0.;
    public float $defaultBottom = 0.;

    public float $marginLeft = 0.; // margins of the current page
    public float $marginTop = 0.;
    public float $marginRight = 0.;
    public float $marginBottom = 0.;

    /**
     * Min and max X of the current page, changed by the floats, for each Y (see getMarginKey)
     *
     * @var array<int, array{0: float, 1: float}>
     */
    public array $pageMargins = [];

    private array $savedMax = [];
    private array $savedMargins = [];

    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private Closure $newPage;
    private Closure $startLine;
    private Closure $measure;
    private Closure $execute;

    /**
     * Link the layout to its document
     *
     * @param TcpdfProxy $pdf PDF of the document
     * @param ParsingCss $parsingCss styles of the document
     * @param Closure $newPage function (?int $curr): void, creates a new page, with its background, header and footer
     * @param Closure $startLine function (?int $curr, bool $fromCurrentTag): void, moves to the start of the line, depending on the text-align
     * @param Closure $measure function (Node[] $nodes): ContentSize, measures a content, without drawing it
     * @param Closure $execute function (Node[] $nodes): void, draws a content, outside the current parsing
     */
    public function init(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        Closure $newPage,
        Closure $startLine,
        Closure $measure,
        Closure $execute
    ): void {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->newPage = $newPage;
        $this->startLine = $startLine;
        $this->measure = $measure;
        $this->execute = $execute;
    }

    /**
     * We are measuring a content: nothing must be drawn
     */
    public function isMeasuring(): bool
    {
        return ($this->isTableMeasure || $this->isSubDocument);
    }

    public function newPage(?int $curr = null): void
    {
        ($this->newPage)($curr);
    }

    /**
     * create a new page if an element does not fit on the current one, and if it fits on an empty one
     *
     * @return bool true if a new page is created
     */
    public function newPageIfNeeded(float $height): bool
    {
        $maxHeight = $this->pdf->getH() - $this->pdf->gettMargin() - $this->pdf->getbMargin();
        $maxY = $this->pdf->getH() - $this->pdf->getbMargin();

        if (($height < $maxHeight) && ($this->pdf->GetY() + $height >= $maxY)) {
            $this->newPage();

            return true;
        }

        return false;
    }

    public function startLine(?int $curr = null): void
    {
        ($this->startLine)($curr);
    }

    /**
     * Move to the start of the line for an inline tag that did not fit on the previous one: it is the first element of this line.
     * The line depends on the style of the parent of the tag
     */
    public function startLineWithCurrentTag(): void
    {
        $this->executeWithParentStyle(function (): void {
            ($this->startLine)(null, true);
        });
    }

    /**
     * Finish the line before the current tag, once its style is read: the height of this line depends on the style of its parent
     */
    public function finishPreviousLine(): void
    {
        $this->executeWithParentStyle(function (): void {
            $this->finishLine();
        });
    }

    private function executeWithParentStyle(Closure $action): void
    {
        $style = $this->parsingCss->style;
        $this->parsingCss->load();
        $this->parsingCss->fontSet();

        $action();

        $this->parsingCss->save();
        $this->parsingCss->style = $style;
        $this->parsingCss->fontSet();
    }

    /**
     * @param Node[] $nodes nodes to execute
     */
    public function measure(array $nodes): ContentSize
    {
        return ($this->measure)($nodes);
    }

    /**
     * @param Node[] $nodes nodes to execute
     */
    public function execute(array $nodes): void
    {
        ($this->execute)($nodes);
    }

    public function resetMax(): void
    {
        $this->maxX = 0.;
        $this->maxY = 0.;
        $this->maxH = 0.;
        $this->maxE = 0;
        $this->maxAscent = 0.;
        $this->maxDescent = 0.;
    }

    /**
     * add an element to the used area
     */
    public function addArea(float $posX, float $posY, float $width, float $height): void
    {
        $this->maxX = max($this->maxX, $posX + $width);
        $this->maxY = max($this->maxY, $posY + $height);
        $this->maxH = max($this->maxH, $height);
    }

    /**
     * add an element to the current line
     */
    public function addElement(float $posX, float $posY, float $width, float $height): void
    {
        $this->addArea($posX, $posY, $width, $height);
        $this->maxE++;
        $this->nbFinalSpacings = 0;
    }

    /**
     * Add an element aligned on the baseline of the text of the line, like a form field.
     * The text of the line is written 80% above the baseline, see getElementY
     *
     * @param float $posX horizontal position, in mm
     * @param float $posY vertical position, in mm
     * @param float $width width, in mm
     * @param float $height height, in mm
     * @param float $ascent height of the element above the baseline, in mm
     */
    public function addAlignedElement(float $posX, float $posY, float $width, float $height, float $ascent): void
    {
        $lineHeight = $this->parsingCss->getLineHeight();
        $this->maxAscent = max($this->maxAscent, $ascent, 0.8 * $lineHeight);
        $this->maxDescent = max($this->maxDescent, $height - $ascent, 0.2 * $lineHeight);

        $this->addElement($posX, $posY, $width, $height);
        $this->maxH = max($this->maxH, $this->maxAscent + $this->maxDescent);
    }

    /**
     * Position of an aligned element from the top of the current line, see addAlignedElement
     */
    public function getAlignedElementY(float $ascent): float
    {
        if ($this->isMeasuring() || ($this->currentAscent === 0.)) {
            return 0.;
        }

        return max(0., $this->currentAscent - $ascent);
    }

    /**
     * The last element of a justified line ends exactly on the margin: a rounding must not move it to the next line
     *
     * @param float $right position of the right margin, in mm
     */
    public function getLineEnd(float $right): float
    {
        if ($this->pdf->getWordSpacing() === 0.) {
            return $right;
        }

        return $right + self::ROUNDING;
    }

    /**
     * The start of a line depends on the text-align of the parent: it is for its texts, not for its blocks
     */
    public function moveToLineStart(): void
    {
        $this->pdf->SetX($this->getLineMargins($this->pdf->GetY())[0]);
    }

    /**
     * Add an inline tag to the line, when only this line is measured (see $isForOneLine)
     *
     * @param float $width width of the tag, in mm
     * @param float $margins left and right margins of the tag, in mm: they are not used to know if it fits on the line
     *
     * @return bool false if the tag does not fit: it ends the line
     */
    public function addInlineTag(float $width, float $margins): bool
    {
        $available = $this->pdf->getW() - $this->pdf->getrMargin() - $this->pdf->GetX();
        if (($width >= $available) && ($this->maxE > 0)) {
            $this->isLineFull = true;

            return false;
        }

        $this->pdf->SetX($this->pdf->GetX() + min($width, $available) + $margins);
        $this->maxX = max($this->maxX, $this->pdf->GetX());
        $this->maxE++;
        $this->nbFinalSpacings = 0;

        return true;
    }

    /**
     * width available between the margins
     */
    public function getAvailableWidth(): float
    {
        return $this->pdf->getW() - $this->pdf->getlMargin() - $this->pdf->getrMargin();
    }

    /**
     * center an element in its parent, if it has automatic margins.
     * An absolute element does not depend on the current position, and must not change it
     */
    public function centerElement(?float $width): void
    {
        if (!$this->parsingCss->style['margin-auto'] || ($this->parsingCss->style['position'] === 'absolute')) {
            return;
        }

        $parentWidth = ($this->parsingCss->getParentStyle()['width'] ?: $this->getAvailableWidth());
        if ($parentWidth > $width) {
            $this->pdf->SetX($this->pdf->GetX() + ($parentWidth - $width) * 0.5);
        }
    }

    /**
     * Finish the current line after a block. At the end of a page, the empty space is dropped, and the new page is
     * only created by the next element: no empty page before a new page tag, or at the end of the document
     */
    public function finishLineAfterBlock(): bool
    {
        $height = max($this->maxH, $this->parsingCss->getLineHeight());
        $isPageEnd = ($this->pdf->GetY() + $height >= $this->pdf->getH() - $this->pdf->getbMargin());
        if ($this->isMeasuring() || ($this->maxH !== 0.) || !$isPageEnd || $this->isInOverflow || $this->isInFooter) {
            return $this->finishLine();
        }

        $this->breakLine(0.);
        $this->isNewPageNeeded = true;

        return true;
    }

    /**
     * finish the current line, with the height of its elements
     */
    public function finishLine(?int $curr = null): bool
    {
        if ($this->isForOneLine) {
            return false;
        }

        $height = max($this->maxH, $this->parsingCss->getLineHeight());

        if ($this->maxH === 0.) {
            $this->maxY = max($this->maxY, $this->pdf->GetY() + $height);
        }

        $this->breakLine($height, $curr);

        return true;
    }

    /**
     * set the default margins of the page, in mm (left, top, right, bottom)
     *
     * @throws Html2PdfException if there are not 4 margins, or if a margin is not a number
     */
    public function setDefaultMargins(array $margins): void
    {
        $margins = array_values($margins);

        if (count($margins) !== 4) {
            throw new Html2PdfException('The margins must be 4 numbers, in mm (left, top, right, bottom)');
        }
        foreach ($margins as $margin) {
            if (!is_int($margin) && !is_float($margin)) {
                throw new Html2PdfException('The margins must be 4 numbers, in mm (left, top, right, bottom)');
            }
        }

        $this->defaultLeft   = (float) $margins[0];
        $this->defaultTop    = (float) $margins[1];
        $this->defaultRight  = (float) $margins[2];
        $this->defaultBottom = (float) $margins[3];
    }

    /**
     * set the real margin, using the default margins and the page margins
     */
    public function setPageMargins(array $background): void
    {
        $this->marginLeft   = $this->defaultLeft   + ($background['left'] ?? 0.);
        $this->marginRight  = $this->defaultRight  + ($background['right'] ?? 0.);
        $this->marginTop    = $this->defaultTop    + ($background['top'] ?? 0.);
        $this->marginBottom = $this->defaultBottom + ($background['bottom'] ?? 0.);

        $this->pdf->SetMargins($this->marginLeft, $this->marginTop, $this->marginRight);
        $this->pdf->SetAutoPageBreak(false, $this->marginBottom);

        // set the float Margins
        $this->pageMargins = [];
        if ($this->paragraphMargins !== null) {
            $this->pageMargins[$this->getMarginKey($this->marginTop)] = [$this->paragraphMargins[0], $this->pdf->getW()-$this->paragraphMargins[1]];
        } else {
            $this->pageMargins[$this->getMarginKey($this->marginTop)] = [$this->marginLeft, $this->pdf->getW()-$this->marginRight];
        }
    }

    /**
     * Key of $pageMargins for a position Y: a precision of 0.01 mm
     */
    public function getMarginKey(float $posY): int
    {
        return (int) round($posY * 100);
    }

    /**
     * get the Min and Max X, for Y (use the float margins)
     *
     * @return array{0: float, 1: float}
     */
    public function getLineMargins(float $y): array
    {
        $y = $this->getMarginKey($y);
        $x = [$this->pdf->getlMargin(), $this->pdf->getW()-$this->pdf->getrMargin()];

        foreach ($this->pageMargins as $mY => $mX) {
            if ($mY<=$y) {
                $x = $mX;
            }
        }

        return $x;
    }

    /**
     * Keep the float margins of the parent below the position Y, moved by the margins of the current block
     *
     * @param array<int, array{0: float, 1: float}> $parentMargins left and right limits of the lines of the parent, for each Y
     * @param float $posY vertical position, in mm
     * @param float $deltaLeft left margin of the block, in mm
     * @param float $deltaRight right margin of the block, in mm
     */
    public function followFloatMargins(array $parentMargins, float $posY, float $deltaLeft, float $deltaRight): void
    {
        $key = $this->getMarginKey($posY);
        foreach ($parentMargins as $marginY => [$xLeft, $xRight]) {
            if ($marginY > $key) {
                $this->pageMargins[$marginY] = [$xLeft + $deltaLeft, $xRight - $deltaRight];
            }
        }
        ksort($this->pageMargins);
    }

    /**
     * Next to a float, a line under it has more space. It is not the case of the first line of an indented paragraph
     */
    public function hasWiderLineBelow(float $posY): bool
    {
        $key = $this->getMarginKey($posY + $this->parsingCss->getLineHeight() * self::INDENT_HEIGHT_RATIO);
        [$left, $right] = $this->getLineMargins($posY);
        foreach ($this->pageMargins as $marginY => [$nextLeft, $nextRight]) {
            if (($marginY > $key) && ($nextRight - $nextLeft > $right - $left + self::ROUNDING)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Add margins, for a float
     *
     * @param string $float left or right
     * @param float $xLeft left side of the element, in mm
     * @param float $yTop top side of the element, in mm
     * @param float $xRight right side of the element, in mm
     * @param float $yBottom bottom side of the element, in mm
     */
    public function addFloatMargins(string $float, float $xLeft, float $yTop, float $xRight, float $yBottom): void
    {
        // get the current float margins, for top and bottom
        $oldTop    = $this->getLineMargins($yTop);
        $oldBottom = $this->getLineMargins($yBottom);

        // update the top float margin
        if ($float === 'left'  && $oldTop[0]<$xRight) {
            $oldTop[0] = $xRight;
        }
        if ($float === 'right' && $oldTop[1]>$xLeft) {
            $oldTop[1] = $xLeft;
        }

        $yTop = $this->getMarginKey($yTop);
        $yBottom = $this->getMarginKey($yBottom);

        // erase all the float margins that are smaller than the new one
        foreach ($this->pageMargins as $mY => $mX) {
            if ($mY<$yTop) {
                continue;
            }
            if ($mY>$yBottom) {
                break;
            }
            if ($float === 'left' && $this->pageMargins[$mY][0]<$xRight) {
                unset($this->pageMargins[$mY]);
            }
            if ($float === 'right' && $this->pageMargins[$mY][1]>$xLeft) {
                unset($this->pageMargins[$mY]);
            }
        }

        // save the new Top and Bottom margins
        $this->pageMargins[$yTop] = $oldTop;
        $this->pageMargins[$yBottom] = $oldBottom;

        ksort($this->pageMargins);

        $this->isAfterFloat = true;
    }

    /**
     * Save old margins (push), and set new ones
     *
     * @param float $ml left margin, in mm
     * @param float $mt top margin, in mm
     * @param float $mr right margin, in mm
     */
    public function saveMargins(float $ml, float $mt, float $mr): void
    {
        $this->savedMargins[] = [
            'l' => $this->pdf->getlMargin(),
            't' => $this->pdf->gettMargin(),
            'r' => $this->pdf->getrMargin(),
            'page' => $this->pageMargins,
            'pageNumber' => $this->pdf->getPage(),
        ];

        $this->pdf->SetMargins($ml, $mt, $mr);

        // prepare for float margins
        $this->pageMargins = [];
        $this->pageMargins[$this->getMarginKey($mt)] = [$ml, $this->pdf->getW()-$mr];
    }

    /**
     * load the last saved margins (pop)
     */
    public function loadMargins(): void
    {
        $old = array_pop($this->savedMargins);
        if ($old) {
            $ml = $old['l'];
            $mt = $old['t'];
            $mr = $old['r'];
            $mP = $old['page'];
            // the float margins of another page are not used on the current one
            if ($old['pageNumber'] !== $this->pdf->getPage()) {
                $mP = [$this->getMarginKey($this->marginTop) => [$this->marginLeft, $this->pdf->getW() - $this->marginRight]];
            }
        } else {
            $ml = $this->marginLeft;
            $mt = 0.;
            $mr = $this->marginRight;
            $mP = [$this->getMarginKey($mt) => [$ml, $this->pdf->getW()-$mr]];
        }

        $this->pdf->SetMargins($ml, $mt, $mr);
        $this->pageMargins = $mP;
    }

    /**
     * save the current max (push)
     */
    public function saveMax(): void
    {
        $this->savedMax[] = [$this->maxX, $this->maxY, $this->maxH, $this->maxE, $this->maxAscent, $this->maxDescent];
    }

    /**
     * load the last saved current max (pop)
     */
    public function loadMax(): void
    {
        $old = array_pop($this->savedMax);

        if ($old) {
            $this->maxX = $old[0];
            $this->maxY = $old[1];
            $this->maxH = $old[2];
            $this->maxE = $old[3];
            $this->maxAscent = $old[4];
            $this->maxDescent = $old[5];
        } else {
            $this->resetMax();
        }
    }

    /**
     * new line, with a specific height
     *
     * @param float $h height of the line, in mm
     * @param int|null $curr position of the first character of the new line, when a text continues on it, null in the other cases
     */
    public function newLine(float $h, ?int $curr = null): void
    {
        $this->pdf->Ln($h);
        $this->startLine($curr);
    }

    /**
     * get the position of the element on the current line, depending on its height
     */
    public function getElementY(float $h): float
    {
        if ($this->isMeasuring() || !$this->currentH || $this->currentH<$h) {
            return 0.;
        }

        if ($this->currentAscent > 0.) {
            return max(0., $this->currentAscent - 0.8 * $h);
        }

        return ($this->currentH-$h)*0.8;
    }

    /**
     * make a break line
     *
     * @param float $h height of the current line, in mm
     * @param int|null $curr position of the first character of the new line, when a text continues on it, null in the other cases
     */
    public function breakLine(float $h, ?int $curr = null): void
    {
        if ($h) {
            if (($this->pdf->GetY()+$h<$this->pdf->getH() - $this->pdf->getbMargin()) || $this->isInOverflow || $this->isInFooter) {
                $this->newLine($h, $curr);
            } else {
                $this->newPage($curr);
            }
        } else {
            $this->startLine($curr);
        }

        $this->maxH = 0.;
        $this->maxE = 0;
        $this->maxAscent = 0.;
        $this->maxDescent = 0.;
    }
}

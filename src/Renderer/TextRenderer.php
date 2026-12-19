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

use Spipu\Html2Pdf\Exception\LongSentenceException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Write the texts of the document, with their automatic line breaks and page breaks
 */
class TextRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private Layout $layout;
    private PageRenderer $pageRenderer;
    private LinkRenderer $linkRenderer;
    private int $sentenceMaxLines = 1000;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        Layout $layout,
        PageRenderer $pageRenderer,
        LinkRenderer $linkRenderer
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->layout = $layout;
        $this->pageRenderer = $pageRenderer;
        $this->linkRenderer = $linkRenderer;
    }

    public function setSentenceMaxLines(int $sentenceMaxLines): void
    {
        $this->sentenceMaxLines = $sentenceMaxLines;
    }

    /**
     * $gluedWidth width of the next texts glued to the last word, without space between them: the word and its end
     * must fit together on a line
     *
     * @return bool|null null if only the current line is measured, and if the text continues on the next one
     * @throws LongSentenceException
     */
    public function write(string $text, float $gluedWidth = 0.): ?bool
    {
        // number of characters removed at the start of the text, after a float
        $nbTrimmed = 0;
        if ($this->layout->isAfterFloat) {
            $nbTrimmed = strlen($text) - strlen(ltrim($text));
        }

        $words = $this->getWords($this->prepareText($text));
        $space = $this->pdf->GetStringWidth(' ');
        $width = array_sum(array_column($words, 'width')) + $space * (count($words) - 1);

        $position = $nbTrimmed; // position in the text of the first word that is not written
        $nbLines = 0;
        // not saved in the layout before the end: a page break in the text would forget the lines of the previous page
        $maxX = 0.;
        [$left, $right] = $this->layout->getLineMargins($this->pdf->GetY());
        $finalSpace = 0.;
        if ($this->isFinalSpaceIgnored($words)) {
            $finalSpace = $space;
        }

        // while the text does not fit on the current line, write the words that fit on it
        while ((count($words) > 0) && $this->isTooLong($words, $width + $gluedWidth - $finalSpace, $right, $space)) {
            $line = $this->extractLine($words, $space, $left, $right, $gluedWidth);
            $position += strlen($line['text']);
            $width -= $line['width'];

            if ($line['text'] !== '') {
                $cellWidth = $line['width'] + $this->getStretching($line['text']);
                $this->writeCell($line['text'], min($this->getCellWidth($cellWidth), $right - $left));
                $maxX = max($maxX, $this->pdf->GetX());
            }
            $this->layout->maxH = max($this->layout->maxH, $this->parsingCss->getLineHeight());

            if (count($words) === 0) {
                break;
            }

            // the space between the two lines is not written
            $isSpaceIgnored = ($line['nbWords'] > 0);
            if (($line['nbWords'] === 0) && ($words[0]['text'] === '')) {
                array_shift($words);
                $isSpaceIgnored = true;
            }
            if ($isSpaceIgnored) {
                $width -= $space;
                $position++;
            }

            if ($this->layout->isForOneLine) {
                $this->layout->maxE += $line['nbWords'];
                if ($line['text'] !== '') {
                    $this->layout->nbSpacings += $this->countSpaces($line['text']);
                    $this->layout->nbFinalSpacings = 0;
                }
                $this->layout->maxX = max($this->layout->maxX, $maxX);
                return null;
            }

            $this->moveToNextLine($position);

            $nbLines++;
            if ($nbLines > $this->sentenceMaxLines) {
                throw $this->createLongSentenceException($words, $right - $left, $width);
            }

            [$left, $right] = $this->layout->getLineMargins($this->pdf->GetY());
        }

        // the last words fit on the line
        if (count($words) > 0) {
            $lastText = $this->joinWords($words);
            $width += $this->getStretching($lastText);
            $this->writeCell($lastText, $this->getCellWidth($width));
            $this->layout->maxH = max($this->layout->maxH, $this->parsingCss->getLineHeight());
            $this->layout->maxE += count($words);
            $this->layout->nbSpacings += $this->countSpaces($lastText);

            // a text with only a space does not change the end of the line
            if (trim($lastText, ' ') !== '') {
                $this->layout->nbFinalSpacings = 0;
            }
            if ($finalSpace > 0.) {
                $this->layout->nbFinalSpacings++;
            }
        }

        $endX = $this->pdf->GetX();
        if ($this->layout->isForOneLine) {
            // if there is another element on the line, the space is in its position
            $endX -= $finalSpace;
        }

        $this->layout->maxX = max($this->layout->maxX, $maxX, $endX);
        $this->layout->maxY = max($this->layout->maxY, $this->pdf->GetY() + $this->getTextHeight());

        return true;
    }

    /**
     * Replace the page numbers, and change the case
     */
    private function prepareText(string $text): string
    {
        if ($this->layout->isAfterFloat) {
            $text = ltrim($text);
            $this->layout->isAfterFloat = false;
        }

        $text = str_replace('[[page_nb]]', $this->pdf->getMyAliasNbPages(), $text);
        $text = str_replace('[[page_cu]]', (string) $this->pdf->getMyNumPage($this->pageRenderer->getNumber()), $text);

        switch ($this->parsingCss->value['text-transform']) {
            case 'capitalize':
                return mb_convert_case($text, MB_CASE_TITLE, 'UTF-8');

            case 'uppercase':
                return mb_convert_case($text, MB_CASE_UPPER, 'UTF-8');

            case 'lowercase':
                return mb_convert_case($text, MB_CASE_LOWER, 'UTF-8');
        }

        return $text;
    }

    /**
     * Split a text into words, with their width
     *
     * @return array<int, array{text: string, width: float}>
     */
    private function getWords(string $text): array
    {
        $words = [];
        foreach (explode(' ', $text) as $word) {
            $words[] = ['text' => $word, 'width' => $this->pdf->GetStringWidth($word)];
        }

        return $words;
    }

    private function joinWords(array $words): string
    {
        return implode(' ', array_column($words, 'text'));
    }

    /**
     * The word spacing is applied to the non breaking spaces too: TCPDF writes them like the other ones
     */
    private function countSpaces(string $text): int
    {
        return substr_count($text, ' ') + substr_count($text, "\u{A0}");
    }

    /**
     * Width added by the word spacing to the spaces of a text, on a justified line
     */
    private function getStretching(string $text): float
    {
        return $this->pdf->getWordSpacing() * $this->countSpaces($text);
    }

    /**
     * $width width of the words, without the stretching of a justified line
     */
    private function isTooLong(array $words, float $width, float $right, float $space): bool
    {
        $posX = $this->pdf->GetX();

        // the previous text of a justified line can end after the margin, with a space and its stretching
        $end = $this->layout->getLineEnd($right);
        if ($posX >= $end + $space + $this->pdf->getWordSpacing()) {
            return false;
        }

        if ($posX + $width > $end) {
            return true;
        }

        $text = $this->joinWords($words);
        if ($this->isFinalSpaceIgnored($words)) {
            $text = rtrim($text, ' ');
        }

        return ($posX + $width + $this->getStretching($text) > $end);
    }

    /**
     * In a text on the right, centered or justified, a space at the end of a line is not used to align it: it can go over the margin.
     * It happens before an image that starts the next line
     */
    private function isFinalSpaceIgnored(array $words): bool
    {
        if (end($words)['text'] !== '') {
            return false;
        }

        // the text-align is not used to measure a line
        return $this->layout->isForOneLine || in_array($this->parsingCss->value['text-align'], ['right', 'center', 'justify'], true);
    }

    /**
     * Remove from the words the ones that fit on the current line. The last word fits only with its glued end
     *
     * @return array{text: string, width: float, nbWords: int}
     */
    private function extractLine(array &$words, float $space, float $left, float $right, float $gluedWidth): array
    {
        $posX = $this->pdf->GetX();
        $text = '';
        $width = 0.;
        $nbWords = 0;

        $end = $this->layout->getLineEnd($right);

        while (count($words) > 0) {
            $isFirst = ($nbWords === 0);
            $newWidth = ($isFirst ? $words[0]['width'] : $width + ($space + $words[0]['width']));
            $newText = $text . ($isFirst ? '' : ' ') . $words[0]['text'];
            $glued = ((count($words) === 1) ? $gluedWidth : 0.);
            if ($posX + $newWidth + $glued + $this->getStretching($newText) >= $end) {
                break;
            }

            array_shift($words);
            $text = $newText;
            $width = $newWidth;
            $nbWords++;
        }

        // a word larger than a full line is written anyway
        $glued = ((count($words) === 1) ? $gluedWidth : 0.);
        if (($nbWords === 0) && ($left + $words[0]['width'] + $glued >= $right)) {
            $word = array_shift($words);
            $text = $word['text'];
            $width = $word['width'];
            $nbWords = 1;
        }

        return ['text' => $text, 'width' => $width, 'nbWords' => $nbWords];
    }

    /**
     * The bullets of the lists are aligned on the right of their cell
     */
    private function isBullet(): bool
    {
        return ($this->parsingCss->value['text-align'] === 'li_right');
    }

    private function getCellWidth(float $textWidth): float
    {
        return ($this->isBullet() ? $this->parsingCss->value['width'] : $textWidth);
    }

    private function getTextHeight(): float
    {
        return 1.08 * $this->parsingCss->value['font-size'];
    }

    private function getCellAlign(string $text): string
    {
        if ($this->isBullet()) {
            return 'R';
        }

        // TCPDF stretches the spaces to use all the width of the cell: it is right for all the fonts, for the underline and for the link
        if ($this->getStretching($text) > 0.) {
            return 'J';
        }

        return 'L';
    }

    private function writeCell(string $text, float $width): void
    {
        $height = $this->getTextHeight();
        $posY = $this->pdf->GetY();

        // correction for the sup and sub tags, then for the small texts on a high line
        $correction = $height * $this->parsingCss->value['mini-decal'];
        $lineCorrection = $this->layout->getElementY($this->parsingCss->getLineHeight());

        $this->pdf->SetXY($this->pdf->GetX(), $posY + $correction + $lineCorrection);
        $this->pdf->Cell(
            $width,
            $height,
            $text,
            0,
            0,
            $this->getCellAlign($text),
            $this->hasBackground(),
            $this->linkRenderer->getCurrent()
        );
        $this->pdf->SetXY($this->pdf->GetX(), $posY);
    }

    /**
     * The background of the blocks is already drawn
     */
    private function hasBackground(): bool
    {
        $blocks = ['div', 'fieldset', 'legend', 'table', 'td', 'th', 'tr'];
        if (in_array($this->parsingCss->value['id_tag'], $blocks, true)) {
            return false;
        }

        $background = $this->parsingCss->value['background'];

        return (($background['color'] !== null) && ($background['image'] === null));
    }

    /**
     * $position position in the text of the first word of the next line
     */
    private function moveToNextLine(int $position): void
    {
        $this->layout->finishLine($position);

        $maxY = $this->pdf->getH() - $this->pdf->getbMargin();
        $canBreakPage = (!$this->layout->isInOverflow && !$this->layout->isInFooter);
        if ($canBreakPage && ($this->pdf->GetY() + $this->getTextHeight() >= $maxY)) {
            $this->layout->newPage($position);
        }
    }

    private function createLongSentenceException(array $words, float $boxWidth, float $width): LongSentenceException
    {
        $exception = new LongSentenceException(
            'The current sentence takes more than '.$this->sentenceMaxLines.' lines is the current box'
        );
        $exception->setSentence($this->joinWords($words));
        $exception->setWidthBox($boxWidth);
        $exception->setLength($width);

        return $exception;
    }
}

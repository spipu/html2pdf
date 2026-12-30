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

use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the headings, the paragraphs, the line breaks and the horizontal lines
 */
class ParagraphRenderer
{
    private const array HEADING_SIZES = [
        'h1' => '28px',
        'h2' => '24px',
        'h3' => '20px',
        'h4' => '16px',
        'h5' => '12px',
        'h6' => '9px',
    ];

    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private CssConverter $cssConverter;
    private Layout $layout;
    private RectangleRenderer $rectangleRenderer;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        CssConverter $cssConverter,
        Layout $layout,
        RectangleRenderer $rectangleRenderer
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->cssConverter = $cssConverter;
        $this->layout = $layout;
        $this->rectangleRenderer = $rectangleRenderer;
    }

    /**
     * @param array $properties attributes of the tag
     * @param string $tagName h1 to h6
     */
    public function openHeading(array $properties, string $tagName): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        if ($this->layout->maxH) {
            $this->layout->finishLine();
        }

        $margin = $this->cssConverter->convertToMM('16px');

        $this->parsingCss->save();
        $this->parsingCss->value['font-bold'] = true;
        $this->parsingCss->value['font-size'] = $this->cssConverter->convertFontSize(self::HEADING_SIZES[$tagName]);
        $this->parsingCss->value['margin'] = array_merge(
            $this->parsingCss->value['margin'],
            ['l' => 0, 'r' => 0, 't' => $margin, 'b' => $margin]
        );
        $this->parsingCss->analyse($tagName, $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();

        $this->layout->startLine();

        return true;
    }

    public function closeHeading(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $height = max(
            $this->layout->maxH + $this->parsingCss->value['margin']['b'],
            $this->parsingCss->getLineHeight()
        );

        $this->parsingCss->load();
        $this->parsingCss->fontSet();

        $this->layout->breakLine($height);
        $this->layout->maxY = max($this->layout->maxY, $this->pdf->GetY());

        return true;
    }

    public function openParagraph(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        if ($this->layout->maxH && !in_array($this->layout->previousClosedTag, ['p', 'ul'], true)) {
            $this->layout->finishLine();
        }

        $this->parsingCss->save();
        $this->parsingCss->analyse('p', $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();

        $margin = $this->parsingCss->value['margin'];
        $padding = $this->parsingCss->value['padding'];

        // setPosition has added the margins, but they are already in the margins of the paragraph
        $this->pdf->SetXY($this->pdf->GetX() - $margin['l'], $this->pdf->GetY() - $margin['t']);

        $parentMargins = $this->layout->pageMargins;
        $parentY = $this->pdf->GetY();
        [$parentLeft, $parentRight] = $this->layout->getLineMargins($parentY);
        $left = $parentLeft + $margin['l'] + $padding['l'];
        $right = $parentRight - $margin['r'] - $padding['r'];

        // the width of the CSS contains the padding and the border. The paragraph never goes out of its parent
        $border = $this->parsingCss->value['border'];
        $width = (float) $this->parsingCss->value['width'];
        $width -= $padding['l'] + $padding['r'] + $border['l']['width'] + $border['r']['width'];
        $freeWidth = $right - $left - $width;
        if (($width > 0) && ($freeWidth > 0)) {
            if ($this->parsingCss->value['margin-auto']) {
                $left += $freeWidth * 0.5;
            }
            $right = $left + $width;
        }

        $rightEdge = $right;
        $right = $this->pdf->getW() - $right;
        $this->layout->saveMargins($left, 0., $right);
        // without a width, the lines follow the floats of the page, below the top of the paragraph
        if ($width <= 0) {
            $this->layout->followFloatMargins($parentMargins, $parentY, $left - $parentLeft, $parentRight - $rightEdge);
        }
        $this->indentFirstLine($left, $right);

        $this->layout->breakLine((float) ($margin['t'] + $padding['t']));
        $this->layout->paragraphMargins = [$left, $right];

        return true;
    }

    public function closeParagraph(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        if ($this->layout->maxH) {
            $this->layout->finishLine();
        }

        $this->layout->paragraphMargins = null;
        $this->layout->loadMargins();

        $height = (float) ($this->parsingCss->value['margin']['b'] + $this->parsingCss->value['padding']['b']);

        $this->parsingCss->load();
        $this->parsingCss->fontSet();
        $this->layout->breakLine($height);

        return true;
    }

    public function breakLine(): bool
    {
        return $this->layout->finishLine();
    }

    public function drawLine(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $fontSize = $this->parsingCss->value['font-size'];
        $textAlign = $this->parsingCss->value['text-align'];
        $this->parsingCss->value['text-align'] = 'left';

        if ($this->layout->maxH) {
            $this->layout->finishLine();
        }
        $this->finishLineWithFontSize($fontSize * 0.5);
        $this->parsingCss->value['font-size'] = $fontSize;

        // full width by default
        $properties['#allwidth'] = true;

        $this->parsingCss->save();
        $this->parsingCss->value['height'] = $this->cssConverter->convertToMM('1mm');
        $this->parsingCss->analyse('hr', $properties);

        // the line never goes out of its parent. An invalid width is the full width
        $maxX = $this->layout->getLineMargins($this->pdf->GetY())[1];
        $width = min($this->parsingCss->value['width'] ?? $this->parsingCss->getLastWidth(), $maxX - $this->pdf->GetX());
        $this->layout->centerElement($width);
        $this->parsingCss->setPosition();
        $width = max(0., min($width, $maxX - $this->pdf->GetX()));
        $this->parsingCss->fontSet();

        // the line has at least the height of its borders
        $value = $this->parsingCss->value;
        $borderHeight = $value['border']['t']['width'] + $value['border']['b']['width'];
        $height = $value['height'] - $borderHeight;
        if ($height <= 0) {
            $height = $borderHeight;
        }

        $this->rectangleRenderer->draw(
            $this->pdf->GetX(),
            $this->pdf->GetY(),
            $width,
            $height,
            $value['border'],
            0.,
            $value['background']
        );
        $this->layout->maxH = $height;

        $this->parsingCss->load();
        $this->parsingCss->fontSet();

        $this->finishLineWithFontSize(0.);
        $this->finishLineWithFontSize($fontSize * 0.5);

        $this->parsingCss->value['font-size'] = $fontSize;
        $this->parsingCss->value['text-align'] = $textAlign;
        $this->layout->startLine();

        return true;
    }

    /**
     * The height of an empty line depends on the font size
     */
    private function finishLineWithFontSize(float $fontSize): void
    {
        $this->parsingCss->value['font-size'] = $fontSize;
        $this->layout->finishLine();
    }

    /**
     * Use a bigger left margin, only for the first line of the paragraph
     */
    private function indentFirstLine(float $left, float $right): void
    {
        $indent = $this->parsingCss->value['text-indent'];
        if ($indent <= 0) {
            return;
        }

        $maxX = $this->pdf->getW() - $right;
        $firstY = $this->pdf->GetY() + $this->parsingCss->value['margin']['t'] + $this->parsingCss->value['padding']['t'];
        $nextY = $firstY + $this->parsingCss->getLineHeight() * Layout::INDENT_HEIGHT_RATIO;

        $this->layout->pageMargins[$this->layout->getMarginKey($firstY)] = [$left + $indent, $maxX];
        $this->layout->pageMargins[$this->layout->getMarginKey($nextY)] = [$left, $maxX];
    }
}

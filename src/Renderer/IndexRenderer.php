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
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the automatic index, from the bookmarks of the document
 */
class IndexRenderer
{
    private const int LEVEL_INDENT = 8; // in mm

    private TcpdfProxy $pdf;
    private Layout $layout;

    private ?int $nextPage = null;

    public function __construct(TcpdfProxy $pdf, Layout $layout)
    {
        $this->pdf = $pdf;
        $this->layout = $layout;
    }

    /**
     * Draw the title of the index, then one line for each bookmark
     *
     * @param string $title title of the index
     * @param float $titleSize font size of the title, in pt
     * @param float $bookmarkSize font size of the bookmarks, in pt
     * @param bool $bookmarkTitle true to add a bookmark on the index itself
     * @param bool $displayPage true to display the page number of each bookmark
     * @param int|null $onPage number of the first existing page to use, null to add a page at the end of the document
     * @param string $fontName font of the title and of the bookmarks
     * @param float $marginTop space above the title, on the first page of the index, in mm
     */
    public function draw(
        string $title,
        float $titleSize,
        float $bookmarkSize,
        bool $bookmarkTitle,
        bool $displayPage,
        ?int $onPage,
        string $fontName,
        float $marginTop
    ): void {
        $currentPage = $this->pdf->getPage();

        $this->nextPage = ($onPage ?: null);
        $this->moveToNextPage();
        if ($marginTop > 0.) {
            $this->pdf->SetY($this->pdf->GetY() + $marginTop);
        }

        if ($bookmarkTitle) {
            $this->pdf->Bookmark($title, 0, -1);
        }

        $this->pdf->SetFont($fontName, '', $titleSize);
        $this->pdf->Cell(0, 5, $title, 0, 1, 'C');

        $this->pdf->SetFont($fontName, '', $bookmarkSize);
        $this->pdf->Ln(10);

        $this->drawBookmarks($this->pdf->getOutlines(), $displayPage, $fontName, $bookmarkSize);

        if ($onPage) {
            $this->pdf->setPage($currentPage);
        }
    }

    /**
     * Use the next existing page, or add a page at the end of the document
     */
    private function moveToNextPage(): void
    {
        if ($this->nextPage === null) {
            $this->layout->newPage();
            return;
        }

        $this->pdf->setPage($this->nextPage);
        $this->pdf->SetXY($this->layout->marginLeft, $this->layout->marginTop);
        $this->layout->maxH = 0.;
        $this->nextPage++;
    }

    private function drawBookmarks(array $bookmarks, bool $displayPage, string $fontName, float $fontSize): void
    {
        if (count($bookmarks) === 0) {
            return;
        }

        // the last bookmark has the biggest page number
        $lastBookmark = $bookmarks[count($bookmarks) - 1];
        $pageCellWidth = $this->pdf->GetStringWidth('p. '.$lastBookmark['p']) + 2;

        foreach ($bookmarks as $bookmark) {
            if ($this->pdf->GetY() + $this->pdf->getFontSize() >= $this->pdf->getH() - $this->pdf->getbMargin()) {
                $this->moveToNextPage();
                $this->pdf->SetFont($fontName, '', $fontSize);
            }

            $this->drawBookmark($bookmark, $displayPage, $pageCellWidth);
        }
    }

    private function drawBookmark(array $bookmark, bool $displayPage, float $pageCellWidth): void
    {
        $indent = $bookmark['l'] * self::LEVEL_INDENT;
        if ($indent > 0) {
            $this->pdf->Cell($indent);
        }

        $height = $this->pdf->getFontSize() + 2;
        $availableWidth = $this->layout->getAvailableWidth() - $pageCellWidth - $indent;
        $title = $this->cutTitle((string) $bookmark['t'], $availableWidth - 4);
        $titleWidth = $this->pdf->GetStringWidth($title) + 2;

        if (!$displayPage) {
            $this->pdf->Cell($titleWidth, $height, $title, 0, 1);
            return;
        }

        $dotsWidth = $availableWidth - $titleWidth;
        $dots = str_repeat('.', (int) ($dotsWidth / $this->pdf->GetStringWidth('.')));

        $this->pdf->Cell($titleWidth, $height, $title);
        $this->pdf->Cell($dotsWidth, $height, $dots, 0, 0, 'R');
        $this->pdf->Cell($pageCellWidth, $height, 'p. '.$bookmark['p'], 0, 1, 'R');
    }

    private function cutTitle(string $title, float $maxWidth): string
    {
        while (($title !== '') && ($this->pdf->GetStringWidth($title) >= $maxWidth)) {
            $title = mb_substr($title, 0, -1, 'UTF-8');
        }

        return $title;
    }
}

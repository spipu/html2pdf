<?php
/**
 * Html2Pdf Library - main class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf;

use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Parsing\Marker;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * One document: give it some HTML, then get the PDF.
 * A document is closed by its output: after it, all the methods throw an Html2PdfException
 */
interface Html2PdfInterface
{
    /**
     * Get the markers [[code]] replaced in the HTML
     */
    public function getMarker(): Marker;

    /**
     * Add a font
     *
     * @see TCPDF::addFont
     *
     * @param string $family font family: the name can be chosen freely, and the one of a standard family replaces its font
     * @param string $style font style, in any case: empty for regular, B for bold, I for italic, BI or IB for bold italic
     * @param string $file font definition file, by default the family and the style in lower case, without space
     */
    public function addFont(string $family, string $style = '', string $file = ''): self;

    /**
     * Get the TCPDF object used to build the document, to call the TCPDF methods directly
     */
    public function getTcpdf(): TcpdfProxy;

    /**
     * Convert some HTML. It can be called several times, with full pages each time
     *
     * @throws Html2PdfException
     */
    public function writeHTML(string $html): self;

    /**
     * Add an index of the bookmarks
     *
     * @param string $title title of the index
     * @param float $titleSize font size of the title, in pt
     * @param float $bookmarkSize font size of the bookmarks, in pt
     * @param bool $bookmarkTitle true to add a bookmark on the index itself
     * @param bool $displayPage true to display the page numbers
     * @param int|null $onPage number of the existing page to use, null to add a page at the end of the document
     * @param string|null $fontName font to use, helvetica if null
     * @param string|null $marginTop space above the title, with its unit, like 10mm
     */
    public function createIndex(
        string $title = 'Index',
        float $titleSize = 20,
        float $bookmarkSize = 15,
        bool $bookmarkTitle = true,
        bool $displayPage = true,
        ?int $onPage = null,
        ?string $fontName = null,
        ?string $marginTop = null
    ): self;

    public function getNbPages(): int;

    /**
     * Give the PDF, then close the document: its memory is released
     *
     * @see TCPDF::Output
     *
     * @param string $name name of the file, that ends with .pdf. Not used by the S destination
     * @param string $dest destination of the PDF:
     *                     I to display it in the browser,
     *                     D to download it,
     *                     F to save it on the server,
     *                     FI to save it on the server, then display it,
     *                     FD to save it on the server, then download it,
     *                     S to get its content,
     *                     E to get its content as an email attachment, in base64 (RFC 2045)
     *
     * @return string content of the PDF for the S and E destinations, else an empty string. Always empty with a debugger
     * @throws Html2PdfException
     */
    public function output(string $name = 'document.pdf', string $dest = 'I'): string;
}

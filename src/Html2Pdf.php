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

use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Document\Document;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\HtmlLexer;
use Spipu\Html2Pdf\Parsing\HtmlParser;
use Spipu\Html2Pdf\Parsing\Marker;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * One document, created by Html2PdfFactory
 */
class Html2Pdf implements Html2PdfInterface
{
    public const string VERSION = '6.0.0';

    protected const array DESTINATIONS = [
        'D',
        'E',
        'F',
        'FD',
        'FI',
        'I',
        'S',
    ];

    protected Config $config;
    protected CssConverter $cssConverter;
    protected ?DebugInterface $debug;
    protected Document $document;
    protected HtmlLexer $htmlLexer;
    protected HtmlParser $htmlParser;
    protected Marker $marker;
    protected ParsingCss $parsingCss;
    protected TcpdfProxy $pdf;

    protected bool $isClosed = false;

    public function __construct(
        Config $config,
        CssConverter $cssConverter,
        Document $document,
        HtmlLexer $htmlLexer,
        HtmlParser $htmlParser,
        Marker $marker,
        ParsingCss $parsingCss,
        TcpdfProxy $pdf,
        ?DebugInterface $debug = null
    ) {
        $this->config = $config;
        $this->cssConverter = $cssConverter;
        $this->document = $document;
        $this->htmlLexer = $htmlLexer;
        $this->htmlParser = $htmlParser;
        $this->marker = $marker;
        $this->parsingCss = $parsingCss;
        $this->pdf = $pdf;
        $this->debug = $debug;
    }

    /**
     * Two objects must not share the same document
     */
    protected function __clone(): void
    {
    }

    public function getMarker(): Marker
    {
        $this->checkNotClosed();

        return $this->marker;
    }

    public function addFont(string $family, string $style = '', string $file = ''): self
    {
        $this->checkNotClosed();

        $this->pdf->addFontFile($family, strtoupper($style), $file);

        return $this;
    }

    public function getTcpdf(): TcpdfProxy
    {
        $this->checkNotClosed();

        return $this->pdf;
    }

    public function writeHTML(string $html): self
    {
        $this->checkNotClosed();

        $html = $this->marker->replace($this->convertToUtf8($html));
        $html = $this->parsingCss->extractStyle($html);
        $this->document->execute($this->htmlParser->parse($this->htmlLexer->tokenize($html)));

        return $this;
    }

    public function createIndex(
        string $title = 'Index',
        float $titleSize = 20,
        float $bookmarkSize = 15,
        bool $bookmarkTitle = true,
        bool $displayPage = true,
        ?int $onPage = null,
        ?string $fontName = null,
        ?string $marginTop = null
    ): self {
        $this->checkNotClosed();

        $this->document->getRenderers()->getIndex()->draw(
            $this->convertToUtf8($title),
            $titleSize,
            $bookmarkSize,
            $bookmarkTitle,
            $displayPage,
            $onPage,
            $fontName ?? 'helvetica',
            (float) $this->cssConverter->convertToMM($marginTop ?? '0')
        );

        return $this;
    }

    public function getNbPages(): int
    {
        $this->checkNotClosed();

        return $this->document->getRenderers()->getPage()->getNumber();
    }

    public function output(string $name = 'document.pdf', string $dest = 'I'): string
    {
        $this->checkNotClosed();

        if ($this->debug !== null) {
            $this->debug->stop();
            $this->pdf->Close();
            $this->close();

            return '';
        }

        $dest = strtoupper($dest);
        if (!in_array($dest, self::DESTINATIONS, true)) {
            throw new Html2PdfException('The output destination mode ['.$dest.'] is invalid');
        }

        $output = $this->pdf->Output($this->getOutputName($name, $dest), $dest);
        $this->close();

        return $output;
    }

    /**
     * Verify the name of the document, and get the absolute path of the file if it is saved on the server
     *
     * @throws Html2PdfException
     */
    protected function getOutputName(string $name, string $dest): string
    {
        if ($dest === 'S') {
            return $name;
        }

        if (!str_ends_with(strtolower($name), '.pdf')) {
            throw new Html2PdfException('The output document name [' . $name . '] is not a PDF name');
        }

        if (!str_starts_with($dest, 'F')) {
            return $name;
        }

        // the stream wrappers of PHP (phar://, php://...) must not be reachable
        if (str_contains($name, '://')) {
            throw new Html2PdfException('The output document name [' . $name . '] must not contain a scheme');
        }

        $isWindowsPath = (preg_match('/^[A-Z]:\\\\/', $name) === 1);
        if ($isWindowsPath || str_starts_with($name, DIRECTORY_SEPARATOR)) {
            return $name;
        }

        return getcwd() . DIRECTORY_SEPARATOR . $name;
    }

    /**
     * Release the memory and the temporary files of the document, even if this object is still used by a variable
     */
    protected function close(): void
    {
        $this->isClosed = true;

        unset($this->document, $this->marker, $this->parsingCss, $this->pdf);
    }

    /**
     * @throws Html2PdfException
     */
    protected function checkNotClosed(): void
    {
        if ($this->isClosed) {
            throw new Html2PdfException('The document is closed by its output: create a new one');
        }
    }

    /**
     * Convert an input text. A text already in UTF-8 is not changed: its invalid characters must not be hidden
     */
    protected function convertToUtf8(string $text): string
    {
        if (in_array(strtoupper($this->config->getEncoding()), ['UTF-8', 'UTF8'], true)) {
            return $text;
        }

        return mb_convert_encoding($text, 'UTF-8', $this->config->getEncoding());
    }
}

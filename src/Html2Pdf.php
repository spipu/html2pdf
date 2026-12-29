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

use DateTimeImmutable;
use Spipu\Html2Pdf\Debug\Debug;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Document\Document;
use Spipu\Html2Pdf\Document\SubDocumentFactory;
use Spipu\Html2Pdf\Exception\AlreadyStartedException;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Extension\Core;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\HtmlLexer;
use Spipu\Html2Pdf\Parsing\HtmlParser;
use Spipu\Html2Pdf\Parsing\Marker;
use Spipu\Html2Pdf\Parsing\TagParser;
use Spipu\Html2Pdf\Parsing\TextParser;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Security\SecurityInterface;
use Spipu\Html2Pdf\Tag\TagProcessor;
use Spipu\Html2Pdf\Translation\Locale;
use ValueError;

require_once dirname(__FILE__) . '/config/tcpdf.config.php';

class Html2Pdf
{
    protected CssConverter $cssConverter;
    protected Document $document;
    protected FileLoader $fileLoader;
    protected HtmlParser $htmlParser;
    protected ImageLoader $imageLoader;
    protected HtmlLexer $lexer;
    protected Marker $marker;
    protected ParsingCss $parsingCss;
    protected TcpdfProxy $pdf;
    protected SecurityInterface $security;
    protected SubDocumentFactory $subDocumentFactory;

    protected ?DebugInterface $debug = null;

    protected string $_encoding = 'UTF-8';  // charset encoding of the input HTML, everything else is in UTF-8
    protected bool $isStarted = false; // the conversion has started: the settings can no longer be changed

    /**
     * $orientation page orientation, same as TCPDF
     * $format the format used for pages, same as TCPDF
     * $lang lang: fr, en, it...
     * $encoding charset encoding of the input HTML, converted into UTF-8
     * $margins default margins in mm (left, top, right, bottom)
     * $pdfa PDF/A version (1 or 3), null for a standard PDF
     *
     * @throws Html2PdfException
     */
    public function __construct(
        string $orientation = 'P',
        string|array $format = 'A4',
        string $lang = 'fr',
        string $encoding = 'UTF-8',
        array $margins = [5, 5, 5, 8],
        ?int $pdfa = null
    ) {
        $this->setEncoding($encoding);

        Locale::load(strtolower($lang));

        $this->security = new Security();
        $this->fileLoader = new FileLoader($this->security);
        $this->imageLoader = new ImageLoader($this->fileLoader);
        $this->marker = new Marker();
        $this->pdf = new TcpdfProxy($orientation, $format, $pdfa);
        $this->pdf->setMarker($this->marker);
        $this->setGenerationDateTime(new DateTimeImmutable());

        $this->cssConverter = new CssConverter();
        $textParser = new TextParser();

        $this->parsingCss = new ParsingCss(
            $this->pdf,
            new TagParser($textParser),
            $this->cssConverter,
            $this->fileLoader
        );
        $this->parsingCss->fontSet();

        $this->lexer = new HtmlLexer();
        $this->htmlParser = new HtmlParser($textParser);

        $this->subDocumentFactory = new SubDocumentFactory($this->cssConverter, $this->fileLoader, $this->imageLoader, $pdfa);
        $this->document = new Document(
            $this->pdf,
            $this->parsingCss,
            $this->cssConverter,
            new TagProcessor(),
            $this->fileLoader,
            $this->imageLoader,
            $this->subDocumentFactory
        );
        $this->document->getLayout()->setDefaultMargins($margins);
        $this->document->getLayout()->setPageMargins([]);
        $this->document->getRenderers()->getPage()->setFormat($format, $orientation);

        $this->addExtension(new Core\PageExtension());
        $this->addExtension(new Core\HtmlExtension());
        $this->addExtension(new Core\SvgExtension());
        $this->addExtension(new Core\FormExtension());
        $this->addExtension(new Core\BlockExtension());
        $this->addExtension(new Core\CertExtension());
        $this->addExtension(new Core\BarcodeExtension());
        $this->addExtension(new Core\ImageExtension());
        $this->addExtension(new Core\ParagraphExtension());
        $this->addExtension(new Core\TableExtension());
        $this->addExtension(new Core\ListExtension());
    }

    public function getVersionAsArray(): array
    {
        return [
            'major'     => 6,
            'minor'     => 0,
            'revision'  => 0,
        ];
    }

    public function getVersion(): string
    {
        $v = $this->getVersionAsArray();
        return $v['major'].'.'.$v['minor'].'.'.$v['revision'];
    }

    /**
     * Two objects must not share the same document
     */
    protected function __clone(): void
    {
    }

    public function setSecurityService(SecurityInterface $security): self
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->security = $security;
        $this->fileLoader->setSecurityService($security);

        return $this;
    }

    public function getSecurityService(): SecurityInterface
    {
        return $this->security;
    }

    public function setSentenceMaxLines(int $nbLines): self
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->document->getRenderers()->getText()->setSentenceMaxLines($nbLines);

        return $this;
    }

    public function getSentenceMaxLines(): int
    {
        return $this->document->getRenderers()->getText()->getSentenceMaxLines();
    }

    /**
     * Set the generation date and time of the document, used by the automatic footer, the [[date_*]] markers
     * of the HTML and the PDF metadata
     */
    public function setGenerationDateTime(DateTimeImmutable $dateTime): self
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->pdf->setGenerationDateTime($dateTime);
        $this->marker->setCurrentDate($dateTime);

        return $this;
    }

    /**
     * Get the generation date and time of the document, the creation date and time of this object by default
     */
    public function getGenerationDateTime(): DateTimeImmutable
    {
        return $this->pdf->getGenerationDateTime();
    }

    /**
     * Get the TCPDF object used to build the document, to call the TCPDF methods directly
     */
    public function getTcpdf(): TcpdfProxy
    {
        return $this->pdf;
    }

    /**
     * Get the markers [[code]] replaced in the HTML and in the automatic footer
     */
    public function getMarker(): Marker
    {
        return $this->marker;
    }

    /**
     * Add an extension
     *
     * @throws AlreadyStartedException
     */
    public function addExtension(ExtensionInterface $extension): void
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->document->getTagProcessor()->addExtension($extension);
    }

    public function getNbPages(): int
    {
        return $this->document->getRenderers()->getPage()->getNumber();
    }

    public function setModeDebug(?DebugInterface $debugObject = null): self
    {
        $this->checkNotStarted(__FUNCTION__);

        if (is_null($debugObject)) {
            $this->debug = new Debug();
        } else {
            $this->debug = $debugObject;
        }
        $this->debug->start();
        $this->document->setDebug($this->debug);

        return $this;
    }

    /**
     * Set the test of TD that can not take more than one page
     */
    public function setTestTdInOnePage(bool $mode = true): self
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->document->getRenderers()->getTable()->setTestTdInOnePage($mode);

        return $this;
    }

    /**
     * Set the test if the images exist or not
     */
    public function setTestIsImage(bool $mode = true): self
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->imageLoader->setTestIsImage($mode);

        return $this;
    }

    /**
     * Set the default font to use, if no font is specified, or if the asked font does not exist.
     * If null: Arial if no font is specified, and error if the asked font does not exist
     */
    public function setDefaultFont(?string $default = null): self
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->parsingCss->setDefaultFont($default);

        return $this;
    }

    /**
     * Set a fallback image, by its path or URL
     */
    public function setFallbackImage(?string $fallback): self
    {
        $this->checkNotStarted(__FUNCTION__);

        $this->imageLoader->setFallbackImage($fallback);

        return $this;
    }

    /**
     * add a font, see TCPDF function addFont
     *
     * @see TCPDF::addFont
     *
     * $family Font family. The name can be chosen arbitrarily. If it is a standard family name, it will override the corresponding font.
     * $style Font style. Possible values are (case insensitive):<ul><li>empty string: regular (default)</li><li>B: bold</li><li>I: italic</li><li>BI or IB: bold italic</li></ul>
     * $file The font definition file. By default, the name is built from the family and style, in lower case with no spaces.
     */
    public function addFont(string $family, string $style = '', string $file = ''): self
    {
        $this->pdf->addFontFile($family, strtoupper($style), $file);

        return $this;
    }

    /**
     * display a automatic index, from the bookmarks
     *
     * $title index title
     * $sizeTitle font size of the index title, in pt
     * $sizeBookmark font size of the index, in pt
     * $bookmarkTitle add a bookmark for the index, at his beginning
     * $displayPage display the page numbers
     * $onPage if null : at the end of the document on a new page, else on the $onPage page
     * $fontName font name to use
     * $marginTop margin top to use on the index page, with its unit, like 10mm
     */
    public function createIndex(
        string $title = 'Index',
        float $sizeTitle = 20,
        float $sizeBookmark = 15,
        bool $bookmarkTitle = true,
        bool $displayPage = true,
        ?int $onPage = null,
        ?string $fontName = null,
        ?string $marginTop = null
    ): void {
        $this->document->getRenderers()->getIndex()->draw(
            $this->convertToUtf8($title),
            $sizeTitle,
            $sizeBookmark,
            $bookmarkTitle,
            $displayPage,
            $onPage,
            $fontName ?? 'helvetica',
            (float) $this->cssConverter->convertToMM($marginTop ?? '0')
        );
    }

    /**
     * clean up the objects, if the method output can not be called because of an exception
     */
    public function clean(): self
    {
        $this->subDocumentFactory->clean();
        $this->document->getRenderers()->getTable()->clean();
        $this->fileLoader->clean();

        Locale::clean();

        return $this;
    }

    /**
     * Send the document to a given destination: string, local file or browser.
     * Name is the name of the file when saved, dest is the destination where to send the document.
     * Dest can be :
     *  I : send the file inline to the browser (default). The plug-in is used if available. The name given by name is used when one selects the "Save as" option on the link generating the PDF.
     *  D : send to the browser and force a file download with the name given by name.
     *  F : save to a local server file with the name given by name.
     *  S : return the document as a string (name is ignored).
     *  FI: equivalent to F + I option
     *  FD: equivalent to F + D option
     *  E : return the document as base64 mime multi-part email attachment (RFC 2045)
     *
     * @throws Html2PdfException
     * @return string content of the PDF, if $dest=S
     * @see    TCPDF::close
     */
    public function output(string $name = 'document.pdf', string $dest = 'I'): string
    {
        if (!is_null($this->debug)) {
            $this->debug->stop();
            $this->pdf->Close();
            return '';
        }

        $dest = strtoupper($dest);
        if (!in_array($dest, ['I', 'D', 'F', 'S', 'FI','FD', 'E'], true)) {
            throw new Html2PdfException('The output destination mode ['.$dest.'] is invalid');
        }

        if ($dest !== 'S') {
            // the name must be a PDF name
            if (strtolower(substr($name, -4)) !== '.pdf') {
                throw new Html2PdfException('The output document name [' . $name . '] is not a PDF name');
            }
        }

        // if save on server: it must be an absolute path
        if ($dest[0] === 'F') {
            // the stream wrappers of PHP (phar://, php://...) must not be reachable
            if (str_contains($name, '://')) {
                throw new Html2PdfException('The output document name [' . $name . '] must not contain a scheme');
            }
            $isWindowsPath = (preg_match('/^[A-Z]:\\\\/', $name) === 1);
            // If windows is not saving on a remote file server
            if (($name[0] !== DIRECTORY_SEPARATOR) && !$isWindowsPath) {
                $name = getcwd() . DIRECTORY_SEPARATOR . $name;
            }
        }

        $output = $this->pdf->Output($name, $dest);

        // close the pdf and clean up
        $this->clean();

        return $output;
    }

    public function writeHTML(string $html): self
    {
        $this->isStarted = true;

        $html = $this->marker->replace($this->convertToUtf8($html));
        $html = $this->parsingCss->extractStyle($html);
        $this->document->execute($this->htmlParser->parse($this->lexer->tokenize($html)));

        return $this;
    }

    /**
     * Set the charset encoding of the input HTML
     *
     * @throws Html2PdfException
     */
    protected function setEncoding(string $encoding): void
    {
        // these formats are not text encodings: converting from them can create tags that were escaped
        $refusedEncodings = [
            '7BIT',
            '8BIT',
            'BASE64',
            'BINARY',
            'HTML',
            'HTML-ENTITIES',
            'QPRINT',
            'QUOTED-PRINTABLE',
            'UTF-7',
            'UTF7',
            'UUENCODE',
        ];
        if (in_array(strtoupper($encoding), $refusedEncodings, true)) {
            throw new Html2PdfException('The encoding ['.$encoding.'] is not supported');
        }

        try {
            mb_check_encoding('', $encoding);
        } catch (ValueError $exception) {
            throw new Html2PdfException('The encoding ['.$encoding.'] is not supported');
        }

        $this->_encoding = $encoding;
    }

    /**
     * Convert an input text. A text already in UTF-8 is not changed: its invalid characters must not be hidden
     */
    protected function convertToUtf8(string $text): string
    {
        if (in_array(strtoupper($this->_encoding), ['UTF-8', 'UTF8'], true)) {
            return $text;
        }

        return mb_convert_encoding($text, 'UTF-8', $this->_encoding);
    }

    /**
     * The settings are used by the whole document: they can not be changed once a part of it is converted
     *
     * @throws AlreadyStartedException
     */
    protected function checkNotStarted(string $method): void
    {
        if ($this->isStarted) {
            throw new AlreadyStartedException('The method '.$method.'() must be called before the first call to writeHTML()');
        }
    }
}

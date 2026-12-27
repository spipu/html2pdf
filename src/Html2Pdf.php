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
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Extension\Core;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Layout\ContentSize;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\Html as ParsingHtml;
use Spipu\Html2Pdf\Parsing\HtmlLexer;
use Spipu\Html2Pdf\Parsing\HtmlParser;
use Spipu\Html2Pdf\Parsing\Marker;
use Spipu\Html2Pdf\Parsing\Node;
use Spipu\Html2Pdf\Parsing\TagParser;
use Spipu\Html2Pdf\Parsing\TextParser;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Renderer\Renderers;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Security\SecurityInterface;
use Spipu\Html2Pdf\Tag\TagProcessor;
use Spipu\Html2Pdf\Translation\Locale;
use ValueError;
use WeakReference;

require_once dirname(__FILE__) . '/config/tcpdf.config.php';

class Html2Pdf
{
    protected CssConverter $cssConverter;
    protected FileLoader $fileLoader;
    protected HtmlParser $htmlParser;
    protected ImageLoader $imageLoader;
    protected HtmlLexer $lexer;
    protected Layout $layout;
    protected Marker $marker;
    protected ParsingCss $parsingCss;
    protected ParsingHtml $parsingHtml;
    protected TcpdfProxy $pdf;
    protected SecurityInterface $security;
    protected Renderers $renderers;
    protected TagProcessor $tagProcessor;
    protected bool $testTdInOnePage = true;

    protected ?DebugInterface $debug = null;
    static protected ?Html2Pdf $_subobj = null; // cloned for each sub Html2Pdf: faster than creating one

    protected string $_lang = 'fr';       // locale of the messages
    protected string $_encoding = 'UTF-8';  // charset encoding of the input HTML, everything else is in UTF-8

    protected ?int $_pdfa = null;

    protected ?string $_defaultFont = null; // default font to use, is the asked font does not exist

    protected int $_sentenceMaxLines = 1000;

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
        $this->_lang         = strtolower($lang);
        $this->_pdfa         = $pdfa;
        $this->setEncoding($encoding);

        Locale::load($this->_lang);

        // forget the sub object of a previous document not cleaned (after an exception for example):
        // it would measure this document with the security service and the file loader of the previous one
        self::$_subobj = null;

        $this->security = new Security();
        $this->fileLoader = new FileLoader($this->security);
        $this->imageLoader = new ImageLoader($this->fileLoader);
        $this->marker = new Marker();
        $this->pdf = new TcpdfProxy($orientation, $format, $pdfa);
        $this->pdf->setMarker($this->marker);
        $this->setGenerationDateTime(new DateTimeImmutable());

        $this->cssConverter = new CssConverter();
        $textParser = new TextParser();

        $this->parsingCss = new Parsing\Css(
            $this->pdf,
            new TagParser($textParser),
            $this->cssConverter,
            $this->fileLoader
        );
        $this->parsingCss->fontSet();

        $this->setDefaultFont(null);

        $this->lexer = new HtmlLexer();
        $this->htmlParser = new HtmlParser($textParser);
        $this->parsingHtml = new ParsingHtml();

        $this->layout = new Layout();
        $this->initLayout();
        $this->tagProcessor = new TagProcessor();
        $this->initRenderers();
        $this->layout->setDefaultMargins($margins);
        $this->layout->setPageMargins([]);
        $this->renderers->getPage()->setFormat($format, $orientation);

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
     * Only used to create a sub Html2Pdf from self::$_subobj
     */
    public function __clone(): void
    {
        $this->pdf = clone $this->pdf;
        $this->parsingHtml = clone $this->parsingHtml;
        $this->parsingCss = clone $this->parsingCss;
        $this->parsingCss->setPdfParent($this->pdf);
        $this->layout = clone $this->layout;
        $this->initLayout();
        $this->tagProcessor = clone $this->tagProcessor;
        $this->initRenderers();
    }

    public function setSecurityService(SecurityInterface $security): self
    {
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
        $this->_sentenceMaxLines = $nbLines;
        $this->renderers->getText()->setSentenceMaxLines($nbLines);

        return $this;
    }

    public function getSentenceMaxLines(): int
    {
        return $this->_sentenceMaxLines;
    }

    /**
     * Set the generation date and time of the document, used by the automatic footer, the [[date_*]] markers
     * of the HTML and the PDF metadata ; to call before writeHTML()
     */
    public function setGenerationDateTime(DateTimeImmutable $dateTime): self
    {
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
     * Add an extension, before the first call to writeHTML()
     *
     * @throws Html2PdfException
     */
    public function addExtension(ExtensionInterface $extension): void
    {
        $this->tagProcessor->addExtension($extension);
    }

    public function getNbPages(): int
    {
        return $this->renderers->getPage()->getNumber();
    }

    public function setModeDebug(?DebugInterface $debugObject = null): self
    {
        if (is_null($debugObject)) {
            $this->debug = new Debug();
        } else {
            $this->debug = $debugObject;
        }
        $this->debug->start();
        $this->renderers->setDebug($this->debug);
        $this->tagProcessor->setDebug($this->debug);

        return $this;
    }

    /**
     * Set the test of TD that can not take more than one page
     */
    public function setTestTdInOnePage(bool $mode = true): self
    {
        $this->testTdInOnePage = $mode;
        $this->renderers->getTable()->setTestTdInOnePage($mode);

        return $this;
    }

    /**
     * Set the test if the images exist or not
     */
    public function setTestIsImage(bool $mode = true): self
    {
        $this->imageLoader->setTestIsImage($mode);

        return $this;
    }

    /**
     * Set the default font to use, if no font is specified, or if the asked font does not exist.
     * If null: Arial if no font is specified, and error if the asked font does not exist
     */
    public function setDefaultFont(?string $default = null): self
    {
        $this->_defaultFont = $default;
        $this->parsingCss->setDefaultFont($default);

        return $this;
    }

    /**
     * Set a fallback image, by its path or URL
     */
    public function setFallbackImage(?string $fallback): self
    {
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
        $this->renderers->getIndex()->draw(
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
        self::$_subobj = null;
        $this->renderers->getTable()->clean();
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
        $html = $this->marker->replace($this->convertToUtf8($html));
        $html = $this->parsingCss->extractStyle($html);
        $nodes = $this->htmlParser->parse($this->lexer->tokenize($html), $this->parsingHtml->getLastNode());
        $this->parsingHtml->setContent($nodes);
        $this->_makeHTMLcode();

        return $this;
    }

    public function previewHTML(string $html): void
    {
        $html = $this->marker->replace($this->convertToUtf8($html));

        $html = preg_replace('/<page([^>]*)>/isU', '<hr>Page : $1<hr><div$1>', $html);
        $html = preg_replace('/<page_header([^>]*)>/isU', '<hr>Page Header : $1<hr><div$1>', $html);
        $html = preg_replace('/<page_footer([^>]*)>/isU', '<hr>Page Footer : $1<hr><div$1>', $html);
        $html = preg_replace('/<\/page([^>]*)>/isU', '</div><hr>', $html);
        $html = preg_replace('/<\/page_header([^>]*)>/isU', '</div><hr>', $html);
        $html = preg_replace('/<\/page_footer([^>]*)>/isU', '</div><hr>', $html);

        $html = preg_replace('/<bookmark([^>]*)>/isU', '<hr>bookmark : $1<hr>', $html);
        $html = preg_replace('/<\/bookmark([^>]*)>/isU', '', $html);

        $html = preg_replace('/<barcode([^>]*)>/isU', '<hr>barcode : $1<hr>', $html);
        $html = preg_replace('/<\/barcode([^>]*)>/isU', '', $html);

        $html = preg_replace('/<qrcode([^>]*)>/isU', '<hr>qrcode : $1<hr>', $html);
        $html = preg_replace('/<\/qrcode([^>]*)>/isU', '', $html);

        echo '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html>
    <head>
        <title>HTML View</title>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" >
    </head>
    <body style="padding: 10px; font-size: 10pt;font-family:    Verdana;">
    '.$html.'
    </body>
</html>';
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
     * init a sub Html2Pdf. do not use it directly. Only the method createSubHTML must use it
     */
    public function initSubHtml(
        string|array $format,
        string $orientation,
        float $margin,
        int $page,
        array $listLevels,
        ?int $myLastPageGroup,
        int $myLastPageGroupNb
    ): void {
        $this->layout->isSubDocument = true;

        $this->parsingCss->setOnlyLeft();

        $this->renderers->getPage()->addPage($format, $orientation, null, null, ($myLastPageGroup !== null));

        $this->layout->saveMargins(0., 0., $margin);
        $this->renderers->getList()->setLevels($listLevels);

        $this->renderers->getPage()->setNumber($page);
        $this->pdf->setMyLastPageGroup($myLastPageGroup);
        $this->pdf->setMyLastPageGroupNb($myLastPageGroupNb);
        $this->pdf->SetXY(0, 0);
        $this->parsingCss->fontSet();
    }

    /**
     * calculate the start position of the next line,  depending on the text-align
     *
     * $curr position in the text of the first character of the new line, if new line in the write of a text
     * $fromCurrentTag the line starts with the current tag, and not after it
     */
    protected function _setNewPositionForNewLine(?int $curr = null, bool $fromCurrentTag = false): void
    {
        [$lx, $rx] = $this->layout->getLineMargins($this->pdf->GetY());
        $this->pdf->SetX($lx);
        $wMax = $rx-$lx;
        $this->layout->currentH = 0.;
        $this->layout->currentAscent = 0.;

        // nothing is drawn: the line can stay on the left
        if ($this->layout->isMeasuring() || $this->layout->isForOneLine) {
            $this->pdf->setWordSpacing(0.);
            return;
        }

        $sub = $this->createSubHTML();
        $sub->layout->saveMargins(0., 0., $sub->pdf->getW()-$wMax);
        $sub->layout->isForOneLine = true;
        $sub->parsingHtml->position = $this->parsingHtml->position;
        // the nodes are shared with this document: a node must be cloned before being modified
        $sub->parsingHtml->code = $this->parsingHtml->code;

        // if $curr => adapt the current position of the parsing
        if ($curr !== null && $sub->parsingHtml->code[$this->parsingHtml->position]->isText()) {
            $node = clone $sub->parsingHtml->code[$this->parsingHtml->position];
            $txt = str_replace('[[page_cu]]', (string) $sub->pdf->getMyNumPage($this->renderers->getPage()->getNumber()), $node->getParam('#txt'));
            $node->setParam('#txt', substr($txt, $curr));
            $sub->parsingHtml->code[$this->parsingHtml->position] = $node;
        } elseif (!$fromCurrentTag) {
            $sub->parsingHtml->position++;
            // the spaces at the start of the next text are not written after a float
            $sub->layout->isAfterFloat = $this->layout->isAfterFloat;
        }

        // for each element of the parsing => load the action
        $res = null;
        $amountHtmlCodes = count($sub->parsingHtml->code);
        for ($sub->parsingHtml->position; $sub->parsingHtml->position < $amountHtmlCodes; $sub->parsingHtml->position++) {
            $action = $sub->parsingHtml->code[$sub->parsingHtml->position];
            $res = $sub->_executeAction($action);
            if (!$res) {
                break;
            }
        }

        $w = $sub->layout->maxX;
        $h = $sub->layout->maxH;

        // number of spacings to justify the line, if it is not the last one: the text or the next tag continues on the next line
        $nbSpacings = 0;
        if (($res === null) || $sub->layout->isLineFull) {
            $nbSpacings = $sub->layout->nbSpacings - $sub->layout->nbFinalSpacings;
        }

        // adapt the start of the line, depending on the text-align
        if ($this->parsingCss->value['text-align'] === 'center') {
            $this->pdf->SetX(($rx+$this->pdf->GetX()-$w)*0.5-0.01);
        } elseif ($this->parsingCss->value['text-align'] === 'right') {
            $this->pdf->SetX($rx-$w-0.01);
        } else {
            $this->pdf->SetX($lx);
        }

        $this->layout->currentH = $h;
        $this->layout->currentAscent = $sub->layout->maxAscent;

        // if justify => set the word spacing
        if ($this->parsingCss->value['text-align'] === 'justify' && $nbSpacings > 0) {
            $this->pdf->setWordSpacing(($wMax - $w) / $nbSpacings);
        } else {
            $this->pdf->setWordSpacing(0.);
        }
    }

    /**
     * prepare self::$_subobj, with the settings of this object
     */
    protected function _prepareSubObj(): void
    {
        self::$_subobj = new Html2Pdf(
            $this->renderers->getPage()->getOrientation(),
            $this->renderers->getPage()->getFormat(),
            $this->_lang,
            'UTF-8',
            [$this->layout->defaultLeft,$this->layout->defaultTop,$this->layout->defaultRight,$this->layout->defaultBottom],
            $this->_pdfa
        );

        self::$_subobj->setSentenceMaxLines($this->_sentenceMaxLines);
        self::$_subobj->setTestTdInOnePage($this->testTdInOnePage);
        self::$_subobj->setDefaultFont($this->_defaultFont);
        self::$_subobj->parsingCss->css            = &$this->parsingCss->css;
        self::$_subobj->parsingCss->cssKeys        = &$this->parsingCss->cssKeys;

        foreach ($this->tagProcessor->getExtensions() as $extension) {
            self::$_subobj->addExtension($extension);
        }

        // clone font from the original PDF
        self::$_subobj->pdf->cloneFontFrom($this->pdf);

        // remove the link to the parent
        self::$_subobj->parsingCss->setPdfParent(null);

        self::$_subobj->setSecurityService($this->getSecurityService());

        // share the loaders, so that each remote file is loaded once for the whole document,
        // and that the images are tested like in the main document
        self::$_subobj->setLoaders($this->fileLoader, $this->imageLoader);
    }

    /**
     * Use the loaders of the main document
     */
    protected function setLoaders(FileLoader $fileLoader, ImageLoader $imageLoader): void
    {
        $this->fileLoader = $fileLoader;
        $this->imageLoader = $imageLoader;
        $this->parsingCss->setFileLoader($fileLoader);
        $this->renderers->setFileLoader($fileLoader);
        $this->renderers->setImageLoader($imageLoader);
    }

    /**
     * create a sub Html2Pdf, to measure a content
     */
    protected function createSubHTML(): Html2Pdf
    {
        // prepare the subObject, if never prepare before
        if (self::$_subobj === null) {
            $this->_prepareSubObj();
        }

        // calculate the width to use
        if ($this->parsingCss->value['width']) {
            $margin = $this->parsingCss->value['padding']['l'] + $this->parsingCss->value['padding']['r'];
            $margin+= $this->parsingCss->value['border']['l']['width'] + $this->parsingCss->value['border']['r']['width'];
            $margin = $this->pdf->getW() - $this->parsingCss->value['width'] + $margin;
        } else {
            $margin = $this->layout->marginLeft + $this->layout->marginRight;
        }

        // clone the sub object
        $subHtml = clone self::$_subobj;
        $subHtml->parsingCss->table = $this->parsingCss->table;
        $subHtml->parsingCss->value = $this->parsingCss->value;
        $subHtml->initSubHtml(
            $this->renderers->getPage()->getFormat(),
            $this->renderers->getPage()->getOrientation(),
            $margin,
            $this->renderers->getPage()->getNumber(),
            $this->renderers->getList()->getLevels(),
            $this->pdf->getMyLastPageGroup(),
            $this->pdf->getMyLastPageGroupNb()
        );

        return $subHtml;
    }

    /**
     * execute some actions, outside of the current parsing
     *
     * @param Node[] $codes
     */
    protected function executeCodes(array $codes): void
    {
        $oldPosition = $this->parsingHtml->position;
        $oldCode = $this->parsingHtml->code;

        $this->parsingHtml->code = $codes;
        $this->_makeHTMLcode();

        $this->parsingHtml->position = $oldPosition;
        $this->parsingHtml->code = $oldCode;
    }

    /**
     * measure a content with a sub Html2Pdf, without drawing it
     *
     * @param Node[] $codes
     */
    protected function measureContent(array $codes): ContentSize
    {
        $sub = $this->createSubHTML();
        $sub->parsingHtml->code = $codes;
        $sub->_makeHTMLcode();
        return new ContentSize($sub->layout->maxX, $sub->layout->maxY, $sub->pdf->getPage());
    }

    /**
     * create the renderers of this object, and use them to execute the tags
     */
    protected function initRenderers(): void
    {
        $this->renderers = new Renderers(
            $this->pdf,
            $this->parsingCss,
            $this->parsingHtml,
            $this->cssConverter,
            $this->layout,
            $this->fileLoader,
            $this->imageLoader
        );
        $this->renderers->setDebug($this->debug);
        $this->renderers->getTable()->setTestTdInOnePage($this->testTdInOnePage);
        $this->renderers->getText()->setSentenceMaxLines($this->_sentenceMaxLines);

        $this->tagProcessor->setDocument($this->pdf, $this->parsingCss, $this->cssConverter, $this->renderers);
        $this->tagProcessor->setDebug($this->debug);
    }

    /**
     * link the layout to this object. The reference is weak: the sub Html2Pdf must be released as soon as they are not used
     */
    protected function initLayout(): void
    {
        $self = WeakReference::create($this);

        $this->layout->init(
            $this->pdf,
            $this->parsingCss,
            static function (?int $curr) use ($self): void {
                $self->get()->renderers->getPage()->addPage(null, null, null, $curr);
            },
            static function (?int $curr, bool $fromCurrentTag = false) use ($self): void {
                $self->get()->_setNewPositionForNewLine($curr, $fromCurrentTag);
            },
            static fn (array $codes): ContentSize => $self->get()->measureContent($codes),
            static function (array $codes) use ($self): void {
                $self->get()->executeCodes($codes);
            }
        );
    }

    /**
     * execute the actions to convert the html
     */
    protected function _makeHTMLcode(): void
    {
        $amountHtmlCode = count($this->parsingHtml->code);

        for ($this->parsingHtml->position=0; $this->parsingHtml->position<$amountHtmlCode; $this->parsingHtml->position++) {
            $action = $this->parsingHtml->code[$this->parsingHtml->position];

            // if it is a opening of table / ul / ol
            if (in_array($action->getName(), ['table', 'ul', 'ol'], true) && !$action->isClose()) {
                // the tags are executed twice: to measure the cells, then to draw them
                $this->layout->isTableMeasure = true;

                $tagOpen = $action->getName();

                // save the actual pos on the parsing
                $this->parsingHtml->measurePosition = $this->parsingHtml->position;

                // foreach elements, while we are in the opened tag
                while (isset($this->parsingHtml->code[$this->parsingHtml->measurePosition]) && !($this->parsingHtml->code[$this->parsingHtml->measurePosition]->getName() === $tagOpen && $this->parsingHtml->code[$this->parsingHtml->measurePosition]->isClose())) {
                    $this->_executeAction($this->parsingHtml->code[$this->parsingHtml->measurePosition]);
                    $this->parsingHtml->measurePosition++;
                }

                // execute the closure of the tag
                if (isset($this->parsingHtml->code[$this->parsingHtml->measurePosition])) {
                    $this->_executeAction($this->parsingHtml->code[$this->parsingHtml->measurePosition]);
                }

                $this->layout->isTableMeasure = false;
            }

            $this->_executeAction($action);
        }
    }

    protected function _executeAction(Node $action): ?bool
    {
        if (!$this->renderers->getPage()->isStarted() && ($action->getName() !== 'page') && !$action->isClose()) {
            $this->layout->newPage();
        }

        if ($this->layout->isNewPageNeeded && ($action->getName() !== 'page')) {
            $this->layout->isNewPageNeeded = false;
            $this->layout->newPage();
        }

        if ($action->isText()) {
            $this->layout->previousClosedTag = null;

            $text = $action->getParam('#txt');
            $gluedWidth = 0.;
            if (($text !== '') && !str_ends_with($text, ' ') && !$action->getParam('#glued', false)) {
                $gluedCodes = $this->parsingHtml->getGluedCodes($this->parsingHtml->position);
                if ($gluedCodes !== []) {
                    $gluedWidth = $this->layout->measure($gluedCodes)->width;
                }
            }

            return $this->renderers->getText()->write($text, $gluedWidth);
        }

        $res = $this->tagProcessor->execute($action);
        $this->layout->previousClosedTag = ($action->isClose() ? strtolower($action->getName()) : null);

        return $res;
    }
}

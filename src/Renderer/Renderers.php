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
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\Html as ParsingHtml;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * All the renderers of a document. Each Html2Pdf object has its own ones: the sub objects that measure a content
 * must not change the state of the main document.
 */
class Renderers
{
    private BarcodeRenderer $barcode;
    private BlockRenderer $block;
    private CertRenderer $cert;
    private FormRenderer $form;
    private ImageRenderer $image;
    private IndexRenderer $index;
    private LinkRenderer $link;
    private ListRenderer $list;
    private PageRenderer $page;
    private ParagraphRenderer $paragraph;
    private RectangleRenderer $rectangle;
    private SvgRenderer $svg;
    private TableRenderer $table;
    private TextRenderer $text;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        ParsingHtml $parsingHtml,
        CssConverter $cssConverter,
        Layout $layout,
        FileLoader $fileLoader,
        string $encoding
    ) {
        $this->page = new PageRenderer($pdf, $parsingCss, $parsingHtml, $cssConverter, $layout, $fileLoader);
        $this->link = new LinkRenderer($pdf, $parsingCss);
        $this->text = new TextRenderer($pdf, $parsingCss, $layout, $this->page, $this->link, $encoding);
        $this->barcode = new BarcodeRenderer($pdf, $parsingCss, $layout);
        $this->image = new ImageRenderer($pdf, $parsingCss, $layout, $this->link, $fileLoader);
        $this->index = new IndexRenderer($pdf, $layout);
        $this->form = new FormRenderer($pdf, $parsingHtml, $layout);
        $this->rectangle = new RectangleRenderer($pdf, $layout, $fileLoader);
        $this->block = new BlockRenderer($pdf, $parsingCss, $parsingHtml, $layout, $this->rectangle);
        $this->paragraph = new ParagraphRenderer($pdf, $parsingCss, $cssConverter, $layout, $this->rectangle);
        $this->svg = new SvgRenderer($pdf, $parsingCss, $cssConverter, $layout, $this->rectangle);
        $this->cert = new CertRenderer($pdf, $parsingCss, $layout, $this->block, $fileLoader);
        $this->table = new TableRenderer($pdf, $parsingCss, $parsingHtml, $cssConverter, $layout, $this->rectangle);
        $this->list = new ListRenderer($parsingCss, $cssConverter, $layout, $this->table);
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->barcode->setDebug($debug);
        $this->block->setDebug($debug);
        $this->page->setDebug($debug);
        $this->svg->setDebug($debug);
        $this->table->setDebug($debug);
    }

    /**
     * Test if the images and the background images exist
     */
    public function setTestIsImage(bool $mode): void
    {
        $this->image->setTestIsImage($mode);
        $this->rectangle->setTestIsImage($mode);
    }

    public function setFileLoader(FileLoader $fileLoader): void
    {
        $this->cert->setFileLoader($fileLoader);
        $this->image->setFileLoader($fileLoader);
        $this->page->setFileLoader($fileLoader);
        $this->rectangle->setFileLoader($fileLoader);
    }

    public function getBarcode(): BarcodeRenderer
    {
        return $this->barcode;
    }

    public function getBlock(): BlockRenderer
    {
        return $this->block;
    }

    public function getCert(): CertRenderer
    {
        return $this->cert;
    }

    public function getForm(): FormRenderer
    {
        return $this->form;
    }

    public function getImage(): ImageRenderer
    {
        return $this->image;
    }

    public function getIndex(): IndexRenderer
    {
        return $this->index;
    }

    public function getLink(): LinkRenderer
    {
        return $this->link;
    }

    public function getList(): ListRenderer
    {
        return $this->list;
    }

    public function getPage(): PageRenderer
    {
        return $this->page;
    }

    public function getParagraph(): ParagraphRenderer
    {
        return $this->paragraph;
    }

    public function getRectangle(): RectangleRenderer
    {
        return $this->rectangle;
    }

    public function getSvg(): SvgRenderer
    {
        return $this->svg;
    }

    public function getTable(): TableRenderer
    {
        return $this->table;
    }

    public function getText(): TextRenderer
    {
        return $this->text;
    }
}

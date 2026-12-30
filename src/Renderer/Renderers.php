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

/**
 * All the renderers of a document. Each document has its own ones: the sub documents that measure a content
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
        BarcodeRenderer $barcode,
        BlockRenderer $block,
        CertRenderer $cert,
        FormRenderer $form,
        ImageRenderer $image,
        IndexRenderer $index,
        LinkRenderer $link,
        ListRenderer $list,
        PageRenderer $page,
        ParagraphRenderer $paragraph,
        RectangleRenderer $rectangle,
        SvgRenderer $svg,
        TableRenderer $table,
        TextRenderer $text
    ) {
        $this->barcode = $barcode;
        $this->block = $block;
        $this->cert = $cert;
        $this->form = $form;
        $this->image = $image;
        $this->index = $index;
        $this->link = $link;
        $this->list = $list;
        $this->page = $page;
        $this->paragraph = $paragraph;
        $this->rectangle = $rectangle;
        $this->svg = $svg;
        $this->table = $table;
        $this->text = $text;
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->barcode->setDebug($debug);
        $this->block->setDebug($debug);
        $this->page->setDebug($debug);
        $this->svg->setDebug($debug);
        $this->table->setDebug($debug);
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

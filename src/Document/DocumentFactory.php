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

namespace Spipu\Html2Pdf\Document;

use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Layout\TableCellSizeCalculator;
use Spipu\Html2Pdf\Model\HtmlContent;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\SvgValueParser;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\BackgroundRenderer;
use Spipu\Html2Pdf\Renderer\BarcodeRenderer;
use Spipu\Html2Pdf\Renderer\BlockRenderer;
use Spipu\Html2Pdf\Renderer\BorderCalculator;
use Spipu\Html2Pdf\Renderer\BorderRenderer;
use Spipu\Html2Pdf\Renderer\CertRenderer;
use Spipu\Html2Pdf\Renderer\FormRenderer;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Renderer\ImageRenderer;
use Spipu\Html2Pdf\Renderer\IndexRenderer;
use Spipu\Html2Pdf\Renderer\LinkRenderer;
use Spipu\Html2Pdf\Renderer\ListRenderer;
use Spipu\Html2Pdf\Renderer\PageRenderer;
use Spipu\Html2Pdf\Renderer\ParagraphRenderer;
use Spipu\Html2Pdf\Renderer\RectangleRenderer;
use Spipu\Html2Pdf\Renderer\Renderers;
use Spipu\Html2Pdf\Renderer\SvgDrawer;
use Spipu\Html2Pdf\Renderer\SvgPathDrawer;
use Spipu\Html2Pdf\Renderer\SvgRenderer;
use Spipu\Html2Pdf\Renderer\SvgTransform;
use Spipu\Html2Pdf\Renderer\TableRenderer;
use Spipu\Html2Pdf\Renderer\TextRenderer;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Tag\TagProcessor;

/**
 * Create the main document, and the sub documents used to measure a content without drawing it.
 * The services without state are shared by all these documents, the other ones are created for each document
 */
class DocumentFactory
{
    private BorderCalculator $borderCalculator;
    private CssConverter $cssConverter;
    private FileLoader $fileLoader;
    private ImageLoader $imageLoader;
    private SvgTransform $svgTransform;
    private SvgValueParser $svgValueParser;
    private TableCellSizeCalculator $tableCellSizeCalculator;

    private ?TcpdfProxy $emptyPdf = null; // cloned for each sub document: faster than creating one

    private ?int $pdfa;

    /**
     * @param BorderCalculator $borderCalculator calculation of the borders
     * @param CssConverter $cssConverter conversion of the CSS values
     * @param FileLoader $fileLoader loader of the files, with the ones already loaded
     * @param ImageLoader $imageLoader loader of the images
     * @param SvgTransform $svgTransform reading of the SVG transformations
     * @param SvgValueParser $svgValueParser reading of the SVG values
     * @param TableCellSizeCalculator $tableCellSizeCalculator calculation of the cells
     * @param int|null $pdfa PDF/A version (1 or 3), null for a standard PDF
     */
    public function __construct(
        BorderCalculator $borderCalculator,
        CssConverter $cssConverter,
        FileLoader $fileLoader,
        ImageLoader $imageLoader,
        SvgTransform $svgTransform,
        SvgValueParser $svgValueParser,
        TableCellSizeCalculator $tableCellSizeCalculator,
        ?int $pdfa
    ) {
        $this->borderCalculator = $borderCalculator;
        $this->cssConverter = $cssConverter;
        $this->fileLoader = $fileLoader;
        $this->imageLoader = $imageLoader;
        $this->svgTransform = $svgTransform;
        $this->svgValueParser = $svgValueParser;
        $this->tableCellSizeCalculator = $tableCellSizeCalculator;
        $this->pdfa = $pdfa;
    }

    public function create(TcpdfProxy $pdf, ParsingCss $parsingCss, TagProcessor $tagProcessor): Document
    {
        $htmlContent = new HtmlContent();
        $layout = new Layout();
        $renderers = $this->createRenderers($pdf, $parsingCss, $htmlContent, $layout);
        $tagProcessor->setDocument($pdf, $parsingCss, $this->cssConverter, $renderers);

        return new Document($pdf, $parsingCss, $htmlContent, $layout, $renderers, $tagProcessor, $this);
    }

    /**
     * Create a sub document with the style, the tags and the settings of its parent
     */
    public function createSubDocument(Document $parent): Document
    {
        $pdf = clone $this->getEmptyPdf($parent);
        $parsingCss = clone $parent->getParsingCss();
        $parsingCss->setPdf($pdf);

        $document = $this->create($pdf, $parsingCss, clone $parent->getTagProcessor());

        $this->copySettings($parent, $document);
        $this->startPage($parent, $document);

        return $document;
    }

    public function clean(): void
    {
        $this->emptyPdf = null;
    }

    private function createRenderers(TcpdfProxy $pdf, ParsingCss $parsingCss, HtmlContent $htmlContent, Layout $layout): Renderers
    {
        $svgDrawer = new SvgDrawer($pdf);

        $page = new PageRenderer($pdf, $parsingCss, $htmlContent, $this->cssConverter, $layout, $this->imageLoader);
        $link = new LinkRenderer($pdf, $parsingCss);
        $rectangle = new RectangleRenderer(
            $pdf,
            $layout,
            $this->borderCalculator,
            new BackgroundRenderer($pdf, $this->imageLoader),
            new BorderRenderer($pdf)
        );
        $block = new BlockRenderer($pdf, $parsingCss, $htmlContent, $layout, $rectangle);
        $table = new TableRenderer(
            $pdf,
            $parsingCss,
            $htmlContent,
            $this->cssConverter,
            $layout,
            $rectangle,
            $this->tableCellSizeCalculator
        );

        return new Renderers(
            new BarcodeRenderer($pdf, $parsingCss, $layout),
            $block,
            new CertRenderer($pdf, $parsingCss, $layout, $block, $this->fileLoader),
            new FormRenderer($pdf, $htmlContent, $layout),
            new ImageRenderer($pdf, $parsingCss, $layout, $link, $rectangle, $this->borderCalculator, $this->imageLoader),
            new IndexRenderer($pdf, $layout),
            $link,
            new ListRenderer($parsingCss, $this->cssConverter, $layout, $table),
            $page,
            new ParagraphRenderer($pdf, $parsingCss, $this->cssConverter, $layout, $rectangle),
            $rectangle,
            new SvgRenderer(
                $pdf,
                $parsingCss,
                $htmlContent,
                $layout,
                $rectangle,
                $this->borderCalculator,
                $svgDrawer,
                new SvgPathDrawer($svgDrawer),
                $this->svgTransform,
                $this->svgValueParser
            ),
            $table,
            new TextRenderer($pdf, $parsingCss, $htmlContent, $layout, $page, $link)
        );
    }

    private function getEmptyPdf(Document $parent): TcpdfProxy
    {
        if ($this->emptyPdf === null) {
            $page = $parent->getRenderers()->getPage();
            $this->emptyPdf = new TcpdfProxy($page->getOrientation(), $page->getFormat(), $this->pdfa);
            $this->emptyPdf->cloneFontFrom($parent->getPdf());
        }

        return $this->emptyPdf;
    }

    private function copySettings(Document $parent, Document $document): void
    {
        $layout = $parent->getLayout();
        $document->getLayout()->setDefaultMargins(
            [$layout->defaultLeft, $layout->defaultTop, $layout->defaultRight, $layout->defaultBottom]
        );

        $renderers = $parent->getRenderers();
        $document->getRenderers()->getList()->setLevels($renderers->getList()->getLevels());
        $document->getRenderers()->getTable()->setTestTdInOnePage($renderers->getTable()->isTestTdInOnePage());
        $document->getRenderers()->getText()->setSentenceMaxLines($renderers->getText()->getSentenceMaxLines());
    }

    /**
     * Create the page of the sub document, with the width available in its parent
     */
    private function startPage(Document $parent, Document $document): void
    {
        $document->getLayout()->isSubDocument = true;
        $document->getParsingCss()->setOnlyLeft();

        $pageGroup = $parent->getPdf()->getMyLastPageGroup();
        $parentPage = $parent->getRenderers()->getPage();
        $page = $document->getRenderers()->getPage();
        $page->addPage($parentPage->getFormat(), $parentPage->getOrientation(), null, null, ($pageGroup !== null));
        $page->setNumber($parentPage->getNumber());

        $document->getLayout()->saveMargins(0., 0., $this->getRightMargin($parent));

        $document->getPdf()->setMyLastPageGroup($pageGroup);
        $document->getPdf()->setMyLastPageGroupNb($parent->getPdf()->getMyLastPageGroupNb());
        $document->getPdf()->SetXY(0, 0);
        $document->getParsingCss()->fontSet();
    }

    /**
     * Right margin that leaves only the width available in the current tag of the parent
     */
    private function getRightMargin(Document $parent): float
    {
        $style = $parent->getParsingCss()->style;
        $margin = $style['padding']['l'] + $style['padding']['r'] + $style['border']['l']['width'] + $style['border']['r']['width'];
        if ($style['width'] > 0) {
            return $margin + $parent->getPdf()->getW() - $style['width'];
        }

        // the width is not known in a cell without width: it is negative, once the margins are removed
        return $margin + $parent->getLayout()->marginLeft + $parent->getLayout()->marginRight;
    }
}

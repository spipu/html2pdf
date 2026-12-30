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

use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Security\FileLoader;

/**
 * Create the sub documents, used to measure a content without drawing it.
 * Shared by a main document and all its sub documents
 */
class SubDocumentFactory
{
    private CssConverter $cssConverter;
    private FileLoader $fileLoader;
    private ImageLoader $imageLoader;

    private ?TcpdfProxy $emptyPdf = null; // cloned for each sub document: faster than creating one

    private ?int $pdfa;

    /**
     * @param CssConverter $cssConverter converter shared with the main document
     * @param FileLoader $fileLoader loader shared with the main document
     * @param ImageLoader $imageLoader loader shared with the main document
     * @param int|null $pdfa PDF/A version (1 or 3), null for a standard PDF
     */
    public function __construct(CssConverter $cssConverter, FileLoader $fileLoader, ImageLoader $imageLoader, ?int $pdfa)
    {
        $this->cssConverter = $cssConverter;
        $this->fileLoader = $fileLoader;
        $this->imageLoader = $imageLoader;
        $this->pdfa = $pdfa;
    }

    /**
     * Create a sub document with the style, the tags and the settings of its parent
     */
    public function create(Document $parent): Document
    {
        $pdf = clone $this->getEmptyPdf($parent);
        $parsingCss = clone $parent->getParsingCss();
        $parsingCss->setPdf($pdf);

        $document = new Document(
            $pdf,
            $parsingCss,
            $this->cssConverter,
            clone $parent->getTagProcessor(),
            $this->fileLoader,
            $this->imageLoader,
            $this
        );

        $this->copySettings($parent, $document);
        $this->startPage($parent, $document);

        return $document;
    }

    public function clean(): void
    {
        $this->emptyPdf = null;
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

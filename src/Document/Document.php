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

use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Layout\ContentSize;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\HtmlContent;
use Spipu\Html2Pdf\Parsing\Node;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Renderer\Renderers;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Tag\TagProcessor;
use WeakReference;

/**
 * Execute the nodes of an HTML content, to draw it on a PDF, or only to measure it (sub document)
 */
class Document
{
    private HtmlContent $htmlContent;
    private Layout $layout;
    private ParsingCss $parsingCss;
    private TcpdfProxy $pdf;
    private Renderers $renderers;
    private SubDocumentFactory $subDocumentFactory;
    private TagProcessor $tagProcessor;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        CssConverter $cssConverter,
        TagProcessor $tagProcessor,
        FileLoader $fileLoader,
        ImageLoader $imageLoader,
        SubDocumentFactory $subDocumentFactory
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->subDocumentFactory = $subDocumentFactory;
        $this->htmlContent = new HtmlContent();

        $this->layout = new Layout();
        $this->initLayout();

        $this->renderers = new Renderers(
            $pdf,
            $parsingCss,
            $this->htmlContent,
            $cssConverter,
            $this->layout,
            $fileLoader,
            $imageLoader
        );

        $this->tagProcessor = $tagProcessor;
        $this->tagProcessor->setDocument($pdf, $parsingCss, $cssConverter, $this->renderers);
        $this->setDebug(null);
    }

    public function getLayout(): Layout
    {
        return $this->layout;
    }

    public function getParsingCss(): ParsingCss
    {
        return $this->parsingCss;
    }

    public function getPdf(): TcpdfProxy
    {
        return $this->pdf;
    }

    public function getRenderers(): Renderers
    {
        return $this->renderers;
    }

    public function getTagProcessor(): TagProcessor
    {
        return $this->tagProcessor;
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->renderers->setDebug($debug);
        $this->tagProcessor->setDebug($debug);
    }

    /**
     * @param Node[] $nodes nodes to execute
     */
    public function execute(array $nodes): void
    {
        $this->htmlContent->nodes = $nodes;
        $nbNodes = count($nodes);

        for ($this->htmlContent->position = 0; $this->htmlContent->position < $nbNodes; $this->htmlContent->position++) {
            $node = $this->htmlContent->nodes[$this->htmlContent->position];

            // the tables and the lists are executed twice: to measure their cells, then to draw them
            if (in_array($node->getName(), ['ol', 'table', 'ul'], true) && !$node->isClose()) {
                $this->measureTable($node->getName());
            }

            $this->executeNode($node);
        }
    }

    /**
     * Link the layout to this document. The reference is weak: a sub document must be released as soon as it is not used
     */
    private function initLayout(): void
    {
        $self = WeakReference::create($this);

        $this->layout->init(
            $this->pdf,
            $this->parsingCss,
            static function (?int $curr) use ($self): void {
                $self->get()->renderers->getPage()->addPage(null, null, null, $curr);
            },
            static function (?int $curr, bool $fromCurrentTag = false) use ($self): void {
                $self->get()->startLine($curr, $fromCurrentTag);
            },
            static fn (array $nodes): ContentSize => $self->get()->measure($nodes),
            static function (array $nodes) use ($self): void {
                $self->get()->executeOutside($nodes);
            }
        );
    }

    /**
     * Execute the nodes from the current one to the end of the table or of the list, without drawing them
     */
    private function measureTable(string $tagName): void
    {
        $this->layout->isTableMeasure = true;
        $this->htmlContent->measurePosition = $this->htmlContent->position;

        while (isset($this->htmlContent->nodes[$this->htmlContent->measurePosition])) {
            $node = $this->htmlContent->nodes[$this->htmlContent->measurePosition];
            $this->executeNode($node);
            if ($node->isClose() && ($node->getName() === $tagName)) {
                break;
            }
            $this->htmlContent->measurePosition++;
        }

        $this->layout->isTableMeasure = false;
    }

    /**
     * @return bool|null used when only a line is measured: false if the node ends the line,
     * null if it is a text that continues on the next line
     */
    private function executeNode(Node $node): ?bool
    {
        $this->addPageIfNeeded($node);

        if ($node->isText()) {
            $this->layout->previousClosedTag = null;

            return $this->renderers->getText()->write($node->getParam('#txt'), $this->getGluedWidth($node));
        }

        $result = $this->tagProcessor->execute($node);

        $this->layout->previousClosedTag = null;
        if ($node->isClose()) {
            $this->layout->previousClosedTag = strtolower($node->getName());
        }

        return $result;
    }

    /**
     * The page tag creates its own page
     */
    private function addPageIfNeeded(Node $node): void
    {
        if ($node->getName() === 'page') {
            return;
        }

        if (!$this->renderers->getPage()->isStarted() && !$node->isClose()) {
            $this->layout->newPage();
        }

        if ($this->layout->isNewPageNeeded) {
            $this->layout->isNewPageNeeded = false;
            $this->layout->newPage();
        }
    }

    /**
     * Width of the texts glued to the end of a text, see TextRenderer::write()
     */
    private function getGluedWidth(Node $node): float
    {
        $text = $node->getParam('#txt');
        if (($text === '') || str_ends_with($text, ' ') || $node->getParam('#glued', false)) {
            return 0.;
        }

        $gluedNodes = $this->htmlContent->getGluedNodes($this->htmlContent->position);
        if ($gluedNodes === []) {
            return 0.;
        }

        return $this->measure($gluedNodes)->width;
    }

    /**
     * Execute some nodes outside the current content, like a header
     *
     * @param Node[] $nodes nodes to execute
     */
    private function executeOutside(array $nodes): void
    {
        $oldPosition = $this->htmlContent->position;
        $oldNodes = $this->htmlContent->nodes;

        $this->execute($nodes);

        $this->htmlContent->position = $oldPosition;
        $this->htmlContent->nodes = $oldNodes;
    }

    /**
     * Measure a content with a sub document, without drawing it
     *
     * @param Node[] $nodes nodes to execute
     */
    private function measure(array $nodes): ContentSize
    {
        $sub = $this->subDocumentFactory->create($this);
        $sub->execute($nodes);

        return new ContentSize($sub->layout->maxX, $sub->layout->maxY, $sub->pdf->getPage());
    }

    /**
     * Measure the next line, then move to its start, that depends on the text-align
     *
     * @param int|null $curr position of the first character of the new line, when a text continues on it, null in the other cases
     * @param bool $fromCurrentTag true if the line starts with the current tag, and not after it
     */
    private function startLine(?int $curr, bool $fromCurrentTag): void
    {
        [$left, $right] = $this->layout->getLineMargins($this->pdf->GetY());
        $this->pdf->SetX($left);
        $this->layout->currentH = 0.;
        $this->layout->currentAscent = 0.;
        $this->layout->finalSpacePosition = null;

        // nothing is drawn: the line can stay on the left
        if ($this->layout->isMeasuring() || $this->layout->isForOneLine) {
            $this->pdf->setWordSpacing(0.);
            return;
        }

        $line = $this->measureLine($right - $left, $curr, $fromCurrentTag);
        $this->layout->currentH = $line->maxH;
        $this->layout->currentAscent = $line->maxAscent;
        $this->layout->finalSpacePosition = $line->finalSpacePosition;

        $this->alignLine($line, $left, $right);
        $this->pdf->setWordSpacing($this->getWordSpacing($line, $right - $left));
    }

    /**
     * Execute the next nodes in a sub document, until the end of the line
     *
     * @return Layout the layout of the sub document
     */
    private function measureLine(float $width, ?int $curr, bool $fromCurrentTag): Layout
    {
        $sub = $this->subDocumentFactory->create($this);
        $sub->layout->saveMargins(0., 0., $sub->pdf->getW() - $width);
        $sub->layout->isForOneLine = true;

        // the nodes are shared with this document: a node must be cloned before being modified
        $position = $this->htmlContent->position;
        $sub->htmlContent->nodes = $this->htmlContent->nodes;
        $sub->htmlContent->position = $position;

        if (($curr !== null) && $this->htmlContent->nodes[$position]->isText()) {
            $sub->htmlContent->nodes[$position] = $this->getEndOfText($this->htmlContent->nodes[$position], $curr);
        } elseif (!$fromCurrentTag) {
            $sub->htmlContent->position++;
            // the spaces at the start of the next text are not written after a float
            $sub->layout->isAfterFloat = $this->layout->isAfterFloat;
        }

        $sub->executeLine();

        return $sub->layout;
    }

    private function getEndOfText(Node $node, int $curr): Node
    {
        $pageNumber = (string) $this->pdf->getMyNumPage($this->renderers->getPage()->getNumber());
        $text = str_replace('[[page_cu]]', $pageNumber, $node->getParam('#txt'));

        $end = clone $node;
        $end->setParam('#txt', substr($text, $curr));

        return $end;
    }

    /**
     * Execute the nodes from the current position, until one of them ends the line
     */
    private function executeLine(): void
    {
        $lastTextPosition = null;
        $nbNodes = count($this->htmlContent->nodes);
        for (; $this->htmlContent->position < $nbNodes; $this->htmlContent->position++) {
            $node = $this->htmlContent->nodes[$this->htmlContent->position];
            $result = $this->executeNode($node);
            if ($result === null) {
                $this->layout->isLineFull = true;
            }
            if (!$result) {
                break;
            }
            if ($node->isText()) {
                $lastTextPosition = $this->htmlContent->position;
            }
        }

        if ($this->layout->nbFinalSpacings > 0) {
            $this->layout->finalSpacePosition = $lastTextPosition;
        }
    }

    /**
     * @param Layout $line layout of the sub document that measured the line
     * @param float $left left limit of the line, in mm
     * @param float $right right limit of the line, in mm
     */
    private function alignLine(Layout $line, float $left, float $right): void
    {
        switch ($this->parsingCss->style['text-align']) {
            case 'center':
                $this->pdf->SetX(($left + $right - $line->maxX) * 0.5 - 0.01);
                break;

            case 'right':
                $this->pdf->SetX($right - $line->maxX - 0.01);
                break;
        }
    }

    /**
     * Space added to each space of a justified line, to use all its width. The last line of a text is not justified
     */
    private function getWordSpacing(Layout $line, float $width): float
    {
        $nbSpacings = $line->nbSpacings - $line->nbFinalSpacings;
        if (($this->parsingCss->style['text-align'] !== 'justify') || !$line->isLineFull || ($nbSpacings <= 0)) {
            return 0.;
        }

        return ($width - $line->maxX) / $nbSpacings;
    }
}

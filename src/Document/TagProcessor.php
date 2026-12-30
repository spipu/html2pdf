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
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Model\Node;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\Renderers;
use Spipu\Html2Pdf\Tag\RendererAwareInterface;
use Spipu\Html2Pdf\Tag\TagInterface;

/**
 * Find the tags given by the extensions, and execute them on the current document
 */
class TagProcessor
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private CssConverter $cssConverter;
    private Renderers $renderers;
    private ?DebugInterface $debug = null;

    /**
     * @var ExtensionInterface[]
     */
    private array $extensions = [];

    /**
     * Tags given by the extensions, by name. They can be shared by several documents: they are never executed
     *
     * @var TagInterface[]|null
     */
    private ?array $sharedTags = null;

    /**
     * Copies of these tags for the current document, by name
     *
     * @var TagInterface[]
     */
    private array $tags = [];

    /**
     * A sub document needs its own tags: a tag keeps the document that it draws, and can contain itself
     */
    public function __clone(): void
    {
        $this->tags = [];
    }

    /**
     * Set the document on which the tags are executed
     */
    public function setDocument(TcpdfProxy $pdf, ParsingCss $parsingCss, CssConverter $cssConverter, Renderers $renderers): void
    {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->cssConverter = $cssConverter;
        $this->renderers = $renderers;
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->debug = $debug;
    }

    public function addExtension(ExtensionInterface $extension): void
    {
        $this->extensions[strtolower($extension->getName())] = $extension;
    }

    /**
     * Open or close a tag
     *
     * @throws Html2PdfException
     */
    public function execute(Node $node): bool
    {
        $tag = $this->getTag($node);

        if ($node->isClose()) {
            return $tag->close($node->getParams());
        }

        return $tag->open($node->getParams());
    }

    /**
     * @throws Html2PdfException
     */
    private function getTag(Node $node): TagInterface
    {
        $name = $node->getName();
        if (isset($this->tags[$name])) {
            return $this->tags[$name];
        }

        $sharedTag = $this->getSharedTags()[$name] ?? null;
        if ($sharedTag === null) {
            throw $this->createUnknownTagException($node);
        }

        $this->tags[$name] = $this->createTag($sharedTag);

        return $this->tags[$name];
    }

    /**
     * Copy a tag, for the current document
     */
    private function createTag(TagInterface $sharedTag): TagInterface
    {
        $tag = clone $sharedTag;
        $tag->setParsingCssObject($this->parsingCss);
        $tag->setCssConverterObject($this->cssConverter);
        $tag->setPdfObject($this->pdf);
        $tag->setDebugObject($this->debug);
        if ($tag instanceof RendererAwareInterface) {
            $tag->setRenderersObject($this->renderers);
        }

        return $tag;
    }

    private function createUnknownTagException(Node $node): HtmlParsingException
    {
        $exception = new HtmlParsingException(
            'The html tag ['.$node->getName().'] is not known by Html2Pdf. '.
            'You can create it and push it on the Html2Pdf GitHub project.'
        );
        $exception->setInvalidTag($node->getName());
        $exception->setHtmlLine($node->getLine());

        return $exception;
    }

    /**
     * @return TagInterface[]
     * @throws Html2PdfException
     */
    private function getSharedTags(): array
    {
        if ($this->sharedTags !== null) {
            return $this->sharedTags;
        }

        $tags = [];
        foreach ($this->extensions as $extension) {
            foreach ($extension->getTags() as $tag) {
                if (!$tag instanceof TagInterface) {
                    throw new Html2PdfException('The ExtensionInterface::getTags() method must return an array of TagInterface.');
                }
                $tags[strtolower($tag->getName())] = $tag;
            }
        }
        $this->sharedTags = $tags;

        return $this->sharedTags;
    }
}

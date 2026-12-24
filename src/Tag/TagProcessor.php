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

namespace Spipu\Html2Pdf\Tag;

use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\Node;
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
     * @var TagInterface[]|null
     */
    private ?array $tags = null;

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

    /**
     * The tags of the extensions are loaded by the first tag that is written: an extension added after would be ignored
     *
     * @throws Html2PdfException
     */
    public function addExtension(ExtensionInterface $extension): void
    {
        if ($this->tags !== null) {
            throw new Html2PdfException('An extension must be added before the first call to writeHTML()');
        }

        $this->extensions[strtolower($extension->getName())] = $extension;
    }

    /**
     * @return ExtensionInterface[]
     */
    public function getExtensions(): array
    {
        return $this->extensions;
    }

    /**
     * Open or close a tag
     *
     * @throws Html2PdfException
     */
    public function execute(Node $node): bool
    {
        $tag = $this->getTag($node);

        $tag->setParsingCssObject($this->parsingCss);
        $tag->setCssConverterObject($this->cssConverter);
        $tag->setPdfObject($this->pdf);
        if ($this->debug !== null) {
            $tag->setDebugObject($this->debug);
        }
        if ($tag instanceof RendererAwareInterface) {
            $tag->setRenderersObject($this->renderers);
        }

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
        $tags = $this->getTags();
        if (isset($tags[$name])) {
            return $tags[$name];
        }

        $exception = new HtmlParsingException(
            'The html tag ['.$name.'] is not known by Html2Pdf. '.
            'You can create it and push it on the Html2Pdf GitHub project.'
        );
        $exception->setInvalidTag($name);
        $exception->setHtmlLine($node->getLine());

        throw $exception;
    }

    /**
     * Get the tags of all the extensions, loaded on the first call
     *
     * @return TagInterface[]
     * @throws Html2PdfException
     */
    private function getTags(): array
    {
        if ($this->tags !== null) {
            return $this->tags;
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
        $this->tags = $tags;

        return $this->tags;
    }
}

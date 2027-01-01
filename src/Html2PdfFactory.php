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

namespace Spipu\Html2Pdf;

use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Document\DocumentFactory;
use Spipu\Html2Pdf\Document\TagProcessor;
use Spipu\Html2Pdf\Extension\Core;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Layout\TableCellSizeCalculator;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssBorderConverter;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\CssSelectorParser;
use Spipu\Html2Pdf\Parsing\HtmlLexer;
use Spipu\Html2Pdf\Parsing\HtmlParser;
use Spipu\Html2Pdf\Parsing\HtmlValidator;
use Spipu\Html2Pdf\Parsing\Marker;
use Spipu\Html2Pdf\Parsing\SpaceCleaner;
use Spipu\Html2Pdf\Parsing\Stylesheet;
use Spipu\Html2Pdf\Parsing\StylesheetLoader;
use Spipu\Html2Pdf\Parsing\SvgValueParser;
use Spipu\Html2Pdf\Parsing\TagParser;
use Spipu\Html2Pdf\Parsing\TextParser;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\BorderCalculator;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Renderer\SvgTransform;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Security\SecurityInterface;

/**
 * Create the documents, with the same security rules, the same extensions and the same debugger.
 * The factory keeps nothing from a document: it can be used for several ones, as a service of an application
 */
class Html2PdfFactory implements Html2PdfFactoryInterface
{
    private ?DebugInterface $debug;
    private SecurityInterface $security;

    /**
     * @var ExtensionInterface[]
     */
    private array $extensions;

    /**
     * @param SecurityInterface|null $security rules on the files that can be loaded, the default ones if null
     * @param iterable<ExtensionInterface> $extensions extensions to add to the core ones
     * @param DebugInterface|null $debug displays the time and the memory used by each document, instead of creating its PDF. Null for no debug
     */
    public function __construct(
        ?SecurityInterface $security = null,
        iterable $extensions = [],
        ?DebugInterface $debug = null
    ) {
        $this->security = $security ?? new Security();
        $this->extensions = $this->createCoreExtensions();
        $this->debug = $debug;

        foreach ($extensions as $extension) {
            $this->addExtension($extension);
        }
    }

    public function addExtension(ExtensionInterface $extension): self
    {
        $this->extensions[] = $extension;

        return $this;
    }

    public function getSecurityService(): SecurityInterface
    {
        return $this->security;
    }

    public function create(?Config $config = null): Html2PdfInterface
    {
        $config = (($config === null) ? new Config() : clone $config);

        $dateTime = $config->getGenerationDateTime();

        $pdf = new TcpdfProxy($config->getOrientation(), $config->getFormat(), $config->getPdfa());
        $pdf->setDocCreationTimestamp($dateTime->getTimestamp());
        $pdf->setDocModificationTimestamp($dateTime->getTimestamp());

        $marker = new Marker();
        $marker->setCurrentDate($dateTime);

        $cssConverter = new CssConverter();
        $borderConverter = new CssBorderConverter($cssConverter);
        $fileLoader = new FileLoader($this->security);
        $textParser = new TextParser();
        $tagParser = new TagParser($textParser);

        $stylesheet = new Stylesheet(new CssSelectorParser(), new StylesheetLoader($fileLoader), $tagParser);
        $parsingCss = new ParsingCss($pdf, $cssConverter, $borderConverter, $stylesheet, $config);
        $parsingCss->fontSet();

        $document = $this->createDocumentFactory($config, $cssConverter, $borderConverter, $fileLoader)
            ->create($pdf, $parsingCss, $this->createTagProcessor());
        $document->getLayout()->setPageMargins([]);

        if ($this->debug !== null) {
            $this->debug->start();
            $document->setDebug($this->debug);
        }

        return new Html2Pdf(
            $config,
            $cssConverter,
            $document,
            new HtmlLexer(),
            new HtmlParser($textParser, $tagParser, new HtmlValidator(), new SpaceCleaner()),
            $marker,
            $stylesheet,
            $pdf,
            $this->debug
        );
    }

    private function createDocumentFactory(
        Config $config,
        CssConverter $cssConverter,
        CssBorderConverter $borderConverter,
        FileLoader $fileLoader
    ): DocumentFactory {
        $svgValueParser = new SvgValueParser();

        return new DocumentFactory(
            new BorderCalculator(),
            $borderConverter,
            $cssConverter,
            $fileLoader,
            new ImageLoader($fileLoader, $config),
            new SvgTransform($cssConverter, $svgValueParser),
            $svgValueParser,
            new TableCellSizeCalculator(),
            $config
        );
    }

    private function createTagProcessor(): TagProcessor
    {
        $tagProcessor = new TagProcessor();
        foreach ($this->extensions as $extension) {
            $tagProcessor->addExtension($extension);
        }

        return $tagProcessor;
    }

    /**
     * @return ExtensionInterface[]
     */
    private function createCoreExtensions(): array
    {
        return [
            new Core\BarcodeExtension(),
            new Core\BlockExtension(),
            new Core\CertExtension(),
            new Core\FormExtension(),
            new Core\HtmlExtension(),
            new Core\ImageExtension(),
            new Core\ListExtension(),
            new Core\PageExtension(),
            new Core\ParagraphExtension(),
            new Core\SvgExtension(),
            new Core\TableExtension(),
        ];
    }
}

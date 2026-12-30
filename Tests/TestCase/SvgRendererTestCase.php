<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\TestCase;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Model\HtmlContent;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\SvgValueParser;
use Spipu\Html2Pdf\Renderer\BackgroundRenderer;
use Spipu\Html2Pdf\Renderer\BorderCalculator;
use Spipu\Html2Pdf\Renderer\BorderRenderer;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Renderer\RectangleRenderer;
use Spipu\Html2Pdf\Renderer\SvgDrawer;
use Spipu\Html2Pdf\Renderer\SvgPathDrawer;
use Spipu\Html2Pdf\Renderer\SvgRenderer;
use Spipu\Html2Pdf\Renderer\SvgTransform;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Security\Security;

abstract class SvgRendererTestCase extends TestCase
{
    protected SvgRenderer $svgRenderer;

    /**
     * The configuration of TCPDF must be loaded before its class
     */
    public static function setUpBeforeClass(): void
    {
        class_exists(Html2Pdf::class);
    }

    public function setUp(): void
    {
        $tcpdfProxy = $this->createStub('Spipu\Html2Pdf\Pdf\TcpdfProxy');

        $cssConverter = new CssConverter();

        $layout = new Layout();

        $borderCalculator = new BorderCalculator();

        $drawer = new SvgDrawer($tcpdfProxy);
        $valueParser = new SvgValueParser();
        $imageLoader = new ImageLoader(new FileLoader(new Security()));

        $this->svgRenderer = new SvgRenderer(
            $tcpdfProxy,
            $this->createStub(ParsingCss::class),
            $this->createStub(HtmlContent::class),
            $layout,
            new RectangleRenderer(
                $tcpdfProxy,
                $layout,
                $borderCalculator,
                new BackgroundRenderer($tcpdfProxy, $imageLoader),
                new BorderRenderer($tcpdfProxy)
            ),
            $borderCalculator,
            $drawer,
            new SvgPathDrawer($drawer),
            new SvgTransform($cssConverter, $valueParser),
            $valueParser
        );
    }
}

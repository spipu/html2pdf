<?php

namespace Spipu\Html2Pdf\Tests\TestCase;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\CssConverter;
use Spipu\Html2Pdf\SvgDrawer;

abstract class SvgDrawerTestCase extends TestCase
{
    protected SvgDrawer $svgDrawer;

    public function setUp(): void
    {
        $tcpdfProxy = $this->createStub('Spipu\Html2Pdf\TcpdfProxy');

        $cssConverter = new CssConverter();

        $this->svgDrawer = new SvgDrawer($tcpdfProxy, $cssConverter);
    }
}

<?php
/**
 * Html2Pdf Library - Tests
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

namespace Spipu\Html2Pdf\Tests\TestCase;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\Html;
use Spipu\Html2Pdf\Parsing\Marker;

abstract class HtmlTestCase extends TestCase
{
    /**
     * @var Html
     */
    protected $object;

    protected function setUp(): void
    {
        $textParser = $this->createStub('Spipu\Html2Pdf\Parsing\TextParser');

        $textParser
            ->method('prepareTxt')
            ->willReturnCallback([$this, 'mockPrepareTxt']);

        $this->object = new Html($textParser, new Marker());
    }
}

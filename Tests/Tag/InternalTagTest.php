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

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\Tag;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * The internal tags and properties must not be usable in the HTML
 */
class InternalTagTest extends AbstractTest
{
    #[DataProvider('tagProvider')]
    public function testUnknownTag(string $tagName): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('The html tag ['.$tagName.'] is not known by Html2Pdf');

        $this->getObject()->writeHTML('<div>a<'.$tagName.' txt="b">c</'.$tagName.'>d</div>');
    }

    public static function tagProvider(): array
    {
        return [
            ['write'],
            ['page_header_sub'],
            ['page_footer_sub'],
            ['thead_sub'],
            ['tfoot_sub'],
        ];
    }

    /**
     * An attribute with the name of an internal property is ignored, like any unknown attribute
     */
    #[DataProvider('propertyProvider')]
    public function testInternalProperty(string $html, string $attribute): void
    {
        $expected = $this->getContent(sprintf($html, ''));
        $this->setUp();

        $this->assertSame($expected, $this->getContent(sprintf($html, $attribute)));
    }

    public static function propertyProvider(): array
    {
        $image = '<img src="'.dirname(__DIR__).'/Image/res/logo.png" style="width: 5mm" %s>';

        return [
            'table' => ['<table %s><tr><td>a</td></tr></table>', 'num="5"'],
            'row'   => ['<table><tr %s><td>a</td></tr></table>', 'num="5"'],
            'cell'  => ['<table><tr><td %s>a</td></tr></table>', 'num="5"'],
            'thead' => ['<table><thead %s><tr><td>a</td></tr></thead><tr><td>b</td></tr></table>', 'num="5"'],
            'list'  => ['<ol %s><li>a</li></ol>', 'num="5"'],
            'item'  => ['<ul><li %s>a</li></ul>', 'num="5"'],
            'image' => [$image, 'sub_li="1"'],
            'width' => ['<p %s style="text-align: right">a</p><table align="center" %1$s><tr><td>a</td></tr></table>', 'allwidth="1"'],
            'block' => ['<div %s>a</div>', 'moveTop="5" moveLeft="5" moveDown="5" txt="b"'],
        ];
    }

    private function getContent(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);
        $this->assertSame(1, preg_match('/stream\n(.*?)\nendstream/s', $object->output('test.pdf', 'S'), $match));

        return $match[1];
    }
}

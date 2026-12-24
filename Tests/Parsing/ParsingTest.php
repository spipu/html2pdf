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

namespace Spipu\Html2Pdf\Tests\Parsing;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Tests\AbstractTest;

class ParsingTest extends AbstractTest
{
    /**
     * test: The tag is unknown
     */
    public function testUnknownTag(): void
    {
        $this->expectException(HtmlParsingException::class);
        $object = $this->getObject();
        $object->writeHTML('<bad_tag>Hello World</bad_tag>');
        $object->output('test.pdf', 'S');
    }

    /**
     * test: Too many tag closures found
     */
    public function testTooManyClosuresFound(): void
    {
        $this->expectException(HtmlParsingException::class);
        $object = $this->getObject();
        $object->writeHTML('<i><u>Hello</u></i></b>');
        $object->output('test.pdf', 'S');
    }

    /**
     * test: Tags are closed in a wrong order
     */
    public function testWrongClosedOrder(): void
    {
        $this->expectException(HtmlParsingException::class);
        $object = $this->getObject();
        $object->writeHTML('<b><u><i>Hello</u></i></b>');
        $object->output('test.pdf', 'S');
    }

    /**
     * test: The following tag has not been closed
     */
    public function testNotClosed(): void
    {
        $this->expectException(HtmlParsingException::class);
        $object = $this->getObject();
        $object->writeHTML('<b><i>Hello</i>');
        $object->output('test.pdf', 'S');
    }

    /**
     * test: The following tags have not been closed
     */
    public function testNotClosedMore(): void
    {
        $this->expectException(HtmlParsingException::class);
        $object = $this->getObject();
        $object->writeHTML('<b><u><i>Hello</i>');
        $object->output('test.pdf', 'S');
    }

    /**
     * test: The HTML tag code provided is invalid
     */
    public function testInvalidCode(): void
    {
        $this->expectException(HtmlParsingException::class);
        $object = $this->getObject();
        $object->writeHTML('<az1-r_h>Hello</az1-r_h>');
        $object->output('test.pdf', 'S');
    }

    /**
     * A full HTML page is refused: only the content of the body is given, in page tags
     */
    #[DataProvider('fullPageProvider')]
    public function testFullPage(string $html, string $tag): void
    {
        try {
            $this->getObject()->writeHTML($html);
            $this->fail('A full HTML page must be refused');
        } catch (HtmlParsingException $exception) {
            $this->assertSame(
                'The tag ['.$tag.'] is not allowed: give only the content of the body, in page tags',
                $exception->getMessage()
            );
            $this->assertSame($tag, $exception->getInvalidTag());
        }
    }

    public static function fullPageProvider(): array
    {
        return [
            'html'  => ['<html><head><style>p { color: red; }</style></head><body><p>a</p></body></html>', 'html'],
            'head'  => ['<head><title>Title</title></head><page>a</page>', 'head'],
            'body'  => ['<BODY class="my-class"><p>a</p></BODY>', 'body'],
        ];
    }

    /**
     * A tag used only in some parent tags is refused anywhere else
     */
    #[DataProvider('wrongParentProvider')]
    public function testWrongParent(string $html, string $message): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage($message);
        $object = $this->getObject();
        $object->writeHTML($html);
        $object->output('test.pdf', 'S');
    }

    public static function wrongParentProvider(): array
    {
        return [
            'td without table'    => ['<td>a</td>', 'The tag [td] must be in a [tr] tag'],
            'td without tr'       => ['<table><td>a</td></table>', 'The tag [td] must be in a [tr] tag'],
            'td in td'            => ['<table><tr><td><td>a</td></td></tr></table>', 'The tag [td] must be in a [tr] tag'],
            'th without table'    => ['<th>a</th>', 'The tag [th] must be in a [tr] tag'],
            'tr without table'    => ['<tr><td>a</td></tr>', 'The tag [tr] must be in a [table] or [tbody] or [tfoot] or [thead] tag'],
            'thead without table' => ['<thead><tr><td>a</td></tr></thead>', 'The tag [thead] must be in a [table] tag'],
            'tbody without table' => ['<tbody><tr><td>a</td></tr></tbody>', 'The tag [tbody] must be in a [table] tag'],
            'tfoot without table' => ['<tfoot><tr><td>a</td></tr></tfoot>', 'The tag [tfoot] must be in a [table] tag'],
            'col without table'   => ['<col>a', 'The tag [col] must be in a [colgroup] or [table] tag'],
            'colgroup'            => ['<colgroup><col></colgroup>a', 'The tag [colgroup] must be in a [table] tag'],
            'li without list'     => ['<li>a</li>', 'The tag [li] must be in a [ol] or [ul] tag'],
            'li in div'           => ['<div><li>a</li></div>', 'The tag [li] must be in a [ol] or [ul] tag'],
            'option'              => ['<option value="1">a</option>', 'The tag [option] must be in a [select] tag'],
            'legend'              => ['<legend>a</legend>', 'The tag [legend] must be in a [fieldset] tag'],
            'page_header'         => ['<page_header>a</page_header>', 'The tag [page_header] must be in a [page] tag'],
            'page_header in p'    => ['<page><p><page_header>a</page_header></p></page>', 'The tag [page_header] must be in a [page] tag'],
            'page_footer'         => ['<page_footer>a</page_footer>', 'The tag [page_footer] must be in a [page] tag'],
            'page_watermark'      => ['<page_watermark>a</page_watermark>', 'The tag [page_watermark] must be in a [page] tag'],
        ];
    }

    /**
     * The tags in their parent tags are accepted
     */
    public function testRightParents(): void
    {
        $object = $this->getObject();
        $object->writeHTML(
            '<page><page_header>h</page_header><page_footer>f</page_footer><page_watermark>w</page_watermark>'
            . '<table><colgroup><col></colgroup><col><thead><tr><th>a</th></tr></thead><tbody><tr><td>b</td></tr></tbody>'
            . '<tfoot><tr><td>c</td></tr></tfoot><tr><td>d</td></tr></table>'
            . '<ul><li>e</li></ul><ol><li>f</li></ol><fieldset><legend>g</legend>h</fieldset>'
            . '<form><select name="s"><option value="1">i</option></select></form></page>'
        );

        $this->assertStringStartsWith('%PDF-', $object->output('test.pdf', 'S'));
    }
}

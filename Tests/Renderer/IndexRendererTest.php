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

namespace Spipu\Html2Pdf\Tests\Renderer;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Tests\AbstractTest;

class IndexRendererTest extends AbstractTest
{
    public function testIndexAtTheEnd(): void
    {
        $object = $this->getObject();
        $object->writeHTML($this->getPages(3));
        $object->createIndex('Summary');

        $this->assertSame(4, $object->getNbPages());
        $this->assertSame(4, $object->getTcpdf()->getPage());
    }

    /**
     * No page is added, and the current page is still the last one
     */
    public function testIndexOnPage(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page></page>'.$this->getPages(3));
        $object->createIndex('Summary', 20, 12, false, true, 1);

        $this->assertSame(4, $object->getNbPages());
        $this->assertSame(4, $object->getTcpdf()->getPage());
    }

    public function testContent(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($this->getPages(2));
        $object->createIndex('Summary', 20, 12, false);
        $result = $object->output('test.pdf', 'S');

        $this->assertStringContainsString('[(Summary)]', $result);
        $this->assertStringContainsString('[(chapter 2)]', $result);
        $this->assertStringContainsString('[(p. 2)]', $result);
    }

    /**
     * A character is never cut in the middle: TCPDF writes nothing for an invalid UTF-8 text
     */
    public function testLongTitleWithAccents(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><bookmark title="'.str_repeat('é', 200).'" level="0"></bookmark>content</page>');
        $object->createIndex('Summary');

        // the core fonts are written in Latin-1
        $this->assertMatchesRegularExpression('/\[\(\xE9{20,199}\)\]/', $object->output('test.pdf', 'S'));
    }

    #[DataProvider('titleProvider')]
    public function testBookmarkTitle(string $attributes, int $expected): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><bookmark '.$attributes.' level="0"></bookmark>content</page>');
        $object->createIndex('Summary');

        // each line of the index ends with the page number
        $this->assertSame($expected, substr_count($object->output('test.pdf', 'S'), '[(p. 1)]'));
    }

    public static function titleProvider(): array
    {
        return [
            'text'    => ['title="chapter"', 1],
            'zero'    => ['title="0"', 1],
            'empty'   => ['title=""', 0],
            'spaces'  => ['title="  "', 0],
            'missing' => ['', 0],
        ];
    }

    /**
     * TCPDF does not check the type of the titles given to its Bookmark method
     */
    public function testBookmarkWithNumber(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>content</page>');
        $object->getTcpdf()->Bookmark(2027);
        $object->createIndex('Summary');

        $this->assertStringContainsString('[(2027)]', $object->output('test.pdf', 'S'));
    }

    /**
     * The index continues on a new page
     */
    public function testLongIndex(): void
    {
        $object = $this->getObject();
        $object->writeHTML($this->getPages(60));
        $object->createIndex('Summary');

        $this->assertSame(62, $object->getNbPages());
    }

    private function getPages(int $nbPages): string
    {
        $html = '';
        for ($number = 1; $number <= $nbPages; $number++) {
            $html .= '<page><bookmark title="chapter '.$number.'" level="0"></bookmark>content</page>';
        }

        return $html;
    }

    public function testChainedCalls(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $result = $object
            ->writeHTML('<page><bookmark title="Chapter" level="0"></bookmark>text</page>')
            ->createIndex('Summary', titleSize: 30, bookmarkSize: 12)
            ->output('test.pdf', 'S');

        $this->assertStringContainsString('[(Summary)]', $result);
    }
}

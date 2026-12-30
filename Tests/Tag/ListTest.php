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
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Tests\AbstractTest;

class ListTest extends AbstractTest
{
    #[DataProvider('numberProvider')]
    public function testNumber(string $style, int $start, string $expected): void
    {
        $this->assertFirstNumber($expected, '<ol style="start:'.$start.';list-style-type:'.$style.'"><li>item</li></ol>');
    }

    #[DataProvider('startProvider')]
    public function testStart(string $attributes, string $expected): void
    {
        $this->assertFirstNumber($expected, '<ol '.$attributes.'><li>item</li></ol>');
    }

    public function testStartIsNotInherited(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<ol style="start: 5"><li>a<ol><li>b</li></ol></li><li>c</li></ol>');
        $result = $object->output('test.pdf', 'S');

        $this->assertSame(1, substr_count($result, '[(5.)]'));
        $this->assertSame(1, substr_count($result, '[(1.)]'));
        $this->assertSame(1, substr_count($result, '[(6.)]'));
    }

    /**
     * A list has the width of its block, or its own one, and it does not enlarge its block
     */
    #[DataProvider('widthProvider')]
    public function testWidth(float $expected, string $html): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><div style="width:70mm;background:#FF0000">' . str_replace('LIST', 'background:#00FF00', $html) . '</div></page>');
        $result = $object->output('test.pdf', 'S');

        $this->assertEqualsWithDelta(70., $this->getBackgroundWidth($result, '1.000000 0.000000 0.000000'), 0.1);
        $this->assertEqualsWithDelta($expected, $this->getBackgroundWidth($result, '0.000000 1.000000 0.000000'), 0.1);
    }

    /**
     * The padding of a li moves its text, but not its bullet, nor the other li
     */
    public function testPaddingOfOneItem(): void
    {
        $format = '<ol><li>a</li><li style="%s">b</li><li>c</li></ol>';
        $expected = $this->getTextPositions(sprintf($format, ''));
        $result = $this->getTextPositions(sprintf($format, 'padding:1mm 2mm 3mm 5mm'));

        $this->assertSame(['1.', 'a', '2.', 'b', '3.', 'c'], array_keys($expected));
        $expected['b'] += 5.;
        foreach ($expected as $text => $position) {
            $this->assertEqualsWithDelta($position, $result[$text], 0.01, 'text ' . $text);
        }
    }

    /**
     * Horizontal position, in mm, of each text of the document
     *
     * @return array<string, float>
     */
    /**
     * A list that ends at the bottom of a page does not create an empty page, before a new page or at the end
     */
    #[DataProvider('pageEndProvider')]
    public function testNoEmptyPageAfterAList(string $after): void
    {
        for ($nbItems = 40; $nbItems <= 90; $nbItems++) {
            $object = (new Html2PdfFactory())->create((new Config())->setMargins([0, 0, 0, 0]));
            $object->getTcpdf()->setCompression(false);
            $html = '<style>li { padding-bottom: 2mm; }</style><page><ul>' . str_repeat('<li>line</li>', $nbItems) . '</ul>';
            $object->writeHTML($html . $after);
            $pdf = $object->output('test.pdf', 'S');

            preg_match_all('/\/Type \/Page \/Parent .*?\/Contents (\d+) 0 R/s', $pdf, $pages);
            foreach ($pages[1] as $number => $contentId) {
                preg_match('/\n' . $contentId . ' 0 obj\n.*?stream\n(.*?)endstream/s', $pdf, $content);
                $isEmpty = (preg_match('/\[\((line|next|after)\)\]/', $content[1]) !== 1);
                $this->assertFalse($isEmpty, $nbItems . ' items, page ' . ($number + 1) . ' is empty');
            }
        }
    }

    public static function pageEndProvider(): array
    {
        return [
            'new page'        => ['</page><page pageset="old">next</page>'],
            'end of document' => ['</page>'],
            'text after'      => ['after</page>'],
        ];
    }

    private function getTextPositions(string $html): array
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);
        preg_match_all('/BT ([\d.]+) [\d.]+ Td \[\((.*)\)\] TJ/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        $positions = [];
        foreach ($matches as $match) {
            $positions[$match[2]] = (float) $match[1] * 25.4 / 72;
        }

        return $positions;
    }

    /**
     * Width in mm of the first rectangle filled with the color
     */
    private function getBackgroundWidth(string $content, string $color): float
    {
        $this->assertSame(1, preg_match('/' . preg_quote($color, '/') . ' rg\s(?:(?! rg).)*?[\d.]+ [\d.]+ ([\d.]+) -?[\d.]+ re/s', $content, $match));

        return (float) $match[1] * 25.4 / 72;
    }

    public static function widthProvider(): array
    {
        $border = 'border:solid 1mm #000000;';

        return [
            'ul'                          => [70., '<ul style="LIST"><li>a</li></ul>'],
            'ol'                          => [70., '<ol style="LIST"><li>a</li></ol>'],
            'long text'                   => [70., '<ul style="LIST"><li>' . str_repeat('word ', 40) . '</li></ul>'],
            'list in a list'              => [61., '<ul><li>a<ul style="LIST"><li>a</li></ul></li></ul>'],
            'list with a list'            => [70., '<ul style="LIST"><li>a<ul><li>a</li></ul></li></ul>'],
            'border on the list'          => [70., '<ul style="LIST;' . $border . '"><li>a</li></ul>'],
            'padding on the list'         => [70., '<ul style="LIST;padding:3mm"><li>a</li></ul>'],
            'border on the li'            => [70., '<ul style="LIST"><li style="' . $border . '">a</li></ul>'],
            'padding on the li'           => [70., '<ul style="LIST"><li style="padding:2mm">a</li></ul>'],
            'padding on one li'           => [70., '<ul style="LIST"><li>a</li><li style="padding:2mm">a</li><li>a</li></ul>'],
            'left padding on one li'      => [70., '<ul style="LIST"><li style="padding-left:5mm">a</li><li>a</li></ul>'],
            'border on one li'            => [70., '<ul style="LIST"><li>a</li><li style="' . $border . '">a</li></ul>'],
            'border and padding on both'  => [70., '<ul style="LIST;padding:3mm;' . $border . '"><li style="padding:2mm;' . $border . '">a</li></ul>'],
            'width of the list'           => [50., '<ul style="LIST;width:50mm"><li>a</li></ul>'],
            'width of the li'             => [50., '<ul style="LIST"><li style="width:50mm">a</li></ul>'],
            'width of the li, in percent' => [35., '<ul style="LIST"><li style="width:50%">a</li></ul>'],
        ];
    }

    private function assertFirstNumber(string $expected, string $html): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        $this->assertStringContainsString('[('.$expected.')]', $object->output('test.pdf', 'S'));
    }

    public static function startProvider(): array
    {
        return [
            'none'                => ['', '1.'],
            'attribute'           => ['start="5"', '5.'],
            'style'               => ['style="start: 5"', '5.'],
            'style and attribute' => ['start="5" style="start: 9"', '9.'],
            'zero'                => ['start="0"', '0.'],
            'zero in the style'   => ['style="start: 0"', '0.'],
            'negative'            => ['start="-2"', '-2.'],
            'decimal'             => ['start="2.7"', '2.'],
            'invalid'             => ['start="abc"', '1.'],
            'invalid style'       => ['style="start: abc"', '1.'],
            'empty'               => ['start=""', '1.'],
        ];
    }

    public static function numberProvider(): array
    {
        return [
            ['decimal', 12, '12.'],
            ['lower-alpha', 3, 'c.'],
            ['upper-alpha', 26, 'Z.'],
            ['upper-alpha', 28, 'AB.'],
            ['lower-alpha', 52, 'az.'],
            ['lower-alpha', 702, 'zz.'],
            ['lower-alpha', 703, 'aaa.'],
            ['lower-roman', 1994, 'mcmxciv.'],
            ['upper-roman', 48, 'XLVIII.'],
            ['decimal', 0, '0.'],
            ['lower-alpha', 0, '0.'],
            ['upper-alpha', -3, '-3.'],
            ['lower-roman', 0, '0.'],
        ];
    }
}

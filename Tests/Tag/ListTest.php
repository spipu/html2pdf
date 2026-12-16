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
            'invalid'             => ['start="abc"', '1.'],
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
        ];
    }
}

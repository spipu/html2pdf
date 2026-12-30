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
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Width of the hr tag. The content of the page is between 5 mm and 205 mm
 */
class HorizontalLineTest extends AbstractTest
{
    #[DataProvider('widthProvider')]
    public function testWidth(string $html, float $expectedLeft, float $expectedRight): void
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>' . $html . '</page>');

        // the points of the borders, the border on each side is 0.26 mm wide
        preg_match_all('/([\d.]+) [\d.]+ [ml]\n/', $object->output('test.pdf', 'S'), $matches);
        $positions = array_map(static fn (string $position): float => (float) $position * 25.4 / 72, $matches[1]);

        $this->assertNotEmpty($positions);
        $this->assertEqualsWithDelta($expectedLeft, min($positions), 0.6);
        $this->assertEqualsWithDelta($expectedRight, max($positions), 0.6);
    }

    public static function widthProvider(): array
    {
        $image = '<img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif" style="float:left;width:30mm">';

        return [
            'default' => ['<hr>', 5., 205.],
            'percent' => ['<hr style="width:50%">', 5., 105.],
            'mm' => ['<hr style="width:60mm">', 5., 65.],
            'CSS rule' => ['<style>hr { width: 60mm }</style><hr>', 5., 65.],
            'attribute' => ['<hr width="200">', 5., 57.9],
            'invalid' => ['<hr style="width:abc">', 5., 205.],
            'wider than the page' => ['<hr style="width:300mm">', 5., 205.],
            'automatic margins' => ['<hr style="width:60mm;margin:auto">', 75., 135.],
            'left margin' => ['<hr style="margin-left:20mm">', 25., 205.],
            'percent of the parent' => ['<div style="width:80mm"><hr style="width:50%"></div>', 5., 45.],
            'next to a floating image' => [$image . 'text<hr>', 35., 205.],
        ];
    }
}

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
use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Tests\AbstractTest;

class RectangleRendererTest extends AbstractTest
{
    /**
     * Each side of a double border is drawn with 2 lines: their thickness is a third of the one of the border
     */
    #[DataProvider('radiusProvider')]
    public function testDoubleBorder(string $radius, int $nbCorners): void
    {
        $result = $this->getBlock('border:double 3mm red;border-radius:' . $radius);

        // the external and the internal sides of each curve
        $this->assertSame($nbCorners * 4, substr_count($result, ' c '));

        // the lines are polygons, the corners have curves
        preg_match_all('/[\d.]+ [\d.]+ m\n(?:[\d.]+ [\d.]+ l\n)+/', $result, $polygons);
        $this->assertCount(8, $polygons[0]);

        foreach ($polygons[0] as $polygon) {
            preg_match_all('/([\d.]+) ([\d.]+) [ml]/', $polygon, $points);
            $width = (float) max($points[1]) - (float) min($points[1]);
            $height = (float) max($points[2]) - (float) min($points[2]);

            $this->assertEqualsWithDelta(1., min($width, $height) * 25.4 / 72, 0.03);
        }
    }

    public static function radiusProvider(): array
    {
        return [
            'none' => ['0', 0],
            'top left' => ['8mm 0 0 0', 1],
            'top right' => ['0 8mm 0 0', 1],
            'bottom right' => ['0 0 8mm 0', 1],
            'bottom left' => ['0 0 0 8mm', 1],
            'two corners' => ['8mm 0 8mm 0', 2],
            'all the corners' => ['8mm', 4],
        ];
    }

    /**
     * With a radius smaller than the border, only the external side of the corner is a curve
     */
    public function testDoubleBorderWithASmallRadius(): void
    {
        $result = $this->getBlock('border:double 3mm red;border-radius:2mm');

        $this->assertSame(4, substr_count($result, ' c '));
    }

    /**
     * The type of a corner is the one of the side that gives its color
     */
    public function testCornerBetweenTwoTypesOfBorder(): void
    {
        $style = 'border-left:%s 2mm red;border-top:%s 2mm red;border-radius:8mm 0 0 0';

        $this->assertSame(4, substr_count($this->getBlock(sprintf($style, 'solid', 'double')), ' c '));
        $this->assertSame(2, substr_count($this->getBlock(sprintf($style, 'double', 'solid')), ' c '));
    }

    private function getBlock(string $style): string
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><div style="' . $style . ';width:70mm;height:30mm"></div></page>');

        return $object->output('test.pdf', 'S');
    }
}

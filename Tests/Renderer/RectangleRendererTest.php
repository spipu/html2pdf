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
use Spipu\Html2Pdf\Html2PdfFactory;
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
     * Like in CSS, the missing values are the ones of the opposite corners
     */
    #[DataProvider('shortRadiusProvider')]
    public function testShortRadius(string $short, string $full): void
    {
        $style = 'border:solid 1mm red;border-radius:';

        // the curves of the corners
        preg_match_all('/^.* c.*$/m', $this->getBlock($style . $full), $expected);
        preg_match_all('/^.* c.*$/m', $this->getBlock($style . $short), $result);

        $this->assertNotEmpty($expected[0]);
        $this->assertSame($expected[0], $result[0]);
    }

    public static function shortRadiusProvider(): array
    {
        return [
            'one value' => ['4mm', '4mm 4mm 4mm 4mm'],
            'two values' => ['4mm 6mm', '4mm 6mm 4mm 6mm'],
            'three values' => ['4mm 6mm 8mm', '4mm 6mm 8mm 6mm'],
            'two values in each direction' => ['4mm 6mm / 5mm 7mm', '4mm 6mm 4mm 6mm / 5mm 7mm 5mm 7mm'],
        ];
    }

    /**
     * The drawing is cut on the internal side of the rounded corners
     */
    public function testRoundedDraw(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><draw style="width:30mm;height:20mm;border:solid 2mm red;border-radius:5mm"></draw></page>');

        $this->assertSame(1, preg_match('/q ([\d.]+) [\d.]+ m (.*) h W n/', $object->output('test.pdf', 'S'), $clip));
        $this->assertSame(4, substr_count($clip[2], ' c'));

        // the page has no margin: the path starts after the border of 2 mm and the internal radius of 3 mm
        $this->assertEqualsWithDelta(5., (float) $clip[1] * 25.4 / 72, 0.02);
    }

    /**
     * The content of a block with a hidden overflow is cut on the internal side of its rounded corners
     */
    #[DataProvider('hiddenOverflowProvider')]
    public function testHiddenOverflow(string $style, int $nbCurves): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><div style="width:30mm;height:20mm;overflow:hidden;'.$style.'">text</div></page>');

        $this->assertSame(1, preg_match('/q (.*) h W n/', $object->output('test.pdf', 'S'), $clip));
        $this->assertSame($nbCurves, substr_count($clip[1], ' c'));
    }

    public static function hiddenOverflowProvider(): array
    {
        return [
            'square' => ['', 0],
            'distance' => ['border-radius:8mm', 4],
            'percentage' => ['border-radius:50%', 4],
            'one corner' => ['border-radius:8mm 0 0 0', 1],
            'radius bigger than the border and the padding' => ['border-radius:8mm;border:solid 1mm red;padding:2mm', 4],
            'radius smaller than the border and the padding' => ['border-radius:2mm;border:solid 1mm red;padding:2mm', 0],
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

    /**
     * The block is 70 mm x 30 mm. The image is 213 px x 70 px
     *
     * @param float[] $expected left, top, width and height of the first image, in mm, in the block
     */
    #[DataProvider('backgroundSizeProvider')]
    public function testBackgroundSize(string $size, string $position, array $expected): void
    {
        $image = dirname(__DIR__, 2) . '/examples/res/logo.gif';
        $result = $this->getBlock('background:url(' . $image . ') no-repeat ' . $position . ';background-size:' . $size);

        $this->assertSame(1, preg_match_all('/q ([\d.]+) 0 0 ([\d.]+) (-?[\d.]+) (-?[\d.]+) cm \/I/', $result, $matches, PREG_SET_ORDER));
        [, $width, $height, $left, $bottom] = array_map(static fn (string $value): float => (float) $value * 25.4 / 72, $matches[0]);

        // the block is at 5 mm of the left and of the top of the page
        $this->assertEqualsWithDelta($expected, [$left - 5., 297. - $bottom - $height - 5., $width, $height], 0.1);
    }

    public static function backgroundSizeProvider(): array
    {
        $ratio = 213. / 70.;

        return [
            'auto'               => ['auto', '', [0., 0., 213. * 25.4 / 96., 70. * 25.4 / 96.]],
            'not valid'          => ['-5mm', '', [0., 0., 213. * 25.4 / 96., 70. * 25.4 / 96.]],
            'contain'            => ['contain', '', [0., 0., 70., 70. / $ratio]],
            'contain, centered'  => ['contain', 'center center', [0., (30. - 70. / $ratio) / 2., 70., 70. / $ratio]],
            'cover'              => ['cover', '', [0., 0., 30. * $ratio, 30.]],
            'cover, centered'    => ['cover', 'center center', [(70. - 30. * $ratio) / 2., 0., 30. * $ratio, 30.]],
            'width'              => ['20mm', '', [0., 0., 20., 20. / $ratio]],
            'width in percent'   => ['50%', 'right bottom', [35., 30. - 35. / $ratio, 35., 35. / $ratio]],
            'height'             => ['auto 10mm', '', [0., 0., 10. * $ratio, 10.]],
            'width and height'   => ['20mm 50%', '', [0., 0., 20., 15.]],
            'less than 1px'      => ['0.001mm 10mm', '', [0., 0., 25.4 / 96., 10.]],
        ];
    }

    /**
     * The image is repeated with its new size, without one more image because of the rounding
     */
    public function testBackgroundSizeWithRepeat(): void
    {
        $style = 'background-image:url(' . dirname(__DIR__, 2) . '/examples/res/logo.gif);background-size:';

        $this->assertSame(2, substr_count($this->getBlock($style . 'contain'), ' cm /I'));
        $this->assertSame(1, substr_count($this->getBlock($style . '100% 100%'), ' cm /I'));
        $this->assertSame(12, substr_count($this->getBlock($style . '25% 10mm'), ' cm /I'));
    }

    /**
     * The image announces a width of 0: it is ignored, without a division by zero or an endless repetition
     */
    #[DataProvider('emptyImageProvider')]
    public function testBackgroundImageWithoutSize(string $style): void
    {
        $image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAAAAAAKCAIAAAAVcsgj';

        $this->assertSame(0, substr_count($this->getBlock('background-image:url(' . $image . ')' . $style), ' cm /I'));
    }

    public static function emptyImageProvider(): array
    {
        return [
            'repeated'      => [''],
            'contain'       => [';background-size:contain'],
            'auto height'   => [';background-size:10mm'],
        ];
    }

    /**
     * A background that needs more than 10000 images is ignored
     */
    public function testBackgroundWithTooManyImages(): void
    {
        $style = 'background-image:url(' . dirname(__DIR__, 2) . '/examples/res/logo.gif);background-size:';

        $this->assertSame(525, substr_count($this->getBlock($style . '2mm 2mm'), ' cm /I'));
        $this->assertSame(0, substr_count($this->getBlock($style . '1px 1px'), ' cm /I'));
    }

    private function getBlock(string $style): string
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><div style="' . $style . ';width:70mm;height:30mm"></div></page>');

        return $object->output('test.pdf', 'S');
    }
}

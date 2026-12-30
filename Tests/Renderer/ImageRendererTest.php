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

class ImageRendererTest extends AbstractTest
{
    private const float PT_PER_MM = 72 / 25.4;

    #[DataProvider('radiusProvider')]
    public function testRadius(string $radius, array $expectedStart, int $nbCorners): void
    {
        $result = $this->getContent($this->getImage('width:30mm;height:20mm;border-radius:'.$radius));

        $this->assertSame([[30., 20.]], $this->getImageSizes($result));
        $this->assertSame(1, preg_match('/q ([\d.]+) ([\d.]+) m (.*) h W n/', $result, $clip));
        $this->assertSame($nbCorners, substr_count($clip[3], ' c'));

        // the path starts after the top left corner, and its last curve starts under it
        preg_match_all('/([\d.]+) ([\d.]+) l/', $clip[3], $lines);
        $left = (float) end($lines[1]);
        $bottom = (float) end($lines[2]);
        $this->assertEqualsWithDelta($expectedStart[0], ((float) $clip[1] - $left) / self::PT_PER_MM, 0.02);
        $this->assertEqualsWithDelta($expectedStart[1], ((float) $clip[2] - $bottom) / self::PT_PER_MM, 0.02);
    }

    public static function radiusProvider(): array
    {
        return [
            'distance' => ['5mm', [5., 5.], 4],
            'percentage of the width and of the height' => ['50%', [15., 10.], 4],
            'two percentages' => ['10% / 20%', [3., 4.], 4],
            'too big percentage' => ['100%', [15., 10.], 4],
            'too big distance' => ['40mm', [10., 10.], 4],
            'one corner' => ['5mm 0 0 0', [5., 5.], 1],
        ];
    }

    #[DataProvider('withoutRadiusProvider')]
    public function testWithoutRadius(string $style): void
    {
        $result = $this->getContent($this->getImage('width:30mm;height:20mm;'.$style));

        $this->assertStringNotContainsString('W n', $result);
    }

    public static function withoutRadiusProvider(): array
    {
        return [
            'none' => [''],
            'null distance' => ['border-radius:0'],
            'null percentage' => ['border-radius:0%'],
            'invalid' => ['border-radius:abc'],
        ];
    }

    /**
     * The borders and the paddings are around the image: they do not change its size
     */
    #[DataProvider('boxProvider')]
    public function testBox(string $style, array $expectedSize, float $expectedWidth): void
    {
        $html = '<div style="width:60mm">'.$this->getImage($style).'|</div>';
        $result = $this->getContent($html);

        [$size] = $this->getImageSizes($result);
        $this->assertEqualsWithDelta($expectedSize[0], $size[0], 0.02);
        $this->assertEqualsWithDelta($expectedSize[1], $size[1], 0.02);

        // the text just after the image gives the total width
        $position = $this->getTextPosition($result) - $this->getTextPosition($this->getContent('<div style="width:60mm">|</div>'));
        $this->assertEqualsWithDelta($expectedWidth, $position, 0.02);
    }

    public static function boxProvider(): array
    {
        return [
            'border' => ['width:30mm;height:20mm;border:solid 1mm red', [30., 20.], 32.],
            'padding' => ['width:30mm;height:20mm;padding:2mm', [30., 20.], 34.],
            'border and padding' => ['width:30mm;height:20mm;padding:2mm;border:solid 1mm red', [30., 20.], 36.],
            'left border' => ['width:30mm;height:20mm;border-left:solid 1mm red', [30., 20.], 31.],
            'percentage' => ['width:50%;height:20mm;border:solid 1mm red', [27.97, 20.], 29.97],
        ];
    }

    /**
     * The position on the right depends on the real size of the image, with its borders
     */
    #[DataProvider('rightProvider')]
    public function testRight(string $style): void
    {
        $result = $this->getContent($this->getImage('border:solid 1mm red;'.$style));

        // the page has a width of 210 mm, with margins of 5 mm
        $this->assertSame(1, preg_match('/q ([\d.]+) 0 0 [\d.]+ ([\d.]+) [\d.]+ cm \/I\d+ Do Q/', $result, $match));
        $this->assertEqualsWithDelta(204., ((float) $match[1] + (float) $match[2]) / self::PT_PER_MM, 0.02);
    }

    public static function rightProvider(): array
    {
        return [
            'float' => ['float:right;width:30mm;height:20mm'],
            'absolute' => ['position:absolute;right:0;width:30mm;height:20mm'],
            'absolute without width' => ['position:absolute;right:0;height:20mm'],
            'absolute without size' => ['position:absolute;right:0'],
            'absolute with a max-width' => ['position:absolute;right:0;width:50mm;max-width:30mm'],
        ];
    }

    /**
     * An absolute image is not on the line: the text around it does not move
     */
    #[DataProvider('absoluteProvider')]
    public function testAbsolute(string $html, string $style): void
    {
        $image = $this->getImage('position:absolute;top:50mm;width:30mm;height:10mm;'.$style);

        $expected = $this->getContent(sprintf($html, ''));
        $result = $this->getContent(sprintf($html, $image));

        $this->assertSame([[30., 10.]], $this->getImageSizes($result));
        $this->assertSame($this->getTextCoordinates($expected), $this->getTextCoordinates($result));
    }

    public static function absoluteProvider(): array
    {
        return [
            'start of the line' => ['%s|', 'left:50mm'],
            'after a text' => ['text<br>%s|', 'left:50mm'],
            'on the right' => ['text<br>%s|', 'right:0'],
            'float is not used' => ['text<br>%s|', 'left:50mm;float:right'],
            'in a cell' => ['<table><tr><td>%s|</td></tr></table>', 'left:50mm'],
            'in a centered text' => ['<div style="width:100mm;text-align:center">%s|</div>', 'left:50mm'],
            'after a div' => ['<div style="position:relative;border:solid 1mm red">%s</div>|', 'left:0'],
        ];
    }

    public function testSeveralAbsolute(): void
    {
        $style = 'position:absolute;right:0;width:30mm;height:10mm;';
        $images = $this->getImage($style.'top:0').$this->getImage($style.'top:20mm');
        $result = $this->getContent('<div style="position:relative;width:150mm;height:80mm">'.$images.'</div>');

        $this->assertSame(2, preg_match_all('/q [\d.]+ 0 0 [\d.]+ ([\d.]+) ([\d.]+) cm \/I\d+ Do Q/', $result, $matches));
        $this->assertSame($matches[1][0], $matches[1][1]);
        $this->assertEqualsWithDelta(20., ((float) $matches[2][0] - (float) $matches[2][1]) / self::PT_PER_MM, 0.02);
    }

    public function testBorderIsDrawn(): void
    {
        $html = $this->getImage('width:30mm;height:20mm;border:solid 1mm #FF0000');

        $this->assertStringContainsString('1.000000 0.000000 0.000000 rg', $this->getContent($html));
    }

    /**
     * The cell of a bullet has already its padding
     */
    public function testBulletHasNoBox(): void
    {
        $image = $this->getPath();
        $list = '<ul style="list-style-image:url('.$image.')"><li style="%s">|</li></ul>';

        $expected = $this->getContent(sprintf($list, ''));
        $result = $this->getContent(sprintf($list, 'border-radius:5mm'));

        $this->assertSame($this->getImageSizes($expected), $this->getImageSizes($result));
        $this->assertSame($this->getTextPosition($expected), $this->getTextPosition($result));
        $this->assertStringNotContainsString('W n', $result);
    }

    private function getPath(): string
    {
        return dirname(__DIR__).'/Image/res/logo.png';
    }

    private function getImage(string $style): string
    {
        return '<img src="'.$this->getPath().'" style="'.$style.'">';
    }

    private function getContent(string $html): string
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>'.$html.'</page>');

        return $object->output('test.pdf', 'S');
    }

    /**
     * @return float[][] width and height in mm of each image
     */
    private function getImageSizes(string $content): array
    {
        preg_match_all('/q ([\d.]+) 0 0 ([\d.]+) [\d.]+ [\d.]+ cm \/I\d+ Do Q/', $content, $matches, PREG_SET_ORDER);

        $sizes = [];
        foreach ($matches as $match) {
            $sizes[] = [round((float) $match[1] / self::PT_PER_MM, 2), round((float) $match[2] / self::PT_PER_MM, 2)];
        }

        return array_values(array_unique($sizes, SORT_REGULAR));
    }

    /**
     * @return string[] X and Y of the text |
     */
    private function getTextCoordinates(string $content): array
    {
        $this->assertSame(1, preg_match('/([\d.]+) ([\d.]+) Td \[\(\|\)\]/', $content, $match));

        return [$match[1], $match[2]];
    }

    private function getTextPosition(string $content): float
    {
        $this->assertSame(1, preg_match('/([\d.]+) [\d.]+ Td \[\(\|\)\]/', $content, $match));

        return (float) $match[1] / self::PT_PER_MM;
    }
}

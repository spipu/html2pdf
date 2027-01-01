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
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\CssBorderConverter;
use Spipu\Html2Pdf\Parsing\CssConverter;

class CssBorderConverterTest extends TestCase
{
    private CssBorderConverter $converter;

    protected function setUp(): void
    {
        $this->converter = new CssBorderConverter(new CssConverter());
    }

    #[DataProvider('borderProvider')]
    public function testConvert(string $css, ?array $expected): void
    {
        $this->assertEqualsWithDelta($expected, $this->converter->convert($css), 0.001);
    }

    public static function borderProvider(): array
    {
        $none = ['type' => 'none', 'width' => 0, 'color' => [0, 0, 0]];

        return [
            'style, width and color' => ['dashed 2mm #FF0000', ['type' => 'dashed', 'width' => 2., 'color' => [255., 0., 0.]]],
            'in another order'       => ['#FF0000 2mm dashed', ['type' => 'dashed', 'width' => 2., 'color' => [255., 0., 0.]]],
            'color with spaces'      => ['solid 1mm rgb(0, 0, 255)', ['type' => 'solid', 'width' => 1., 'color' => [0., 0., 255.]]],
            'only the style'         => ['dotted', ['type' => 'dotted', 'width' => 25.4 / 72., 'color' => [0, 0, 0]]],
            'wrong color'            => ['solid 1mm wrong', ['type' => 'solid', 'width' => 1., 'color' => [0, 0, 0]]],
            'none'                   => ['none', $none],
            'hidden'                 => ['hidden 1mm red', $none],
            'no width'               => ['solid 0 red', $none],
            'negative width'         => ['solid -1mm red', null],
        ];
    }

    #[DataProvider('radiusProvider')]
    public function testConvertRadius(string $css, ?array $expected): void
    {
        $radius = $this->converter->convertRadius($css);
        $this->assertSame($expected, (($radius === null) ? null : array_values($radius)));
    }

    public static function radiusProvider(): array
    {
        return [
            'one value'       => ['1mm', [[1., 1.], [1., 1.], [1., 1.], [1., 1.]]],
            'two values'      => ['1mm 2mm', [[1., 1.], [2., 2.], [1., 1.], [2., 2.]]],
            'three values'    => ['1mm 2mm 3mm', [[1., 1.], [2., 2.], [3., 3.], [2., 2.]]],
            'four values'     => ['1mm 2mm 3mm 4mm', [[1., 1.], [2., 2.], [3., 3.], [4., 4.]]],
            'two directions'  => ['1mm 2mm / 5%', [[1., '5%'], [2., '5%'], [1., '5%'], [2., '5%']]],
            'too many values' => ['1mm 2mm 3mm 4mm 5mm', null],
            'too many slashes' => ['1mm / 2mm / 3mm', null],
            'not valid'       => ['abc', null],
            'half valid'      => ['1mm / abc', null],
        ];
    }

    public function testConvertCornerRadius(): void
    {
        $this->assertSame([1., 1.], $this->converter->convertCornerRadius('1mm'));
        $this->assertSame([1., 2.], $this->converter->convertCornerRadius('1mm 2mm'));
        $this->assertNull($this->converter->convertCornerRadius('1mm 2mm 3mm'));
        $this->assertNull($this->converter->convertCornerRadius(''));
    }
}

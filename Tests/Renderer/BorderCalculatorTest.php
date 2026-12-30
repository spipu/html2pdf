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
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Renderer\BorderCalculator;

class BorderCalculatorTest extends TestCase
{
    public function testGetWidths(): void
    {
        $border = ['l' => ['width' => 1], 't' => ['width' => 2.5], 'r' => ['width' => 0], 'b' => ['width' => 4]];

        $this->assertSame(['l' => 1., 't' => 2.5, 'r' => 0., 'b' => 4.], (new BorderCalculator())->getWidths($border));
    }

    /**
     * The rectangle has a width of 40 mm and a height of 20 mm
     */
    #[DataProvider('radiusProvider')]
    public function testGetRadius(array $corners, array $expected): void
    {
        $border = ['radius' => array_combine(['tl', 'tr', 'br', 'bl'], $corners)];
        $radius = (new BorderCalculator())->getRadius($border, 40., 20.);

        $this->assertEqualsWithDelta(array_combine(['tl', 'tr', 'br', 'bl'], $expected), $radius, 0.0001);
    }

    public static function radiusProvider(): array
    {
        $none = [0, 0];

        return [
            'square' => [[$none, $none, $none, $none], [null, null, null, null]],
            'distances' => [[[5., 4.], $none, [3, 3], $none], [[5., 4.], null, [3., 3.], null]],
            'percentages' => [[['50%', '50%'], $none, $none, ['10%', '10%']], [[20., 10.], null, null, [4., 2.]]],
            'only one direction' => [[[5., 0], [0, 5.], $none, $none], [null, null, null, null]],
            'negative' => [[[-5., -5.], ['-10%', '-10%'], $none, $none], [null, null, null, null]],
            'too big for the width' => [[[30., 5.], [30., 5.], $none, $none], [[20., 10. / 3], [20., 10. / 3], null, null]],
            'too big for the height' => [[[5., 20.], $none, [6., 6.], [5., 20.]], [[2.5, 10.], null, [3., 3.], [2.5, 10.]]],
        ];
    }

    /**
     * A cell without height is smaller than its spacing
     */
    public function testRadiusOfANegativeRectangle(): void
    {
        $none = ['tl' => [0, 0], 'tr' => [0, 0], 'br' => [0, 0], 'bl' => [0, 0]];

        $this->assertSame(
            ['tl' => null, 'tr' => null, 'br' => null, 'bl' => null],
            (new BorderCalculator())->getRadius(['radius' => $none], 40., -0.5)
        );
    }

    public function testRadiusOfAnEmptyRectangle(): void
    {
        $border = ['radius' => array_fill_keys(['tl', 'tr', 'br', 'bl'], [5., 5.])];

        $this->assertSame(
            ['tl' => null, 'tr' => null, 'br' => null, 'bl' => null],
            (new BorderCalculator())->getRadius($border, 0., -1.)
        );
    }

    public function testReduceRadius(): void
    {
        $radius = ['tl' => [5., 5.], 'tr' => [5., 5.], 'br' => null, 'bl' => [5., 5.]];
        $margins = ['l' => 1., 't' => 2., 'r' => 5., 'b' => 3.];

        $this->assertSame(
            ['tl' => [4., 3.], 'tr' => null, 'br' => null, 'bl' => [4., 2.]],
            (new BorderCalculator())->reduceRadius($radius, $margins)
        );
    }

    #[DataProvider('roundedProvider')]
    public function testIsRounded(array $corner, bool $expected): void
    {
        $border = ['radius' => ['tl' => [0, 0], 'tr' => [0, 0], 'br' => $corner, 'bl' => [0, 0]]];

        $this->assertSame($expected, (new BorderCalculator())->isRounded($border));
    }

    public static function roundedProvider(): array
    {
        return [
            'square' => [[0, 0], false],
            'distance' => [[1., 1.], true],
            'percentage' => [['50%', '50%'], true],
            'null percentage' => [['0%', '0%'], false],
            'only one direction' => [[1., 0], false],
        ];
    }
}

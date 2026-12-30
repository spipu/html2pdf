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
use Spipu\Html2Pdf\Renderer\BorderSide;

class BorderSideTest extends TestCase
{
    // left side of a rectangle at (10, 20) with a height of 30: from its bottom to its top
    private const array LEFT = [
        'x' => 10.,
        'y' => 50.,
        'alongX' => 0,
        'alongY' => -1,
        'insideX' => 1,
        'insideY' => 0,
    ];

    // top side of the same rectangle, with a width of 40
    private const array TOP = [
        'x' => 10.,
        'y' => 20.,
        'alongX' => 1,
        'alongY' => 0,
        'insideX' => 0,
        'insideY' => 1,
    ];

    /**
     * The side has a width of 2, the previous one of 3 and the next one of 1
     */
    #[DataProvider('squareProvider')]
    public function testSquareCorners(array $axis, float $length, array $start, array $end, array $line): void
    {
        $side = $this->getSide($axis, $length, []);

        $this->assertFalse($side->hasRoundedStart());
        $this->assertEquals($start, $side->getStartCorner());
        $this->assertEquals($end, $side->getEndCorner());
        $this->assertEquals($line, $side->getLinePoints());
    }

    public static function squareProvider(): array
    {
        return [
            'left' => [self::LEFT, 30., [10, 50], [10, 20], [[10, 47], [10, 21], [12, 21], [12, 47]]],
            'top'  => [self::TOP, 40., [10, 20], [50, 20], [[13, 20], [49, 20], [49, 22], [13, 22]]],
        ];
    }

    /**
     * Horizontal radius of 8 and vertical one of 5 at the start
     */
    #[DataProvider('roundedProvider')]
    public function testRoundedCorner(array $axis, float $length, ?array $inner, array $corner, array $line): void
    {
        $side = $this->getSide($axis, $length, ['start' => [8., 5.], 'startInner' => $inner]);

        $this->assertTrue($side->hasRoundedStart());
        $this->assertNull($side->getStartCorner());
        $this->assertNotNull($side->getEndCorner());
        $this->assertEquals($corner, $side->getCornerPoints());
        $this->assertEquals($line, $side->getLinePoints());
    }

    public static function roundedProvider(): array
    {
        return [
            'left' => [
                self::LEFT,
                30.,
                [6., 2.],
                [[18, 50], [10, 45], [18, 47], [12, 45], [18, 45]],
                [[10, 45], [10, 21], [12, 21], [12, 45]],
            ],
            'top' => [
                self::TOP,
                40.,
                [5., 3.],
                [[10, 25], [18, 20], [13, 25], [18, 22], [18, 25]],
                [[18, 20], [49, 20], [49, 22], [18, 22]],
            ],
            'without internal radius' => [
                self::TOP,
                40.,
                null,
                [[10, 25], [18, 20], [13, 22], [18, 25]],
                [[18, 20], [49, 20], [49, 22], [13, 22]],
            ],
        ];
    }

    #[DataProvider('visibleProvider')]
    public function testIsVisible(float $width, array $color, bool $expected): void
    {
        $border = ['width' => $width, 'type' => 'solid', 'color' => $color];
        $radius = ['start' => null, 'end' => null, 'startInner' => null, 'endInner' => null];

        $this->assertSame($expected, (new BorderSide(self::TOP, 40., $border, $border, $border, $radius))->isVisible());
    }

    public static function visibleProvider(): array
    {
        return [
            'visible'     => [1., [0., 0., 0.], true],
            'no width'    => [0., [0., 0., 0.], false],
            'transparent' => [1., [null, null, null], false],
        ];
    }

    private function getSide(array $axis, float $length, array $radius): BorderSide
    {
        $getBorder = static fn (float $width): array => ['width' => $width, 'type' => 'solid', 'color' => [0., 0., 0.]];
        $none = ['start' => null, 'end' => null, 'startInner' => null, 'endInner' => null];

        return new BorderSide($axis, $length, $getBorder(2.), $getBorder(3.), $getBorder(1.), $radius + $none);
    }
}

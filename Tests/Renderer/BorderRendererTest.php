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
use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\BorderRenderer;
use Spipu\Html2Pdf\Renderer\BorderSide;

class BorderRendererTest extends TestCase
{
    private const float DELTA = 0.00001;

    /**
     * The configuration of TCPDF must be loaded before its class
     */
    public static function setUpBeforeClass(): void
    {
        class_exists(Html2Pdf::class);
    }

    /**
     * The dashes start from the middle of the side, and the last ones end with it
     */
    #[DataProvider('dashProvider')]
    public function testDashes(bool $isVertical, string $type, float $width, float $length, array $expected): void
    {
        $polygons = $this->drawSide($isVertical, $type, $width, $length, [5., 5.], [5., 5.]);

        $dashes = [];
        foreach ($polygons as $points) {
            $this->assertCount(8, $points);
            [$along, $inside] = $this->splitPoints($points, $isVertical);
            $this->assertEqualsWithDelta([0., $width], [min($inside), max($inside)], self::DELTA);
            $dashes[] = [min($along), max($along)];
        }
        sort($dashes);

        $this->assertEqualsWithDelta($expected, $dashes, self::DELTA);
    }

    /**
     * The side has a radius of 5 at its two ends: the dashes are between them
     */
    public static function dashProvider(): array
    {
        $cases = [
            'dashed'       => ['dashed', 1., 32., [[5., 5.5], [8.5, 11.5], [14.5, 17.5], [20.5, 23.5], [26.5, 27.]]],
            'dotted'       => ['dotted', 1., 15., [[5., 6.], [7., 8.], [9., 10.]]],
            'large border' => ['dotted', 2., 20., [[5., 7.], [9., 11.], [13., 15.]]],
            'too short'    => ['dashed', 4., 15., []],
            'no space'     => ['dashed', 1., 10., []],
        ];

        $result = [];
        foreach ($cases as $name => $case) {
            $result['horizontal '.$name] = [false, ...$case];
            $result['vertical '.$name] = [true, ...$case];
        }

        return $result;
    }

    /**
     * A square corner is always filled, whatever the place of the dashes
     */
    #[DataProvider('cornerProvider')]
    public function testSquareCorners(?array $startRadius, ?array $endRadius, array $expected): void
    {
        $polygons = $this->drawSide(false, 'dashed', 1., 20., $startRadius, $endRadius);

        $corners = array_values(array_filter($polygons, static fn (array $points): bool => (count($points) === 6)));

        $this->assertEqualsWithDelta($expected, $corners, self::DELTA);
    }

    public static function cornerProvider(): array
    {
        $start = [0., 0., 1., 0., 1., 1.];
        $end = [19., 0., 20., 0., 19., 1.];

        return [
            'two square corners' => [null, null, [$start, $end]],
            'rounded start'      => [[5., 5.], null, [$end]],
            'rounded end'        => [null, [5., 5.], [$start]],
            'rounded corners'    => [[5., 5.], [5., 5.], []],
        ];
    }

    public function testSolidSide(): void
    {
        $this->assertEqualsWithDelta(
            [[0., 0., 1., 0., 19., 0., 20., 0., 19., 1., 1., 1.]],
            $this->drawSide(false, 'solid', 1., 20., null, null),
            self::DELTA
        );
    }

    /**
     * Polygons drawn for a side that starts at (0, 0), with borders of the same width next to it
     *
     * @return array<int, float[]>
     */
    private function drawSide(bool $isVertical, string $type, float $width, float $length, ?array $startRadius, ?array $endRadius): array
    {
        $axis = ['x' => 0., 'y' => 0., 'alongX' => 1, 'alongY' => 0, 'insideX' => 0, 'insideY' => 1];
        if ($isVertical) {
            $axis = ['x' => 0., 'y' => 0., 'alongX' => 0, 'alongY' => 1, 'insideX' => 1, 'insideY' => 0];
        }
        $border = ['width' => $width, 'type' => $type, 'color' => [0., 0., 0.]];
        $innerRadius = [5. - $width, 5. - $width];
        $radius = [
            'start'      => $startRadius,
            'end'        => $endRadius,
            'startInner' => (($startRadius === null) ? null : $innerRadius),
            'endInner'   => (($endRadius === null) ? null : $innerRadius),
        ];

        $polygons = [];
        $pdf = $this->createStub(TcpdfProxy::class);
        $pdf->method('Polygon')->willReturnCallback(
            static function (array $points) use (&$polygons): void {
                $polygons[] = $points;
            }
        );
        (new BorderRenderer($pdf))->drawSide(new BorderSide($axis, $length, $border, $border, $border, $radius));

        return $polygons;
    }

    /**
     * @return array{0: float[], 1: float[]} positions along the side, then towards the inside
     */
    private function splitPoints(array $points, bool $isVertical): array
    {
        $positions = [[], []];
        foreach ($points as $index => $position) {
            $positions[$index % 2][] = $position;
        }
        if ($isVertical) {
            return array_reverse($positions);
        }

        return $positions;
    }
}

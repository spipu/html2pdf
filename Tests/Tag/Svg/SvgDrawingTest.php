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

namespace Spipu\Html2Pdf\Tests\Tag\Svg;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Two ways to write the same drawing give the same PDF
 */
class SvgDrawingTest extends AbstractTest
{
    #[DataProvider('pathProvider')]
    public function testPath(string $path, string $expected): void
    {
        $format = '<path style="fill:#FF0000;stroke:#0000FF" d="%s"></path>';

        $this->assertSameDrawing(sprintf($format, $expected), sprintf($format, $path));
    }

    public static function pathProvider(): array
    {
        return [
            'end of a relative path'      => ['M 10 10 l 5 0 m 10 20 l 30 0 l 0 30 z l -5 5', 'M 10 10 L 15 10 M 25 30 L 55 30 L 55 60 L 25 30 L 20 35'],
            'lines without letter'        => ['M 10 10 50 20 80 80', 'M 10 10 L 50 20 L 80 80'],
            'relative without letter'     => ['m 10 10 40 10 30 60', 'M 10 10 L 50 20 L 80 80'],
            'without separator'           => ['M10 10h10v10zm5 5l-10-10', 'M 10 10 L 20 10 L 20 20 L 10 10 M 15 15 L 5 5'],
            'decimals without separator'  => ['M.5.5L10.5.25', 'M 0.5 0.5 L 10.5 0.25'],
            'flags without separator'     => ['M10 10a5 5 0 0110 10', 'M 10 10 A 5 5 0 0 1 20 20'],
            'exponent and units'          => ['M1e1,10 L 20 mm 10mm', 'M 10 10 L 20mm 10mm'],
            'one direction point'         => ['M 0 0 Q 30 60 60 0', 'M 0 0 C 20 40 40 40 60 0'],
            'relative direction point'    => ['M 10 10 q 30 60 60 0', 'M 10 10 C 30 50 50 50 70 10'],
            'continued curve'             => ['M 0 0 C 10 10 20 10 30 0 S 50 -10 60 0', 'M 0 0 C 10 10 20 10 30 0 C 40 -10 50 -10 60 0'],
            'relative continued curve'    => ['M 0 0 c 10 10 20 10 30 0 s 20 -10 30 0', 'M 0 0 C 10 10 20 10 30 0 C 40 -10 50 -10 60 0'],
            'nothing to continue'         => ['M 10 10 S 50 40 60 0', 'M 10 10 C 10 10 50 40 60 0'],
            'continued direction point'   => ['M 0 0 Q 30 60 60 0 T 120 0', 'M 0 0 Q 30 60 60 0 Q 90 -60 120 0'],
            'relative continued point'    => ['M 0 0 q 30 60 60 0 t 60 0', 'M 0 0 Q 30 60 60 0 Q 90 -60 120 0'],
            'no point to continue'        => ['M 10 10 T 40 40', 'M 10 10 Q 10 10 40 40'],
            'not the same kind of curve'  => ['M 0 0 C 10 10 20 10 30 0 T 60 0', 'M 0 0 C 10 10 20 10 30 0 Q 30 0 60 0'],
            'arc without radius'          => ['M 10 10 A 0 5 0 0 1 50 50', 'M 10 10 L 50 50'],
            'arc turned by half a turn'   => ['M 10 10 A 40 20 180 0 1 50 30', 'M 10 10 A 40 20 0 0 1 50 30'],
            'arc with a too small radius' => ['M 10 10 A 1 1 0 0 1 50 10', 'M 10 10 A 20 20 0 0 1 50 10'],
        ];
    }

    #[DataProvider('pointsProvider')]
    public function testPoints(string $content, string $path): void
    {
        $this->assertSameDrawing('<path style="stroke:#0000FF" d="'.$path.'"></path>', $content);
    }

    public static function pointsProvider(): array
    {
        $polygon = '<polygon style="stroke:#0000FF" points="%s"></polygon>';
        $polyline = '<polyline style="stroke:#0000FF" points="%s"></polyline>';

        return [
            'polygon'                   => [sprintf($polygon, '10,10 50,10 50,40'), 'M 10 10 L 50 10 L 50 40 z'],
            'polyline'                  => [sprintf($polyline, '10,10 50,10 50,40'), 'M 10 10 L 50 10 L 50 40'],
            'units'                     => [sprintf($polyline, "10mm 5%\n , 20mm,10%"), 'M 10mm 5% L 20mm 10%'],
            'without separator'         => [sprintf($polygon, '10-5.5.5 20 30'), 'M 10 -5.5 L 0.5 20 z'],
            'lone last coordinate'      => [sprintf($polygon, '10 10 50 10 50'), 'M 10 10 L 50 10 z'],
        ];
    }

    public function testInvalidPoints(): void
    {
        foreach (['', '5', '10 10 a 20', '10 10 5em 20'] as $points) {
            $result = $this->draw('<polygon style="stroke:#0000FF" points="'.$points.'"></polygon>');

            $this->assertDoesNotMatchRegularExpression('/ [ml]$/m', $result);
        }
    }

    /**
     * A quarter turn swaps the two radius of the ellipse: the points of the arc are the same
     */
    public function testArcRotation(): void
    {
        $format = '<path style="stroke:#0000FF" d="M 10 50 A %s 0 1 70 50"></path>';

        $points = [];
        foreach (['20 40 0', '40 20 90', '40 20 0'] as $arc) {
            preg_match_all('/([\d.]+ [\d.]+) c$/m', $this->draw(sprintf($format, $arc)), $matches);
            $this->assertCount(8, $matches[1]);
            $points[] = $matches[1];
        }

        $this->assertSame($points[0], $points[1]);
        $this->assertNotSame($points[0], $points[2]);
    }

    #[DataProvider('styleProvider')]
    public function testStyle(string $content, string $expected): void
    {
        $this->assertSameDrawing($expected, $content);
    }

    public static function styleProvider(): array
    {
        $rect = '<rect x="10" y="10" w="20" h="20" style="%s"></rect>';
        $line = '<line x1="0" y1="0" x2="50" y2="50" style="%s"></line>';
        $group = '<g style="fill:#FF0000;stroke:#0000FF">%s</g>';

        return [
            'no fill in a group'   => [
                sprintf($group, sprintf($rect, 'fill:none')),
                sprintf($group, '').sprintf($rect, 'stroke:#0000FF'),
            ],
            'no stroke in a group' => [
                sprintf($group, sprintf($rect, 'stroke:none')),
                sprintf($group, '').sprintf($rect, 'fill:#FF0000'),
            ],
        ];
    }

    /**
     * A path without color ends with the "n" operator: nothing is drawn
     */
    public function testNothingToDraw(): void
    {
        foreach (['<rect x="1" y="1" w="9" h="9" style="fill:none"></rect>', '<line x2="50" y2="50" style="stroke:none"></line>'] as $content) {
            $result = $this->draw($content);

            $this->assertMatchesRegularExpression('/ l\nn$/m', $result);
            $this->assertDoesNotMatchRegularExpression('/ l\n[SfB]$/m', $result);
        }
    }

    /**
     * The opacity is only the one of the inside of its shape
     */
    public function testOpacity(): void
    {
        $rect = '<rect x="1" y="1" w="9" h="9" style="fill:#FF0000;%s"></rect>';
        $result = $this->draw(sprintf($rect, 'fill-opacity:0').sprintf($rect, 'fill-opacity:0.5').sprintf($rect, ''));

        preg_match_all('/\/CA ([\d.]+) \/ca ([\d.]+)/', $result, $states, PREG_SET_ORDER);
        $this->assertSame(['0.000000', '0.500000', '1.000000'], $this->getSortedValues(array_column($states, 2)));
        $this->assertSame(['1.000000'], $this->getSortedValues(array_column($states, 1)));

        // the state used before each shape
        preg_match_all('/\/GS(\d+) gs(?=(?:(?! gs).)*? l\nf$)/ms', $result, $matches);
        $this->assertCount(3, $matches[1]);
        $this->assertCount(3, array_unique($matches[1]));
    }

    private function getSortedValues(array $values): array
    {
        $values = array_values(array_unique($values));
        sort($values);

        return $values;
    }

    private function assertSameDrawing(string $expected, string $content): void
    {
        preg_match_all('/^.* (?:m|l|c|rg|RG|w)$|^[SfBn]$/m', $this->draw($expected), $expectedOperators);
        preg_match_all('/^.* (?:m|l|c|rg|RG|w)$|^[SfBn]$/m', $this->draw($content), $operators);

        $this->assertNotSame([], $expectedOperators[0]);
        $this->assertSame($expectedOperators[0], $operators[0]);
    }

    private function draw(string $content): string
    {
        $this->setUp();
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><draw style="width:100mm;height:100mm">'.$content.'</draw></page>');

        return $object->output('test.pdf', 'S');
    }
}

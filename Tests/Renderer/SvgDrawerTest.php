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
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Renderer\SvgDrawer;
use Spipu\Html2Pdf\Renderer\SvgMatrix;
use Spipu\Html2Pdf\Renderer\SvgPathDrawer;

/**
 * The page has a height of 100, and its unit is the one of the PDF: only the vertical direction changes
 */
class SvgDrawerTest extends TestCase
{
    private const array NO_STYLE = [
        'fill' => null,
        'fill-opacity' => null,
        'stroke' => null,
        'stroke-width' => 1.,
    ];

    /**
     * @var string[]
     */
    private array $commands = [];

    private SvgDrawer $drawer;

    /**
     * The configuration of TCPDF must be loaded before its class
     */
    public static function setUpBeforeClass(): void
    {
        class_exists(Html2Pdf::class);
    }

    protected function setUp(): void
    {
        $pdf = $this->createStub(TcpdfProxy::class);
        $pdf->method('getK')->willReturn(1.);
        $pdf->method('getH')->willReturn(100.);
        $pdf->method('getAlpha')->willReturn(['ca' => 1.]);
        $pdf->method('addCommand')->willReturnCallback(function (string $command): void {
            $this->commands[] = $command;
        });

        $this->commands = [];
        $this->drawer = new SvgDrawer($pdf);
    }

    public function testShapes(): void
    {
        $this->drawer->drawRect(10., 20., 30., 40., 'F');
        $this->drawer->drawLine(1., 2., 3., 4., 'D');

        $expected = ['10.00 80.00 m', '40.00 80.00 l', '40.00 40.00 l', '10.00 40.00 l', '10.00 80.00 l', 'f'];
        $this->assertSame([...$expected, '1.00 98.00 m', '3.00 96.00 l', 'S'], $this->commands);
    }

    /**
     * The transformation of a tag is applied before the ones of its parents
     */
    public function testTransforms(): void
    {
        $this->drawer->addTransform(new SvgMatrix(1., 0., 0., 1., 10., 0.));
        $this->drawer->addTransform(new SvgMatrix(2., 0., 0., 2.));
        $this->drawer->addTransform(null);
        $this->drawer->moveTo(5., 5.);
        $this->drawer->removeTransform();
        $this->drawer->removeTransform();
        $this->drawer->moveTo(5., 5.);
        $this->drawer->removeTransform();
        $this->drawer->moveTo(5., 5.);

        $this->assertSame(['20.00 90.00 m', '15.00 95.00 m', '5.00 95.00 m'], $this->commands);
    }

    #[DataProvider('styleProvider')]
    public function testStyle(array $styles, string $expected, string $command): void
    {
        $style = $this->drawer->setStyle($styles + self::NO_STYLE);
        $this->drawer->endPath($style);

        $this->assertSame($expected, $style);
        $this->assertSame([$command], $this->commands);
    }

    public static function styleProvider(): array
    {
        $color = [255., 0., 0.];
        $none = [null, null, null];

        return [
            'not given'        => [[], '', 'S'],
            'fill'             => [['fill' => $color], 'F', 'f'],
            'stroke'           => [['stroke' => $color], 'D', 'S'],
            'fill and stroke'  => [['fill' => $color, 'stroke' => $color], 'FD', 'B'],
            'stroke, no fill'  => [['fill' => $none, 'stroke' => $color], 'D', 'S'],
            'nothing'          => [['fill' => $none], 'N', 'n'],
            'stroke without width' => [['stroke' => $color, 'stroke-width' => 0.], 'N', 'n'],
        ];
    }

    #[DataProvider('pathProvider')]
    public function testPath(array $actions, array $expected): void
    {
        (new SvgPathDrawer($this->drawer))->draw($actions, 'D');

        $this->assertSame([...$expected, 'S'], $this->commands);
    }

    public static function pathProvider(): array
    {
        return [
            'lines'          => [
                [['M', 10., 10.], ['h', 5.], ['v', 5.], ['l', -5., 5.], ['z'], ['H', 1.], ['V', 2.]],
                ['10.00 90.00 m', '15.00 90.00 l', '15.00 85.00 l', '10.00 80.00 l', '10.00 90.00 l', '1.00 90.00 l', '1.00 98.00 l'],
            ],
            'continued curve' => [
                [['M', 0., 0.], ['C', 0., 5., 5., 10., 10., 10.], ['s', 10., 5., 10., 10.]],
                ['0.00 100.00 m', '0.00 95.00 5.00 90.00 10.00 90.00 c', '15.00 90.00 20.00 85.00 20.00 80.00 c'],
            ],
            'one direction'  => [
                [['M', 0., 0.], ['q', 30., 60., 60., 0.], ['t', 60., 0.]],
                ['0.00 100.00 m', '20.00 60.00 40.00 60.00 60.00 100.00 c', '80.00 140.00 100.00 140.00 120.00 100.00 c'],
            ],
            'no radius'      => [
                [['M', 0., 0.], ['a', 0., 5., 0., 0, 1, 10., 10.]],
                ['0.00 100.00 m', '10.00 90.00 l'],
            ],
        ];
    }

    /**
     * Half of a circle with a radius of 10: its top is at the vertical position 0
     */
    public function testArc(): void
    {
        (new SvgPathDrawer($this->drawer))->draw([['M', 0., 10.], ['A', 10., 10., 0., 0, 1, 20., 10.]], 'D');

        $this->assertCount(10, $this->commands);
        $this->assertStringEndsWith(' 10.00 100.00 c', $this->commands[4]);
        $this->assertStringEndsWith(' 20.00 90.00 c', $this->commands[8]);
    }

    public function testUnknownAction(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('[b] is unknown');

        (new SvgPathDrawer($this->drawer))->draw([['M', 0., 0.], ['b']], 'D');
    }
}

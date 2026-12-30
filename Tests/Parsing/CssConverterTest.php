<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\Parsing;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Tests\TestCase\CssConverterTestCase;

class CssConverterTest extends CssConverterTestCase
{
    #[DataProvider('convertToMMProvider')]
    public function testConvertToMM(string $css, float $old, ?float $expected): void
    {
        $result = $this->cssConverter->convertToMM($css, $old);

        $this->assertSame($expected, $result);
    }

    public static function convertToMMProvider(): array
    {
        return [
            ['100mm',   0., 100.],
            ['100px',   0., 25.4 / 96. * 100],
            ['100',     0., 25.4 / 96. * 100],
            ['100pt',   0., 25.4 / 72. * 100],
            ['100in',   0., 25.4 * 100],
            ['10%',   100., 10.],
            ['100cm',   0., null],
            ['10MM',    0., 10.],
            [' 10mm ',  0., 10.],
            ['-1.5mm',  0., -1.5],
            ['.5mm',    0., 0.5],
            ['+5mm',    0., 5.],
            ['2e1mm',   0., 20.],
            ['1e-5',    0., 25.4 / 96. * 1e-5],
            ['1.0E-7',  0., 25.4 / 96. * 1e-7],
            ['10 mm',   0., null],
            ['1-2mm',   0., null],
            ['.',       0., null],
            ['mm',      0., null],
            ['',        0., null],
            ['abc',     0., null],
        ];
    }

    public function testConvertToMMFromFloat(): void
    {
        $this->assertEquals(25.4 / 96. * 10., $this->cssConverter->convertToMM(10.));
        $this->assertEquals(25.4 / 96. * 1e-7, $this->cssConverter->convertToMM(1e-7));
    }

    #[DataProvider('convertToRadiusProvider')]
    public function testConvertToRadius(string $css, array $expected): void
    {
        $result = $this->cssConverter->convertToRadius($css);

        $this->assertEquals(count($expected), count($result));

        for ($i = 0; $i < count($result); $i++) {
            $this->assertEquals($expected[$i], $result[$i]);
        }
    }

    public static function convertToRadiusProvider(): array
    {
        return [
            ['100mm',           [100]],
            ['100mm 10mm',      [100, 10]],
            ['100mm  10mm ',    [100, 10]],
            ['100mm 10cm 10mm', [100, 10]],
            ['1mm 2mm 3mm 4mm', [1, 2, 3, 4]],
            ['50%',             ['50%']],
            ['10% 5mm',         ['10%', 5]],
            ['abc%',            []],
        ];
    }

    #[DataProvider('convertFontWeightProvider')]
    public function testConvertFontWeight(string $css, ?bool $expected): void
    {
        $this->assertSame($expected, $this->cssConverter->convertFontWeight($css));
    }

    public static function convertFontWeightProvider(): array
    {
        return [
            ['bold',    true],
            [' Bold ',  true],
            ['bolder',  true],
            ['600',     true],
            ['700',     true],
            ['1000',    true],
            ['normal',  false],
            ['lighter', false],
            ['400',     false],
            ['599',     false],
            ['inherit', null],
            ['gras',    null],
            ['0',       null],
            ['1001',    null],
            ['',        null],
        ];
    }

    #[DataProvider('convertFontStyleProvider')]
    public function testConvertFontStyle(string $css, ?bool $expected): void
    {
        $this->assertSame($expected, $this->cssConverter->convertFontStyle($css));
    }

    public static function convertFontStyleProvider(): array
    {
        return [
            ['italic',  true],
            [' Italic', true],
            ['oblique', true],
            ['normal',  false],
            ['inherit', null],
            ['',        null],
        ];
    }

    #[DataProvider('convertToColorProvider')]
    public function testConvertToColor(string $css, ?array $expected): void
    {
        $this->assertEqualsWithDelta($expected, $this->cssConverter->convertToColor($css), 0.001);
    }

    public static function convertToColorProvider(): array
    {
        return [
            ['transparent',                 [null, null, null]],
            ['aliceblue',                   [240, 248, 255]],
            [' AliceBlue ',                 [240, 248, 255]],
            ['#F0A050',                     [240, 160, 80]],
            ['#FA5',                        [255, 170, 85]],
            ['rgb(  50, 100, 150)',         [50, 100, 150]],
            ['rgb( 10%, 20%, 30%)',         [25.5, 51, 76.5]],
            ['rgb(1, 2, 3)',                [1, 2, 3]],
            ['rgb(0.2, 0.4, 1)',            [0.2, 0.4, 1]],
            ['rgb(300, 256, 200%)',         [255, 255, 255]],
            ['rgba(50, 100, 150, 1)',       [50, 100, 150]],
            ['rgba(255, 0, 0, 0.5)',        [255, 127.5, 127.5]],
            ['RGBA(255,0,0,50%)',           [255, 127.5, 127.5]],
            ['rgba(1, 1, 1, 100%)',         [1, 1, 1]],
            ['rgba(0, 0, 0, .1)',           [229.5, 229.5, 229.5]],
            ['rgba(255, 0, 0, 0)',          [null, null, null]],
            ['rgba(255, 0, 0, 2)',          [255, 0, 0]],
            ['cmyk(255, 255, 255, 255)',    [100, 100, 100, 100]],
            ['cmyk(10%, 20%, 30%, 40%)',    [10, 20, 30, 40]],
            ['cmyk(0.2, 0.4, 0.6, 0.8)',    [20, 40, 60, 80]],
            ['blakc',                       null],
            ['inherit',                     null],
            ['#12',                         null],
            ['rgb(1, 2)',                   null],
            ['',                            null],
        ];
    }

    #[DataProvider('convertBackgroundColorProvider')]
    public function testConvertBackgroundColor(string $css, ?array $expected): void
    {
        $this->assertSame($expected, $this->cssConverter->convertBackgroundColor($css, [1., 2., 3.]));
    }

    public static function convertBackgroundColorProvider(): array
    {
        return [
            'color'       => ['red', [255., 0., 0.]],
            'transparent' => ['transparent', null],
            'ignored'     => ['blakc', [1., 2., 3.]],
        ];
    }

    #[DataProvider('convertImageProvider')]
    public function testConvertImage(string $css, ?string $expected): void
    {
        $this->assertSame($expected, $this->cssConverter->convertImage($css));
    }

    public static function convertImageProvider(): array
    {
        return [
            'no quote'      => ['url(a b.png)', 'a b.png'],
            'simple quotes' => ["url('a.png')", 'a.png'],
            'double quotes' => ['URL( "a.png" )', 'a.png'],
            'data'          => ['url(data:image/png;base64,AA+/==)', 'data:image/png;base64,AA+/=='],
            'none'          => ['none', null],
            'empty'         => ['url()', null],
            'empty quotes'  => ["url('')", null],
            'not an url'    => ['a.png', null],
        ];
    }

    #[DataProvider('convertBackgroundSizeProvider')]
    public function testConvertBackgroundSize(string $css, string|array|null $expected): void
    {
        $this->assertSame($expected, $this->cssConverter->convertBackgroundSize($css));
    }

    public static function convertBackgroundSizeProvider(): array
    {
        return [
            'contain'               => ['contain', 'contain'],
            'cover'                 => [' COVER ', 'cover'],
            'auto'                  => ['auto', null],
            'auto auto'             => ['auto auto', null],
            'width'                 => ['20mm', [20., null]],
            'width and height'      => ['1in  10mm', [25.4, 10.]],
            'width in percent'      => ['50%', ['50%', null]],
            'percent and distance'  => ['12.5% 10mm', ['12.5%', 10.]],
            'height'                => ['auto 10mm', [null, 10.]],
            'empty'                 => ['', null],
            'null'                  => ['0', null],
            'negative'              => ['-10mm', null],
            'negative height'       => ['10mm -1%', null],
            'infinite'              => ['1e999%', null],
            'infinite height'       => ['10mm 1e999mm', null],
            'unknown'               => ['big', null],
            'contain with a size'   => ['contain 10mm', null],
            'too many values'       => ['10mm 10mm 10mm', null],
        ];
    }

    #[DataProvider('convertBackgroundPositionProvider')]
    public function testConvertBackgroundPosition(string $css, ?array $expected): void
    {
        $this->assertEquals($expected, $this->cssConverter->convertBackgroundPosition($css));
    }

    public static function convertBackgroundPositionProvider(): array
    {
        return [
            'keywords'        => ['right bottom', ['100%', '100%']],
            'reversed'        => ['Bottom left', ['0%', '100%']],
            'top'             => ['top', ['50%', '0%']],
            'bottom'          => ['bottom', ['50%', '100%']],
            'left'            => ['left', ['0%', '50%']],
            'center'          => ['center', ['50%', '50%']],
            'top center'      => ['top center', ['50%', '0%']],
            'center bottom'   => ['center bottom', ['50%', '100%']],
            'center right'    => ['center right', ['100%', '50%']],
            'distance first'  => ['5mm top', [5., '0%']],
            'percentages'     => ['20% -5%', ['20%', '-5%']],
            'vertical first'  => ['top 5mm', null],
            'same direction'  => ['left right', null],
            'distances'       => ['5mm 10mm', [5., 10.]],
            'zero x'          => ['0 10mm', [0., 10.]],
            'zero y'          => ['10mm 0px', [10., 0.]],
            'zero x and y'    => ['0 0', [0., 0.]],
            'zero alone'      => ['0', [0., '50%']],
            'several spaces'  => ["0  \t 10mm ", [0., 10.]],
            'empty'           => ['', null],
            'unknown'         => ['big 10mm', null],
            'too many values' => ['1mm 2mm 3mm', null],
        ];
    }

    #[DataProvider('convertBackgroundProvider')]
    public function testConvertBackground(string $css, ?array $expected): void
    {
        $value = ['position' => null];
        $this->cssConverter->convertBackground($css, $value);
        $this->assertEquals($expected, $value['position']);
    }

    public static function convertBackgroundProvider(): array
    {
        return [
            'distances'         => ['url(a.png) no-repeat 5mm 10mm', [5., 10.]],
            'zero x'            => ['url(a.png) no-repeat 0 10mm', [0., 10.]],
            'zero y'            => ['url(a.png) 10mm 0', [10., 0.]],
            'image at the end'  => ['5mm 10mm url(a.png)', [5., 10.]],
            'zero alone'        => ['url(a.png) no-repeat 0', [0., '50%']],
            'several spaces'    => ["#FF0000  0 \t 10mm", [0., 10.]],
        ];
    }
}

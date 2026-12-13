<?php

namespace Spipu\Html2Pdf\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Tests\TestCase\CssConverterTestCase;

/**
 * Class CssConverterTest
 */
class CssConverterTest extends CssConverterTestCase
{
    #[DataProvider('convertToMMProvider')]
    public function testConvertToMM(string $css, float $old, ?float $expected): void
    {
        $result = $this->cssConverter->convertToMM($css, $old);

        $this->assertEquals($expected, $result);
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
        return array(
            array('100mm',           array(100)),
            array('100mm 10mm',      array(100, 10)),
            array('100mm  10mm ',    array(100, 10)),
            array('100mm 10cm 10mm', array(100, 10)),
            array('1mm 2mm 3mm 4mm', array(1, 2, 3, 4)),
        );
    }

    #[DataProvider('convertToColorProvider')]
    public function testConvertToColor(string $css, bool $expectedRes, array $expectedColor): void
    {
        $res = true;
        $resultColor = $this->cssConverter->convertToColor($css, $res);

        $this->assertEquals($expectedRes, $res);
        $this->assertEquals(count($expectedColor), count($resultColor));

        for ($i = 0; $i < count($resultColor); $i++) {
            if (is_null($expectedColor[$i])) {
                $this->assertNull($resultColor[$i]);
            } else {
                $this->assertEquals($expectedColor[$i], $resultColor[$i]);
            }
        }
    }

    public static function convertToColorProvider(): array
    {
        return array(
            array('transparent',              true,  array(null, null, null)),
            array('aliceblue',                true,  array( 240,  248,  255)),
            array('#F0A050',                  true,  array( 240,  160,   80)),
            array('#FA5',                     true,  array( 255,  170,   85)),
            array('rgb(  50, 100, 150)',      true,  array(  50,  100,  150)),
            array('rgb( 10%, 20%, 30%)',      true,  array(25.5,   51, 76.5)),
            array('rgb( 0.2, 0.4, 0.6)',      true,  array(  51,  102,  153)),
            array('cmyk(255, 255, 255, 255)', true,  array( 100,  100,  100, 100)),
            array('cmyk(10%, 20%, 30%, 40%)', true,  array(  10,   20,   30,  40)),
            array('cmyk(0.2, 0.4, 0.6, 0.8)', true,  array(  20,   40,   60,  80)),
            array('blakc',                    false, array(   0,    0,    0)),
        );
    }
}

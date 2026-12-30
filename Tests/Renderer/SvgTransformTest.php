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
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\SvgValueParser;
use Spipu\Html2Pdf\Renderer\SvgTransform;

class SvgTransformTest extends TestCase
{
    /**
     * The drawing has a width and a height of 100 mm
     */
    #[DataProvider('transformProvider')]
    public function testTransform(string $transform, ?array $expected): void
    {
        $result = (new SvgTransform(new CssConverter(), new SvgValueParser()))->getMatrix($transform, 100., 100.);

        $this->assertArraySame($expected, (($result === null) ? null : array_values(get_object_vars($result))));
    }

    private function assertArraySame(?array $expected, ?array $result): void
    {
        if (is_array($expected)) {
            foreach ($expected as $key => $value) {
                $expected[$key] = round($value, 5);
            }
        }

        if (is_array($result)) {
            foreach ($result as $key => $value) {
                $result[$key] = round($value, 5);
            }
        }

        $this->assertEquals($expected, $result);
    }

    public static function transformProvider(): array
    {
        return [
            [
                '',
                null
            ],
            [
                'no instruction',
                null
            ],
            [
                'foo(1,2)',
                null
            ],
            [
                'before scale( 0.1 , 0.2 ) after',
                [
                    0.1,  0.,
                    0.,   0.2,
                    0.,   0.
                ]
            ],
            [
                'scale(0.1,0.2)',
                [
                    0.1, 0.,
                    0.,  0.2,
                    0.,  0.
                ]
            ],
            [
                'scale(0.1)',
                [
                    0.1, 0.,
                    0.,  0.1,
                    0.,  0.
                ]
            ],
            [
                'scale(,)',
                [
                    1., 0.,
                    0., 1.,
                    0., 0.
                ]
            ],
            [
                'scale()',
                [
                    1., 0.,
                    0., 1.,
                    0., 0.
                ]
            ],
            [
                'translate()',
                [
                    1., 0.,
                    0., 1.,
                    0., 0.
                ]
            ],
            [
                'translate(10mm)',
                [
                    1.,  0.,
                    0.,  1.,
                    10., 0.
                ]
            ],
            [
                'translate(10mm, 20mm)',
                [
                    1.,  0.,
                    0.,  1.,
                    10., 20.
                ]
            ],
            [
                'rotate()',
                [
                    1., 0.,
                    0., 1.,
                    0., 0.
                ]
            ],
            [
                'translate(10mm-5mm)',
                [
                    1.,  0.,
                    0.,  1.,
                    10., -5.
                ]
            ],
            [
                'translate(10mm 5mm)',
                [
                    1.,  0.,
                    0.,  1.,
                    10., 5.
                ]
            ],
            [
                " translate(\t10%  5mm ) scale(2 3)",
                [
                    2.,  0.,
                    0.,  3.,
                    10., 5.
                ]
            ],
            [
                'rotate(90)',
                [
                    0.,  1.,
                    -1., 0.,
                    0., 0.
                ]
            ],
            [
                'rotate(180)',
                [
                    -1.,  0.,
                    0.,  -1.,
                    0.,   0.
                ]
            ],
            [
                'rotate(180, 10mm, 10mm)',
                [
                    -1.,   0.,
                    0.,   -1.,
                    20.,   20.
                ]
            ],
            [
                'skewx()',
                [
                    1., 0.,
                    0., 1.,
                    0., 0.
                ]
            ],
            [
                'skewx(45)',
                [
                    1., 0.,
                    1., 1.,
                    0., 0.
                ]
            ],
            [
                'skewy()',
                [
                    1., 0.,
                    0., 1.,
                    0., 0.
                ]
            ],
            [
                'skewy(45)',
                [
                    1., 1.,
                    0., 1.,
                    0., 0.
                ]
            ],
            [
                'matrix()',
                [
                    0., 0.,
                    0., 0.,
                    0., 0.
                ]
            ],
            [
                'matrix(1,2,3,4,5%,6%)',
                [
                    1., 2.,
                    3., 4.,
                    5., 6.
                ]
            ],
        ];
    }
}

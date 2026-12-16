<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\Renderer;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Tests\TestCase\SvgRendererTestCase;

class SvgRendererTest extends SvgRendererTestCase
{
    /**
     * Test IsDrawing Exception
     */
    public function testIsDrawingException(): void
    {
        $this->expectException(HtmlParsingException::class);
        $properties = [
            'x' => 0.,
            'y' => 0.,
            'w' => 100.,
            'h' => 100.,
        ];

        $this->svgRenderer->startDrawing($properties);
        $this->svgRenderer->startDrawing($properties);
    }

    /**
     * Test IsDrawing
     */
    public function testIsDrawingOk(): void
    {
        $properties = [
            'x' => 0.,
            'y' => 0.,
            'w' => 100.,
            'h' => 100.,
        ];

        $this->assertFalse($this->svgRenderer->isDrawing());
        $this->svgRenderer->startDrawing($properties);
        $this->assertTrue($this->svgRenderer->isDrawing());
        $this->svgRenderer->stopDrawing();
        $this->assertFalse($this->svgRenderer->isDrawing());
    }

    /**
     * Test properties
     */
    public function testProperties(): void
    {
        $properties = [
            'x' => 1.,
            'y' => 2.,
            'w' => 3.,
            'h' => 4.,
        ];

        $this->svgRenderer->startDrawing($properties);

        $this->assertSame(1., $this->svgRenderer->getProperty('x'));
        $this->assertSame(2., $this->svgRenderer->getProperty('y'));
        $this->assertSame(3., $this->svgRenderer->getProperty('w'));
        $this->assertSame(4., $this->svgRenderer->getProperty('h'));
    }

    /**
     * Test: tokenize
     */
    #[DataProvider('transformProvider')]
    public function testTransform(string $transform, ?array $expected): void
    {
        $properties = [
            'x' => 0.,
            'y' => 0.,
            'w' => 100.,
            'h' => 100.,
        ];

        $this->svgRenderer->startDrawing($properties);

        $result = $this->svgRenderer->prepareTransform($transform);

        $this->assertArraySame($expected, $result);
    }

    protected function assertArraySame(?array $expected, ?array $result): void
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

        $this->assertSame($expected, $result);
    }

    /**
     * provider: tokenize
     */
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
                    -1.,    0.,
                    0.,    -1.,
                    -20.,  -20.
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

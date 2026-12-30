<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\Renderer;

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
}

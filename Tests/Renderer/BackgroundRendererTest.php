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
use Spipu\Html2Pdf\Renderer\BackgroundRenderer;
use Spipu\Html2Pdf\Renderer\ImageLoader;

class BackgroundRendererTest extends TestCase
{
    private const float SCALE = 72. / 25.4; // number of points in a mm

    /**
     * The configuration of TCPDF must be loaded before its class
     */
    public static function setUpBeforeClass(): void
    {
        class_exists(Html2Pdf::class);
    }

    /**
     * An image of 10 x 5 mm, in a block of 40 x 20 mm placed at (100, 200)
     */
    #[DataProvider('imageProvider')]
    public function testImages(array $background, array $expected): void
    {
        $images = $this->drawImage($background, 40., 20.);

        $this->assertEqualsWithDelta($expected, $images, 0.001);
    }

    public static function imageProvider(): array
    {
        $once = [false, false];

        return [
            'at the start'     => [['repeat' => $once], [[100., 200., 10., 5.]]],
            'distance'         => [['repeat' => $once, 'position' => [3., 4.]], [[103., 204., 10., 5.]]],
            'percentage'       => [['repeat' => $once, 'position' => ['50%', '100%']], [[115., 215., 10., 5.]]],
            'repeated on x'    => [
                ['repeat' => [true, false]],
                [[100., 200., 10., 5.], [110., 200., 10., 5.], [120., 200., 10., 5.], [130., 200., 10., 5.]],
            ],
            'contain'          => [['repeat' => $once, 'size' => 'contain'], [[100., 200., 40., 20.]]],
            'width and auto'   => [['repeat' => $once, 'size' => [20., null]], [[100., 200., 20., 10.]]],
            'auto and percent' => [['repeat' => $once, 'size' => [null, '50%']], [[100., 200., 20., 10.]]],
        ];
    }

    public function testRepeatedByDefault(): void
    {
        $this->assertCount(16, $this->drawImage([], 40., 20.));
    }

    public function testTooManyImages(): void
    {
        $this->assertSame([], $this->drawImage([], 10000., 10000.));
    }

    private function drawImage(array $background, float $width, float $height): array
    {
        $images = [];
        $pdf = $this->createStub(TcpdfProxy::class);
        $pdf->method('getK')->willReturn(self::SCALE);
        $pdf->method('Image')->willReturnCallback(
            static function (string $file, float $x, float $y, float $w, float $h) use (&$images): void {
                $images[] = [$x, $y, $w, $h];
            }
        );

        $loader = $this->createStub(ImageLoader::class);
        $loader->method('getBackgroundImageSize')->willReturn([10. / 25.4 * 96., 5. / 25.4 * 96.]);
        $loader->method('getImageFile')->willReturn('image.png');

        $radius = array_fill_keys(['tl', 'tr', 'br', 'bl'], null);
        (new BackgroundRenderer($pdf, $loader))->drawImage(['image' => 'image.png'] + $background, 100., 200., $width, $height, $radius);

        return $images;
    }
}

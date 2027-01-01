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

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Renderer\ImageLoader;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Security\Security;

/**
 * Rule of the images that can not be loaded: an exception, or, if their existence is not tested,
 * the fallback image or a gray area for an img tag, and nothing for a background image
 */
class ImageLoaderTest extends TestCase
{
    private const string MISSING_IMAGE = __DIR__ . '/res/missing.png';

    private function getLoader(bool $imageRequired, ?string $fallbackImage = null): ImageLoader
    {
        $config = (new Config())->setImageRequired($imageRequired)->setFallbackImage($fallbackImage);

        return new ImageLoader(new FileLoader(new Security()), $config);
    }

    private function getImagePath(): string
    {
        return dirname(__DIR__) . '/Image/res/logo.png';
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function getImageSize(): array
    {
        $infos = (array) getimagesize($this->getImagePath());

        return [(int) $infos[0], (int) $infos[1]];
    }

    public function testExistingImage(): void
    {
        [$width, $height] = $this->getImageSize();
        $loader = $this->getLoader(true);

        $this->assertSame(
            ['src' => $this->getImagePath(), 'width' => $width, 'height' => $height],
            $loader->getImage($this->getImagePath())
        );
        $this->assertSame([$width, $height], $loader->getBackgroundImageSize($this->getImagePath()));
        $this->assertSame($this->getImagePath(), $loader->getImageFile($this->getImagePath()));
    }

    public function testMissingImageTested(): void
    {
        $loader = $this->getLoader(true);
        $calls = [
            ['Unable to get the size of the image', fn () => $loader->getImage(self::MISSING_IMAGE)],
            ['Unable to get the size of the image', fn () => $loader->getBackgroundImageSize(self::MISSING_IMAGE)],
            ['Unable to load the image', fn () => $loader->getImageFile(self::MISSING_IMAGE)],
        ];

        foreach ($calls as [$message, $call]) {
            try {
                $call();
                $this->fail('A missing image must raise an exception');
            } catch (ImageException $exception) {
                $this->assertSame($message . ' [' . self::MISSING_IMAGE . ']', $exception->getMessage());
                $this->assertSame(self::MISSING_IMAGE, $exception->getImage());
            }
        }
    }

    public function testDataUriIsShortenedInTheException(): void
    {
        try {
            $this->getLoader(true)->getImage('data:image/png;base64,' . str_repeat('a', 10000));
            $this->fail('A wrong image must raise an exception');
        } catch (ImageException $exception) {
            $expected = 'data:image/png;base64,' . str_repeat('a', 175) . '...';
            $this->assertSame($expected, $exception->getImage());
            $this->assertSame('Unable to get the size of the image [' . $expected . ']', $exception->getMessage());
        }
    }

    public function testMissingImageNotTested(): void
    {
        $loader = $this->getLoader(false);

        $this->assertSame(['src' => null, 'width' => 16, 'height' => 16], $loader->getImage(self::MISSING_IMAGE));
        $this->assertNull($loader->getBackgroundImageSize(self::MISSING_IMAGE));
        $this->assertNull($loader->getImageFile(self::MISSING_IMAGE));
    }

    /**
     * The fallback image is used only for the img tags, not for the background images
     */
    public function testFallbackImage(): void
    {
        [$width, $height] = $this->getImageSize();
        $loader = $this->getLoader(false, $this->getImagePath());

        $this->assertSame(
            ['src' => $this->getImagePath(), 'width' => $width, 'height' => $height],
            $loader->getImage(self::MISSING_IMAGE)
        );
        $this->assertNull($loader->getBackgroundImageSize(self::MISSING_IMAGE));
    }

    public function testFallbackImageNotUsedWhenTheImagesAreTested(): void
    {
        $this->expectException(ImageException::class);
        $this->expectExceptionMessage('Unable to get the size of the image [' . self::MISSING_IMAGE . ']');

        $this->getLoader(true, $this->getImagePath())->getImage(self::MISSING_IMAGE);
    }

    public function testMissingFallbackImage(): void
    {
        $this->expectException(ImageException::class);
        $this->expectExceptionMessage('Unable to get the size of the fallback image [' . self::MISSING_IMAGE . ']');

        $this->getLoader(false, self::MISSING_IMAGE)->getImage(__DIR__ . '/res/other-missing.png');
    }
}

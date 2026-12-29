<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Security\FileLoader;

/**
 * Load the images to draw (img tags, background images of the blocks and of the pages), with the rule of the
 * images that can not be loaded: an exception, or, if their existence is not tested, the fallback image for an img
 * tag, a gray area if there is none, and nothing for a background image.
 * The same loader is shared by a document and its sub documents.
 */
class ImageLoader
{
    private FileLoader $fileLoader;

    private bool $testIsImage = true;
    private ?string $fallbackImage = null;

    public function __construct(FileLoader $fileLoader)
    {
        $this->fileLoader = $fileLoader;
    }

    /**
     * Test if the images exist
     */
    public function setTestIsImage(bool $mode): void
    {
        $this->testIsImage = $mode;
    }

    /**
     * Image to use instead of the missing ones in the img tags, when their existence is not tested
     */
    public function setFallbackImage(?string $fallbackImage): void
    {
        $this->fallbackImage = $fallbackImage;
    }

    /**
     * Source and size in pixels of the image of an img tag. The source is null if a gray area must be drawn
     *
     * @return array{src: string|null, width: int, height: int}
     *
     * @throws ImageException
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    public function getImage(string $source): array
    {
        $infos = $this->getImageSize($source);
        if ($infos !== null) {
            return ['src' => $source, 'width' => $infos[0], 'height' => $infos[1]];
        }

        if ($this->testIsImage) {
            throw $this->createException('Unable to get the size of the image', $source);
        }

        if (!$this->fallbackImage) {
            return ['src' => null, 'width' => 16, 'height' => 16];
        }

        $infos = $this->fileLoader->getImageSize($this->fallbackImage);
        if ($infos === null) {
            throw $this->createException('Unable to get the size of the fallback image', $this->fallbackImage);
        }

        return ['src' => $this->fallbackImage, 'width' => $infos[0], 'height' => $infos[1]];
    }

    /**
     * Size in pixels of a background image, null if it must not be drawn
     *
     * @return array{0: int, 1: int}|null width and height
     *
     * @throws ImageException
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    public function getBackgroundImageSize(string $source): ?array
    {
        $infos = $this->getImageSize($source);
        if (($infos === null) && $this->testIsImage) {
            throw $this->createException('Unable to get the size of the image', $source);
        }

        return $infos;
    }

    /**
     * File to give to the PDF engine to draw an image, null if it must not be drawn
     *
     * @throws ImageException
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    public function getImageFile(string $source): ?string
    {
        $file = $this->fileLoader->getImageFile($source);
        if (($file === null) && $this->testIsImage) {
            throw $this->createException('Unable to load the image', $source);
        }

        return $file;
    }

    /**
     * Size of an image, null if it can not be loaded. A remote image that can not be loaded raises an exception,
     * except if the existence of the images is not tested.
     *
     * @return array{0: int, 1: int}|null
     *
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    private function getImageSize(string $source): ?array
    {
        try {
            return $this->fileLoader->getImageSize($source);
        } catch (RemoteFileException $exception) {
            if ($this->testIsImage) {
                throw $exception;
            }
        }

        return null;
    }

    private function createException(string $message, string $source): ImageException
    {
        $exception = new ImageException($message . ' [' . $source . ']');
        $exception->setImage($source);

        return $exception;
    }
}

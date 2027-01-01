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

use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Exception\SecurityException;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Security\FileLoader;

/**
 * Load the images to draw (img tags, background images of the blocks and of the pages), with the rule of the
 * images that can not be loaded: an exception, or, if their existence is not tested, the fallback image for an img
 * tag, a gray area if there is none, and nothing for a background image.
 * The same loader is shared by a document and its sub documents.
 */
class ImageLoader
{
    private Config $config;
    private FileLoader $fileLoader;

    public function __construct(FileLoader $fileLoader, Config $config)
    {
        $this->fileLoader = $fileLoader;
        $this->config = $config;
    }

    /**
     * Source and size in pixels of the image of an img tag. The source is null if a gray area must be drawn
     *
     * @return array{src: string|null, width: int, height: int}
     *
     * @throws ImageException
     * @throws SecurityException
     * @throws RemoteFileException
     */
    public function getImage(string $source): array
    {
        $infos = $this->getImageSize($source);
        if ($infos !== null) {
            return ['src' => $source, 'width' => $infos[0], 'height' => $infos[1]];
        }

        if ($this->config->isImageRequired()) {
            throw $this->createException('Unable to get the size of the image', $source);
        }

        $fallbackImage = $this->config->getFallbackImage();
        if (!$fallbackImage) {
            return ['src' => null, 'width' => 16, 'height' => 16];
        }

        $infos = $this->fileLoader->getImageSize($fallbackImage);
        if ($infos === null) {
            throw $this->createException('Unable to get the size of the fallback image', $fallbackImage);
        }

        return ['src' => $fallbackImage, 'width' => $infos[0], 'height' => $infos[1]];
    }

    /**
     * Size in pixels of a background image, null if it must not be drawn
     *
     * @return array{0: int, 1: int}|null width and height
     *
     * @throws ImageException
     * @throws SecurityException
     * @throws RemoteFileException
     */
    public function getBackgroundImageSize(string $source): ?array
    {
        $infos = $this->getImageSize($source);
        if (($infos === null) && $this->config->isImageRequired()) {
            throw $this->createException('Unable to get the size of the image', $source);
        }

        return $infos;
    }

    /**
     * File to give to the PDF engine to draw an image, null if it must not be drawn
     *
     * @throws ImageException
     * @throws SecurityException
     * @throws RemoteFileException
     */
    public function getImageFile(string $source): ?string
    {
        $file = $this->fileLoader->getImageFile($source);
        if (($file === null) && $this->config->isImageRequired()) {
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
     * @throws SecurityException
     * @throws RemoteFileException
     */
    private function getImageSize(string $source): ?array
    {
        try {
            return $this->fileLoader->getImageSize($source);
        } catch (RemoteFileException $exception) {
            if ($this->config->isImageRequired()) {
                throw $exception;
            }
        }

        return null;
    }

    private function createException(string $message, string $source): ImageException
    {
        $source = mb_strimwidth($source, 0, ImageException::MAX_PATH_LENGTH, '...', 'UTF-8');

        return new ImageException($message . ' [' . $source . ']', $source);
    }
}

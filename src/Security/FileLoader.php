<?php
/**
 * Html2Pdf Library - File loader
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Security;

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Security\SecurityInterface;

/**
 * Load the files used by a document (images and stylesheets): local files, data URIs and remote http/https files.
 *
 * Each path is checked by the security service. A remote file is loaded once, without following any redirection,
 * because a redirection would bypass the check. A remote image is saved in a temporary local file, deleted by clean(),
 * so that the PDF engine never loads it again by itself.
 * The same loader is shared by a document and its sub objects.
 */
class FileLoader
{
    private const array REMOTE_SCHEMES = ['http', 'https'];
    private const string DATA_URI_PREFIX = '#^data:image/[^;]+;base64,#';
    private const string TEMPORARY_FILE_PREFIX = 'html2pdf_';

    /**
     * Maximum time in seconds to wait for data from a remote server
     */
    private const float DOWNLOAD_TIMEOUT = 30.0;

    private SecurityInterface $security;

    /**
     * Content of the remote files already loaded, by url (null if the file can not be loaded)
     *
     * @var array<string, string|null>
     */
    private array $remoteContents = [];

    /**
     * Temporary files of the remote images, by url (null if the file can not be written)
     *
     * @var array<string, string|null>
     */
    private array $temporaryFiles = [];

    public function __construct(SecurityInterface $security)
    {
        $this->security = $security;
    }

    public function __destruct()
    {
        $this->clean();
    }

    public function setSecurityService(SecurityInterface $security): void
    {
        $this->security = $security;
    }

    /**
     * Content of a local or remote file, null if it can not be loaded
     *
     * @throws HtmlParsingException
     */
    public function getContent(string $path): ?string
    {
        $this->security->checkValidPath($path);

        if ($this->isRemote($path)) {
            return $this->loadRemote($path);
        }

        if (!$this->isRegularFile($path)) {
            return null;
        }

        $content = @file_get_contents($path);
        if ($content === false) {
            return null;
        }

        return $content;
    }

    /**
     * Size of an image in pixels, null if it can not be loaded
     *
     * @return array{0: int, 1: int}|null width and height
     * @throws HtmlParsingException
     */
    public function getImageSize(string $src): ?array
    {
        if ($this->isDataUri($src)) {
            $infos = @getimagesizefromstring($this->decodeDataUri($src));
        } else {
            $infos = false;
            $this->security->checkValidPath($src);
            if ($this->isRemote($src)) {
                $content = $this->loadRemote($src);
                if ($content !== null) {
                    $infos = @getimagesizefromstring($content);
                }
            } elseif ($this->isRegularFile($src)) {
                $infos = @getimagesize($src);
            }
        }

        if (!is_array($infos) || count($infos) < 2) {
            return null;
        }

        return [(int) $infos[0], (int) $infos[1]];
    }

    /**
     * File to give to the PDF engine to draw an image: a local path, or its data prefixed by "@" for a data URI.
     * Null if it can not be loaded.
     *
     * @throws HtmlParsingException
     */
    public function getImageFile(string $src): ?string
    {
        if ($this->isDataUri($src)) {
            return '@' . $this->decodeDataUri($src);
        }

        $this->security->checkValidPath($src);
        if (!$this->isRemote($src)) {
            if (!$this->isRegularFile($src)) {
                return null;
            }

            return $src;
        }

        if (!array_key_exists($src, $this->temporaryFiles)) {
            $content = $this->loadRemote($src);
            $this->temporaryFiles[$src] = null;
            if ($content !== null) {
                $this->temporaryFiles[$src] = $this->createTemporaryFile($content);
            }
        }

        return $this->temporaryFiles[$src];
    }

    /**
     * Absolute path of a local file, null if it does not exist
     *
     * @throws HtmlParsingException
     */
    public function getLocalFile(string $path): ?string
    {
        $this->security->checkValidPath($path);

        if ($this->isRemote($path) || !$this->isRegularFile($path)) {
            return null;
        }

        $realPath = realpath($path);

        return (($realPath === false) ? null : $realPath);
    }

    /**
     * Delete the temporary files and forget the loaded files
     */
    public function clean(): void
    {
        foreach ($this->temporaryFiles as $file) {
            if ($file !== null && is_file($file)) {
                unlink($file);
            }
        }

        $this->temporaryFiles = [];
        $this->remoteContents = [];
    }

    /**
     * Is the path a remote http/https file
     */
    public function isRemote(string $path): bool
    {
        $scheme = parse_url(trim($path), PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), self::REMOTE_SCHEMES, true);
    }

    /**
     * @throws HtmlParsingException if the server answers with a redirection
     */
    private function loadRemote(string $url): ?string
    {
        if (!array_key_exists($url, $this->remoteContents)) {
            $this->remoteContents[$url] = $this->download($url);
        }

        return $this->remoteContents[$url];
    }

    /**
     * @throws HtmlParsingException if the server answers with a redirection
     */
    private function download(string $url): ?string
    {
        $context = stream_context_create([
            'http' => [
                'follow_location' => 0,
                'ignore_errors'   => true,
                'timeout'         => self::DOWNLOAD_TIMEOUT,
            ],
        ]);

        $handle = @fopen($url, 'rb', false, $context);
        if ($handle === false) {
            return null;
        }

        try {
            $statusCode = $this->getStatusCode(stream_get_meta_data($handle));
            if ($statusCode >= 300 && $statusCode < 400) {
                throw new HtmlParsingException('Unauthorized redirection on ' . $url);
            }

            if ($statusCode < 200 || $statusCode >= 300) {
                return null;
            }

            $content = stream_get_contents($handle);
            if ($content === false) {
                return null;
            }

            return $content;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Status code of the response, 0 if unknown
     *
     * @param array<string, mixed> $metaData
     */
    private function getStatusCode(array $metaData): int
    {
        // the redirections are not followed: the first line is the status line of the only response
        $statusLine = $metaData['wrapper_data'][0] ?? null;
        if (is_string($statusLine) && preg_match('#^HTTP/\S+\s+(\d{3})#', $statusLine, $match) === 1) {
            return (int) $match[1];
        }

        return 0;
    }

    private function createTemporaryFile(string $content): ?string
    {
        $file = tempnam(sys_get_temp_dir(), self::TEMPORARY_FILE_PREFIX);
        if ($file === false) {
            return null;
        }

        if (file_put_contents($file, $content) === false) {
            unlink($file);
            return null;
        }

        return $file;
    }

    /**
     * A local path must be a regular file: a device (/dev/zero), a FIFO or a folder is never read.
     * The warnings are silenced like for the other file functions (path outside open_basedir for example).
     */
    private function isRegularFile(string $path): bool
    {
        return @is_file($path);
    }

    private function isDataUri(string $src): bool
    {
        return str_starts_with($src, 'data:');
    }

    private function decodeDataUri(string $src): string
    {
        return (string) base64_decode((string) preg_replace(self::DATA_URI_PREFIX, '', $src));
    }
}

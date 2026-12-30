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
use Spipu\Html2Pdf\Exception\RemoteFileException;

/**
 * Load the files used by a document (images and stylesheets): local files, data URIs and remote http/https files.
 *
 * Each path is checked by the security service. A remote file is loaded once, without following any redirection,
 * because a redirection would bypass the check. A remote file that can not be loaded raises an exception.
 * A remote image is saved in a temporary local file, deleted by clean(), so that the PDF engine never loads it again
 * by itself.
 * The same loader is shared by a document and its sub documents.
 */
class FileLoader
{
    private const array REMOTE_SCHEMES = [
        'http',
        'https',
    ];
    private const string DATA_URI_PREFIX = '#^data:image/[^;]+;base64,#';
    private const string TEMPORARY_FILE_PREFIX = 'html2pdf_';

    /**
     * Maximum time in seconds to wait for data from a remote server
     */
    private const float DOWNLOAD_TIMEOUT = 30.0;

    private SecurityInterface $security;

    /**
     * Content of the remote files already loaded, by url
     *
     * @var array<string, string>
     */
    private array $remoteContents = [];

    /**
     * Error of the remote files that can not be loaded, by url
     *
     * @var array<string, RemoteFileException>
     */
    private array $remoteErrors = [];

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
     * Content of a local or remote file, null if a local file can not be loaded
     *
     * @throws HtmlParsingException
     * @throws RemoteFileException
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
     * Size of an image in pixels, null if it is not an image or if a local file can not be loaded
     *
     * @return array{0: int, 1: int}|null width and height
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    public function getImageSize(string $src): ?array
    {
        if ($this->isDataUri($src)) {
            $infos = @getimagesizefromstring($this->decodeDataUri($src));
        } else {
            $infos = false;
            $this->security->checkValidPath($src);
            if ($this->isRemote($src)) {
                $infos = @getimagesizefromstring($this->loadRemote($src));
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
     * Null if a local file does not exist, or if the temporary file of a remote image can not be written.
     *
     * @throws HtmlParsingException
     * @throws RemoteFileException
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
            $this->temporaryFiles[$src] = $this->createTemporaryFile($this->loadRemote($src));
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
        $this->remoteErrors = [];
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
     * @throws RemoteFileException if the file can not be loaded
     */
    private function loadRemote(string $url): string
    {
        if (array_key_exists($url, $this->remoteErrors)) {
            throw $this->remoteErrors[$url];
        }

        if (!array_key_exists($url, $this->remoteContents)) {
            try {
                $this->remoteContents[$url] = $this->download($url);
            } catch (RemoteFileException $exception) {
                $this->remoteErrors[$url] = $exception;
                throw $exception;
            }
        }

        return $this->remoteContents[$url];
    }

    /**
     * @throws HtmlParsingException if the server answers with a redirection
     * @throws RemoteFileException if the file can not be loaded
     */
    private function download(string $url): string
    {
        $context = stream_context_create([
            'http' => [
                'follow_location' => 0,
                'ignore_errors'   => true,
                'timeout'         => self::DOWNLOAD_TIMEOUT,
            ],
        ]);

        // every warning is kept: the cause of an SSL error is in the first ones, the last one is "operation failed"
        $warnings = [];
        set_error_handler(
            static function (int $level, string $message) use (&$warnings): bool {
                $warnings[] = $message;

                return true;
            }
        );
        try {
            $handle = fopen($url, 'rb', false, $context);
        } finally {
            restore_error_handler();
        }

        if ($handle === false) {
            throw $this->createRemoteFileException($url, $this->getOpeningError($url, $warnings));
        }

        try {
            $statusCode = $this->getStatusCode(stream_get_meta_data($handle));
            if (($statusCode >= 300) && ($statusCode < 400)) {
                throw new HtmlParsingException('Unauthorized redirection on ' . $url);
            }

            if ($statusCode === 0) {
                throw $this->createRemoteFileException($url, 'invalid HTTP response');
            }

            if (($statusCode < 200) || ($statusCode >= 300)) {
                throw $this->createRemoteFileException($url, 'HTTP status ' . $statusCode);
            }

            $content = stream_get_contents($handle);
            if ($content === false) {
                throw $this->createRemoteFileException($url, 'unable to read the response');
            }

            return $content;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Status code of the response, 0 if unknown
     *
     * @param array<string, mixed> $metaData information given by stream_get_meta_data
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

    /**
     * Reason given by PHP when the connection fails (DNS, refused connection, SSL certificate, timeout...),
     * without the name of the PHP function
     *
     * @param string $url address of the file
     * @param string[] $warnings warnings raised by PHP
     */
    private function getOpeningError(string $url, array $warnings): string
    {
        $reasons = [];
        foreach ($warnings as $warning) {
            foreach (['fopen(): ', 'fopen(' . $url . '): '] as $prefix) {
                if (str_starts_with($warning, $prefix)) {
                    $warning = substr($warning, strlen($prefix));
                }
            }
            $reasons[] = trim((string) preg_replace('/\s+/', ' ', $warning));
        }

        if ($reasons === []) {
            return 'unable to open the connection';
        }

        return implode('; ', $reasons);
    }

    private function createRemoteFileException(string $url, string $reason): RemoteFileException
    {
        $exception = new RemoteFileException('Unable to load the remote file [' . $url . ']: ' . $reason);
        $exception->setUrl($url);

        return $exception;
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

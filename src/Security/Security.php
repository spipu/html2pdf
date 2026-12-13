<?php
/**
 * Html2Pdf Library - Security
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

namespace Spipu\Html2Pdf\Security;

use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;

class Security implements SecurityInterface
{
    /**
     * Port used when the URL does not give one, by scheme
     */
    protected const DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    /**
     * First characters with a special meaning for TCPDF: "@" image data, "*" external stream loaded by TCPDF itself
     */
    protected const TCPDF_PREFIXES = ['@', '*'];

    /**
     * @var string[]
     */
    protected $allowedSchemes = ['file', 'http', 'https'];

    /**
     * Allowed hosts, with their allowed ports
     *
     * @var array<string, int[]>
     */
    protected $allowedHosts = [];

    /**
     * @var bool
     */
    protected $checkAllowedHosts = true;

    /**
     * Real paths of the folders that can contain the local files, ending with a directory separator.
     * Empty: all the local files are allowed.
     *
     * @var string[]
     */
    protected array $allowedDirectories = [];

    protected bool $allowLocalFiles = true;

    /**
     * @param string $path
     * @return void
     * @throws HtmlParsingException
     */
    public function checkValidPath(string $path): void
    {
        // a null byte is never valid, and makes the PHP file functions throw a ValueError
        if (str_contains($path, "\0")) {
            throw new HtmlParsingException('Unauthorized path with a null byte');
        }

        // a local path is case sensitive: it is checked as given
        $localPath = trim($path);
        $path = strtolower($localPath);
        if (!$this->checkValidPathScheme($path)) {
            throw new HtmlParsingException('Unauthorized path scheme');
        }

        if ($this->isLocalPath($path)) {
            $this->checkValidLocalPath($localPath);
            return;
        }

        if ($this->checkAllowedHosts) {
            if (!$this->checkValidPathHost($path)) {
                throw new HtmlParsingException('Unauthorized path host on ' . $path);
            }

            if (!$this->checkValidPathPort($path)) {
                throw new HtmlParsingException('Unauthorized path port on ' . $path);
            }
        }
    }

    /**
     * @param string $path
     * @return bool
     */
    protected function checkValidPathScheme(string $path): bool
    {
        $scheme = parse_url($path, PHP_URL_SCHEME);
        if ($scheme === null) {
            return true;
        }

        if (in_array($scheme, $this->allowedSchemes)) {
            return true;
        }

        // for local file on windows
        if (strlen($scheme) === 1 && preg_match('/^[a-z]$/i', $scheme)) {
            return true;
        }

        return false;
    }

    /**
     * @param string $path
     * @return bool
     */
    protected function checkValidPathHost(string $path): bool
    {
        $host = parse_url($path, PHP_URL_HOST);

        return is_string($host) && array_key_exists($host, $this->allowedHosts);
    }

    /**
     * @param string $path
     * @return bool
     */
    protected function checkValidPathPort(string $path): bool
    {
        $host = (string) parse_url($path, PHP_URL_HOST);
        $scheme = (string) parse_url($path, PHP_URL_SCHEME);
        $port = parse_url($path, PHP_URL_PORT) ?? self::DEFAULT_PORTS[$scheme] ?? null;

        return $port !== null && in_array($port, $this->allowedHosts[$host] ?? [], true);
    }

    /**
     * @param string $path local path, with its original case
     * @return void
     * @throws HtmlParsingException
     */
    protected function checkValidLocalPath(string $path): void
    {
        if (!$this->allowLocalFiles) {
            throw new HtmlParsingException('Unauthorized local file');
        }

        if (in_array(substr($path, 0, 1), self::TCPDF_PREFIXES, true)) {
            throw new HtmlParsingException('Unauthorized local path on ' . $path);
        }

        if (count($this->allowedDirectories) === 0) {
            return;
        }

        $realPath = $this->getLocalRealPath($path);
        if ($realPath !== null) {
            foreach ($this->allowedDirectories as $directory) {
                if (str_starts_with($realPath, $directory)) {
                    return;
                }
            }
        }

        throw new HtmlParsingException('Unauthorized local path on ' . $path);
    }

    /**
     * Real path of a local file, its links and "../" resolved.
     * A missing file is resolved from its folder: it can not be read, but its folder must be allowed.
     *
     * @param string $path
     * @return string|null null if neither the file nor its folder exist
     */
    protected function getLocalRealPath(string $path): ?string
    {
        if (strtolower(substr($path, 0, 7)) === 'file://') {
            $path = substr($path, 7);
        }

        // the warnings are silenced like for the other file functions (path outside open_basedir for example)
        $realPath = @realpath($path);
        if ($realPath !== false) {
            return $realPath;
        }

        $realDirectory = @realpath(dirname($path));
        if ($realDirectory === false) {
            return null;
        }

        return rtrim($realDirectory, '/\\') . DIRECTORY_SEPARATOR . basename($path);
    }

    /**
     * A local file has no host and no port
     *
     * @param string $path
     * @return bool
     */
    protected function isLocalPath(string $path): bool
    {
        $scheme = parse_url($path, PHP_URL_SCHEME);

        return $scheme === null
            || $scheme === 'file'
            || (strlen($scheme) === 1 && preg_match('/^[a-z]$/i', $scheme));
    }

    /**
     * Allow a host for the http/https schemes, on the given ports only.
     * Adding a host again replaces its allowed ports.
     *
     * @param string $host
     * @param int[] $ports allowed ports, 80 and 443 by default
     * @return void
     * @throws Html2PdfException
     */
    public function addAllowedHost(string $host, array $ports = [80, 443]): void
    {
        foreach ($ports as $port) {
            if (!is_int($port) || $port < 1 || $port > 65535) {
                throw new Html2PdfException('Invalid port for the allowed host ' . $host);
            }
        }

        $host = trim(strtolower($host));
        $this->allowedHosts[$host] = array_values(array_unique($ports));
    }

    /**
     * @return void
     */
    public function resetAllowedHosts(): void
    {
        $this->allowedHosts = [];
    }

    /**
     * @return void
     */
    public function disableCheckAllowedHosts(): void
    {
        $this->checkAllowedHosts = false;
    }

    /**
     * Allow the local files of a folder and of its sub folders only.
     * Without any allowed folder, all the local files are allowed.
     *
     * @param string $directory
     * @return void
     * @throws Html2PdfException
     */
    public function addAllowedDirectory(string $directory): void
    {
        $realDirectory = @realpath($directory);
        if ($realDirectory === false || !is_dir($realDirectory)) {
            throw new Html2PdfException('Unknown allowed directory ' . $directory);
        }

        $realDirectory = rtrim($realDirectory, '/\\') . DIRECTORY_SEPARATOR;
        if (!in_array($realDirectory, $this->allowedDirectories, true)) {
            $this->allowedDirectories[] = $realDirectory;
        }
    }

    /**
     * @return void
     */
    public function resetAllowedDirectories(): void
    {
        $this->allowedDirectories = [];
    }

    /**
     * Refuse all the local files
     *
     * @return void
     */
    public function disableLocalFiles(): void
    {
        $this->allowLocalFiles = false;
    }
}

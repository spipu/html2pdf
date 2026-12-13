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
    private const DEFAULT_PORTS = ['http' => 80, 'https' => 443];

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
    private $checkAllowedHosts = true;

    /**
     * @param string $path
     * @return void
     * @throws HtmlParsingException
     */
    public function checkValidPath(string $path): void
    {
        $path = trim(strtolower($path));
        if (!$this->checkValidPathScheme($path)) {
            throw new HtmlParsingException('Unauthorized path scheme');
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
    private function checkValidPathScheme(string $path): bool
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
    private function checkValidPathHost(string $path): bool
    {
        if ($this->isLocalPath($path)) {
            return true;
        }

        $host = parse_url($path, PHP_URL_HOST);

        return is_string($host) && array_key_exists($host, $this->allowedHosts);
    }

    /**
     * @param string $path
     * @return bool
     */
    private function checkValidPathPort(string $path): bool
    {
        if ($this->isLocalPath($path)) {
            return true;
        }

        $host = (string) parse_url($path, PHP_URL_HOST);
        $scheme = (string) parse_url($path, PHP_URL_SCHEME);
        $port = parse_url($path, PHP_URL_PORT) ?? self::DEFAULT_PORTS[$scheme] ?? null;

        return $port !== null && in_array($port, $this->allowedHosts[$host] ?? [], true);
    }

    /**
     * A local file has no host and no port
     *
     * @param string $path
     * @return bool
     */
    private function isLocalPath(string $path): bool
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
}

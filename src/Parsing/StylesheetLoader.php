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

namespace Spipu\Html2Pdf\Parsing;

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Security\FileLoader;

/**
 * Load the CSS files of the link tags
 */
class StylesheetLoader
{
    private FileLoader $fileLoader;

    public function __construct(FileLoader $fileLoader)
    {
        $this->fileLoader = $fileLoader;
    }

    /**
     * @param array<string, string> $attributes attributes of the link tag
     *
     * @return string the CSS code, empty if the link is not a stylesheet
     * @throws HtmlParsingException
     * @throws RemoteFileException
     */
    public function load(array $attributes): string
    {
        if (!isset($attributes['href']) || !$this->isStylesheet($attributes)) {
            return '';
        }

        $url = $attributes['href'];
        $css = (string) $this->fileLoader->getContent($url);

        // the images of a local file stay relative to the current folder, like the ones of the HTML
        if (!preg_match('/^(https?:)\/\/[^\/?#]+/i', $url, $match)) {
            return $css;
        }

        [$site, $scheme] = $match;
        $path = substr(preg_replace('/[?#].*$/s', '', $url), strlen($site));
        $folder = substr($path, 0, (int) strrpos($path, '/'));

        return (string) preg_replace_callback(
            '/url\(([^)]*+)\)/i',
            function (array $image) use ($scheme, $site, $folder): string {
                $url = trim($image[1], " \n\r\t'\"");

                return 'url('.$this->getAbsoluteUrl($url, $scheme, $site, $folder).')';
            },
            $css
        );
    }

    /**
     * Like in HTML5, the type is optional
     *
     * @param array<string, string> $attributes attributes of the link tag
     */
    private function isStylesheet(array $attributes): bool
    {
        $type = strtolower($attributes['type'] ?? '');
        if ($type !== '') {
            return ($type === 'text/css');
        }

        return in_array('stylesheet', explode(' ', strtolower($attributes['rel'] ?? '')), true);
    }

    /**
     * @param string $url address written in the stylesheet
     * @param string $scheme scheme of the stylesheet, like "https:"
     * @param string $site site of the stylesheet, like "https://www.example.com"
     * @param string $folder folder of the stylesheet, like "/css"
     */
    private function getAbsoluteUrl(string $url, string $scheme, string $site, string $folder): string
    {
        // empty, or already with its scheme: http://..., data:...
        if (($url === '') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            return $url;
        }
        if (str_starts_with($url, '//')) {
            return $scheme.$url;
        }
        if (str_starts_with($url, '/')) {
            return $site.$url;
        }

        $folders = explode('/', $folder);
        $parts = explode('/', $url);
        while (in_array($parts[0], ['.', '..'], true) && (count($parts) > 1)) {
            if ((array_shift($parts) === '..') && (count($folders) > 1)) {
                array_pop($folders);
            }
        }

        return $site.implode('/', [...$folders, ...$parts]);
    }
}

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
     * $attributes attributes of the link tag
     *
     * @param array<string, string> $attributes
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

        $path = substr(preg_replace('/[?#].*$/s', '', $url), strlen($match[0]));
        $folder = substr($path, 0, (int) strrpos($path, '/'));

        return (string) preg_replace_callback(
            '/url\(([^)]*+)\)/i',
            fn (array $image): string => 'url('.$this->getAbsoluteUrl(trim($image[1], " \n\r\t'\""), $match[1], $match[0], $folder).')',
            $css
        );
    }

    /**
     * Like in HTML5, the type is optional
     *
     * @param array<string, string> $attributes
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
     * $scheme, $site, $folder the ones of the stylesheet: "https:", "https://www.example.com" and "/css"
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

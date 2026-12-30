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

use Spipu\Html2Pdf\Model\CssSelector;

/**
 * Read the selectors of the CSS rules
 */
class CssSelectorParser
{
    /**
     * @return CssSelector|null null if the selector is not supported, like "a:hover" or "a + b"
     */
    public function parse(string $css): ?CssSelector
    {
        // one space between the parts, and ">" at the start of the part that follows it
        $css = preg_replace(['/\s*>\s*/', '/\s+/'], [' >', ' '], strtolower(trim($css)));

        $parts = [];
        foreach (explode(' ', $css) as $code) {
            $part = $this->parsePart($code);
            if ($part === null) {
                return null;
            }
            array_unshift($parts, $part);
        }

        // the first part has no parent
        if ($parts[count($parts) - 1]['isChild']) {
            return null;
        }

        return new CssSelector($parts);
    }

    /**
     * @param string $css one part of a selector, like "td#price.big", or ">td" for a direct child
     *
     * @return array{tag: string, id: string|null, classes: string[], isChild: bool}|null null if it is not supported
     */
    private function parsePart(string $css): ?array
    {
        if (!preg_match('/^(>?)([\w-]+|\*)?((?:[.#][^.#>+~:*\[\]()"\'=]+)*)$/', $css, $match) || (ltrim($css, '>') === '')) {
            return null;
        }

        $part = ['tag' => ($match[2] ?: '*'), 'id' => null, 'classes' => [], 'isChild' => ($match[1] === '>')];

        preg_match_all('/([.#])([^.#]+)/', $match[3], $names, PREG_SET_ORDER);
        foreach ($names as [, $type, $name]) {
            if ($type === '#') {
                $part['id'] = $name;
                continue;
            }
            $part['classes'][] = $name;
        }

        return $part;
    }
}

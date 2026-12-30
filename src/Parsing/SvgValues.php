<?php
/**
 * Html2Pdf Library - Parsing class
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

/**
 * Read the lists of values of the SVG attributes: d, points and transform
 */
class SvgValues
{
    /**
     * The separators are optional: "M10-5.5.5zm5 5" is "M 10 -5.5 .5 z m 5 5"
     *
     * @return string[] letters, and numbers with their unit
     */
    public static function split(string $values): array
    {
        $number = '[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?';
        preg_match_all('/('.$number.')\s*(mm|in|pt|px|%)?|[^\s,]/i', $values, $matches, PREG_SET_ORDER);

        return array_map(
            static fn (array $match): string => (isset($match[1]) ? $match[1].($match[2] ?? '') : $match[0]),
            $matches
        );
    }
}

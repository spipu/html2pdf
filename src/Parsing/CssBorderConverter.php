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

/**
 * Convert the CSS values of the borders and of their rounded corners
 */
class CssBorderConverter
{
    public const array STYLES = [
        'dashed',
        'dotted',
        'double',
        'solid',
    ];

    private const array NO_BORDER = [
        'type' => 'none',
        'width' => 0,
        'color' => [0, 0, 0],
    ];

    private CssConverter $cssConverter;

    public function __construct(CssConverter $cssConverter)
    {
        $this->cssConverter = $cssConverter;
    }

    /**
     * @return array{type: string, width: float|int, color: array}
     */
    public function getNoBorder(): array
    {
        return self::NO_BORDER;
    }

    /**
     * Convert a border: its style, its width and its color, in any order
     *
     * @return array{type: string, width: float|int, color: array}|null null if it is not valid: like in HTML, a negative width is not
     */
    public function convert(string $css): ?array
    {
        // default value
        $type  = 'solid';
        $width = $this->cssConverter->convertToMM('1pt');
        $color = [0, 0, 0];

        foreach ($this->cssConverter->splitValues(strtolower($css)) as $value) {
            // if no border => return none
            if ($value === 'none' || $value === 'hidden') {
                return self::NO_BORDER;
            }

            // try to convert the value as a distance
            $tmp = $this->cssConverter->convertToMM($value);

            // if the convert is ok => it is a width
            if ($tmp !== null) {
                $width = $tmp;
            // else, it could be the type
            } elseif (in_array($value, self::STYLES, true)) {
                $type = $value;
            // else, it could be the color
            } else {
                $color = $this->cssConverter->convertToColor($value) ?? $color;
            }
        }

        if ($width < 0.) {
            return null;
        }

        // if no width => return none
        if (!$width) {
            return self::NO_BORDER;
        }

        return ['type' => $type, 'width' => $width, 'color' => $color];
    }

    /**
     * Convert the radius of the four corners: from 1 to 4 horizontal values, then the vertical ones after a slash
     *
     * @return array<string, array{0: float|string, 1: float|string}>|null horizontal and vertical radius of the corners tl, tr, br and bl,
     *                                                                      null if it is not valid
     */
    public function convertRadius(string $css): ?array
    {
        $directions = explode('/', $css);
        if (count($directions) > 2) {
            return null;
        }

        $horizontal = $this->convertRadiusValues($directions[0], 4);
        $vertical = $horizontal;
        if (isset($directions[1])) {
            $vertical = $this->convertRadiusValues($directions[1], 4);
        }
        if (($horizontal === null) || ($vertical === null)) {
            return null;
        }

        $horizontal = $this->cssConverter->completeSides($horizontal);
        $vertical = $this->cssConverter->completeSides($vertical);

        return [
            'tl' => [$horizontal[0], $vertical[0]],
            'tr' => [$horizontal[1], $vertical[1]],
            'br' => [$horizontal[2], $vertical[2]],
            'bl' => [$horizontal[3], $vertical[3]],
        ];
    }

    /**
     * Convert the radius of one corner: the horizontal one, then the vertical one if it is different
     *
     * @return array{0: float|string, 1: float|string}|null null if it is not valid
     */
    public function convertCornerRadius(string $css): ?array
    {
        $values = $this->convertRadiusValues($css, 2);
        if ($values === null) {
            return null;
        }

        return [$values[0], $values[1] ?? $values[0]];
    }

    /**
     * @return array<int, float|string>|null null if there is no value, or too many ones
     */
    private function convertRadiusValues(string $css, int $maximum): ?array
    {
        $values = $this->cssConverter->convertToRadius(trim($css));
        if (($values === []) || (count($values) > $maximum)) {
            return null;
        }

        return $values;
    }
}

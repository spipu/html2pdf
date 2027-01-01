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

class CssConverter
{
    /**
     * Name of each side in the styles
     */
    public const array SIDES = [
        'top' => 't',
        'right' => 'r',
        'bottom' => 'b',
        'left' => 'l',
    ];

    protected array $htmlColor = []; // list of the HTML colors

    /**
     * @var float[]
     */
    protected array $fontSizeRatio = [
        'smaller'  => 0.8,
        'larger'   => 1.25,
        'xx-small' => 0.512,
        'x-small'  => 0.64,
        'small'    => 0.8,
        'medium'   => 1.,
        'large'    => 1.25,
        'x-large'  => 1.5625,
        'xx-large' => 1.953125,
    ];

    public function __construct()
    {
        $this->htmlColor = \TCPDF_COLORS::$webcolor;
    }

    /**
     * convert a distance to mm
     *
     * @param float|string $css distance to convert: a number valid for PHP, then an optional unit (px by default, pt, in, mm or %)
     * @param float $old distance of the parent, used by the percentages, in mm
     */
    public function convertToMM(float|string $css, float $old = 0.): ?float
    {
        if (is_float($css)) {
            $css = (string) $css;
        }

        // the number and its unit, without any space
        if (!preg_match('/^(\S*?)(px|pt|in|mm|%)?$/i', trim($css), $match) || !is_numeric($match[1])) {
            return null;
        }
        $value = (float) $match[1];
        $unit = strtolower($match[2] ?? 'px');

        switch ($unit) {
            case 'px':
                return 25.4/96. * $value;
            case 'pt':
                return 25.4/72. * $value;
            case 'in':
                return 25.4 * $value;
            case 'mm':
                return 1. * $value;
            case '%':
                return 1. * $old * $value / 100.;
        }

        return null;
    }

    /**
     * @param string $css font size to convert
     * @param float $parent font size of the parent, in mm
     */
    public function convertFontSize(string $css, float $parent = 0.): ?float
    {
        $css = trim($css);
        if (array_key_exists($css, $this->fontSizeRatio)) {
            $css = ($this->fontSizeRatio[$css] * $parent).'mm';
        }

        return $this->convertToMM($css, $parent);
    }

    public function convertToRadius(string $css): array
    {
        $values = [];
        foreach (explode(' ', $css) as $value) {
            $value = trim($value);
            $distance = $this->convertToMM($value);
            if ($distance === null) {
                continue;
            }

            if (str_ends_with($value, '%')) {
                $values[] = $value;
                continue;
            }
            $values[] = $distance;
        }

        return $values;
    }

    /**
     * The fonts have only two weights: like in a browser, the bold one is used from 600
     *
     * @return bool|null true for bold, null if the value is not valid
     */
    public function convertFontWeight(string $css): ?bool
    {
        $css = strtolower(trim($css));
        if (in_array($css, ['bold', 'bolder'], true)) {
            return true;
        }
        if (in_array($css, ['lighter', 'normal'], true)) {
            return false;
        }
        if (!is_numeric($css) || ((float) $css < 1.) || ((float) $css > 1000.)) {
            return null;
        }

        return ((float) $css >= 600.);
    }

    /**
     * @return bool|null true for italic, null if the value is not valid
     */
    public function convertFontStyle(string $css): ?bool
    {
        $css = strtolower(trim($css));
        if (in_array($css, ['italic', 'oblique'], true)) {
            return true;
        }
        if ($css === 'normal') {
            return false;
        }

        return null;
    }

    /**
     * Convert a CSS color
     *
     * @return array|null [r, g, b] from 0 to 255, [c, m, y, k] from 0 to 100, [null, null, null] if transparent, null if it is not a color
     */
    public function convertToColor(string $css): ?array
    {
        $css = strtolower(trim($css));

        if ($css === 'transparent') {
            return [null, null, null];
        }

        if (isset($this->htmlColor[$css])) {
            return $this->convertHexColor($this->htmlColor[$css]);
        }

        if (preg_match('/^#([0-9a-f]{6})$/', $css, $match)) {
            return $this->convertHexColor($match[1]);
        }

        // like #FA5
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $css, $match)) {
            return $this->convertHexColor($match[1].$match[1].$match[2].$match[2].$match[3].$match[3]);
        }

        $value = '\s*([0-9%.]+)\s*';
        if (preg_match('/^rgba?\('.$value.','.$value.','.$value.'(?:,'.$value.')?\)$/', $css, $match)) {
            $color = [
                $this->convertRgbValue($match[1]),
                $this->convertRgbValue($match[2]),
                $this->convertRgbValue($match[3]),
            ];

            $opacity = $this->convertOpacity($match[4] ?? '1');
            if ($opacity === null) {
                return null;
            }

            return $this->applyOpacity($color, $opacity);
        }

        if (preg_match('/^cmyk\('.$value.','.$value.','.$value.','.$value.'\)$/', $css, $match)) {
            return [
                $this->convertSubColor($match[1]) * 100.,
                $this->convertSubColor($match[2]) * 100.,
                $this->convertSubColor($match[3]) * 100.,
                $this->convertSubColor($match[4]) * 100.,
            ];
        }

        return null;
    }

    /**
     * @return float[]
     */
    protected function convertHexColor(string $hex): array
    {
        return array_map(static fn (string $value): float => (float) hexdec($value), str_split($hex, 2));
    }

    /**
     * @param string $css number from 0 to 1, or percentage
     *
     * @return float|null from 0 to 1, null if the value is not valid
     */
    public function convertOpacity(string $css): ?float
    {
        $css = trim($css);
        $isPercentage = str_ends_with($css, '%');
        $number = ($isPercentage ? substr($css, 0, -1) : $css);
        if (!is_numeric($number)) {
            return null;
        }

        return max(0., min(1., (float) $number / ($isPercentage ? 100. : 1.)));
    }

    /**
     * A transparent color is mixed with white: what is under it is not known
     *
     * @param float[] $color red, green and blue, from 0 to 255
     * @param float $opacity opacity of the color, from 0 to 1
     */
    protected function applyOpacity(array $color, float $opacity): array
    {
        if ($opacity === 0.) {
            return [null, null, null];
        }

        return array_map(static fn (float $value): float => $value * $opacity + 255. * (1. - $opacity), $color);
    }

    /**
     * @return float from 0 to 255
     */
    protected function convertRgbValue(string $css): float
    {
        $value = (float) $css;
        if (str_ends_with($css, '%')) {
            $value *= 2.55;
        }

        return min(255., $value);
    }

    /**
     * color value to convert
     *
     * @return float $c 0.->1.
     */
    protected function convertSubColor(string $c): float
    {
        if (str_ends_with($c, '%')) {
            $c = floatVal(substr($c, 0, -1)) / 100.;
        } else {
            $c = floatVal($c);
            if ($c > 1) {
                $c = $c / 255.;
            }
        }

        return $c;
    }

    /**
     * @param string $css background CSS property
     * @param array $value background to update: the values that are not given are kept
     */
    public function convertBackground(string $css, array &$value): void
    {
        // is there an image ?
        $text = '/url\([^)]*+\)/i';
        if (preg_match($text, $css, $match)) {
            $value['image'] = $this->convertImage($match[0]);

            // remove if from the css properties
            $css = preg_replace($text, '', $css);
        }

        // one space between the values, and protect the spaces after the commas
        $css = preg_replace('/[\s]+/', ' ', $css);
        $css = preg_replace('/,[\s]+/', ',', $css);

        $css = explode(' ', trim($css));

        // background position to parse
        $pos = '';

        foreach ($css as $val) {
            // try to parse the value as a color
            if ($this->convertToColor($val) !== null) {
                $value['color'] = $this->convertBackgroundColor($val, null);
            } else {
                // try to parse the value as a repeat
                $repeat = $this->convertBackgroundRepeat($val);

                // if ok => it is repeated
                if ($repeat) {
                    $value['repeat'] = $repeat;
                    // else => it could only be a position
                } else {
                    if ($pos !== '') {
                        $pos .= ' ';
                    }
                    $pos .= $val;
                }
            }
        }

        // if we have a position to parse
        if ($pos !== '') {
            $value['position'] = $this->convertBackgroundPosition($pos) ?? $value['position'];
        }
    }

    /**
     * Convert a background color: null if there is nothing to draw. A value that is not a color is ignored
     *
     * @param string $css color to convert
     * @param float[]|null $current color to keep if the value is ignored
     * @return float[]|null
     */
    public function convertBackgroundColor(string $css, ?array $current): ?array
    {
        $color = $this->convertToColor($css);
        if ($color === null) {
            return $current;
        }
        if ($color[0] === null) {
            return null;
        }

        return $color;
    }

    /**
     * Convert the image of a background or of a bullet
     *
     * @return string|null path or address of the image, null if there is none
     */
    public function convertImage(string $css): ?string
    {
        if (!preg_match('/^url\(([^)]*+)\)$/i', trim($css), $match)) {
            return null;
        }

        $image = trim($match[1], " '\"");
        if ($image === '') {
            return null;
        }

        return $image;
    }

    /**
     * @param string $css one or two values. The keywords can be in any order, but a distance is horizontal, then vertical
     *
     * @return array|null (x, y): in mm, or in percent like 50%. Null if the position is not valid
     */
    public function convertBackgroundPosition(string $css): ?array
    {
        $values = preg_split('/\s+/', strtolower($css), -1, PREG_SPLIT_NO_EMPTY);
        if (count($values) === 1) {
            $values[] = 'center';
        }
        if (count($values) !== 2) {
            return null;
        }

        $horizontal = ['left' => '0%', 'center' => '50%', 'right' => '100%'];
        $vertical = ['top' => '0%', 'center' => '50%', 'bottom' => '100%'];

        // like "top left", or "top center"
        if (isset($vertical[$values[0]], $horizontal[$values[1]])) {
            $values = array_reverse($values);
        }

        $x = $horizontal[$values[0]] ?? $this->convertPosition($values[0]);
        $y = $vertical[$values[1]] ?? $this->convertPosition($values[1]);
        if (($x === null) || ($y === null)) {
            return null;
        }

        return [$x, $y];
    }

    /**
     * @return float|string|null distance in mm, or percentage. Null if the position is not valid
     */
    protected function convertPosition(string $css): float|string|null
    {
        if (preg_match('/^-?[0-9.]+%$/', $css)) {
            return $css;
        }

        return $this->convertToMM($css);
    }

    /**
     * @return string|array|null contain, cover, or the width and the height of the image: in mm, in percent (like 50%), or null for auto.
     *                           Null if the image keeps its own size, or if the size is not valid
     */
    public function convertBackgroundSize(string $css): string|array|null
    {
        $css = strtolower(trim($css));
        if (in_array($css, ['contain', 'cover'], true)) {
            return $css;
        }

        $values = preg_split('/\s+/', $css);
        if (count($values) > 2) {
            return null;
        }

        $size = [null, null];
        foreach ($values as $key => $value) {
            if ($value === 'auto') {
                continue;
            }

            // the percentages depend on the size of the block
            $distance = $this->convertToMM($value, 100.);
            if (($distance === null) || !is_finite($distance) || ($distance <= 0.)) {
                return null;
            }

            $size[$key] = $distance;
            if (str_ends_with($value, '%')) {
                $size[$key] = $distance . '%';
            }
        }

        if ($size === [null, null]) {
            return null;
        }

        return $size;
    }

    public function convertBackgroundRepeat(string $css): ?array
    {
        switch (strtolower($css)) {
            case 'repeat':
                return [true, true];
            case 'repeat-x':
                return [true, false];
            case 'repeat-y':
                return [false, true];
            case 'no-repeat':
                return [false, false];
        }
        return null;
    }

    /**
     * Values of a property separated by spaces. The ones of a function, like rgb(1, 2, 3), are not separated
     *
     * @return string[]
     */
    public function splitValues(string $css): array
    {
        return preg_split('/\s+/', preg_replace('/,\s+/', ',', $css), -1, PREG_SPLIT_NO_EMPTY);
    }

    /**
     * Read from 1 to 4 values, for the four sides
     *
     * @return array<string, string> values of the sides t, r, b and l, empty if there is no value
     */
    public function splitSides(string $css): array
    {
        $values = $this->splitValues($css);
        if ($values === []) {
            return [];
        }

        return array_combine(self::SIDES, $this->completeSides($values));
    }

    /**
     * Complete the values of the sides (top, right, bottom, left) or of the corners: a missing one is the one of the opposite
     *
     * @param array<int, float|string> $values from 1 to 4 values
     *
     * @return array<int, float|string>
     */
    public function completeSides(array $values): array
    {
        $second = $values[1] ?? $values[0];

        return [$values[0], $second, $values[2] ?? $values[0], $values[3] ?? $second];
    }
}

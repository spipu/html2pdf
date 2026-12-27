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
     * $css distance to convert: a number (any number valid for PHP, like 10, -1.5, +5 or 1e-5),
     *      followed by an optional unit (px by default, pt, in, mm or %)
     * $old parent distance, used by the % unit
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
     * $css font size to convert
     * $parent parent font size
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
        $css = explode(' ', $css);

        foreach ($css as $k => $v) {
            $v = trim($v);
            if ($v !== '') {
                $v = $this->convertToMM($v, 0);
                if ($v !== null) {
                    $css[$k] = $v;
                } else {
                    unset($css[$k]);
                }
            } else {
                unset($css[$k]);
            }
        }

        return array_values($css);
    }

    /**
     * convert a css color to an RGB array
     *
     * @return array (r, g, b)
     */
    public function convertToColor(string $css, ?bool &$res): array
    {
        $css = trim($css);
        $res = true;

        // if transparent => return null
        if (strtolower($css) === 'transparent') {
            return [null, null, null];
        }

        // HTML color
        if (isset($this->htmlColor[strtolower($css)])) {
            $css = $this->htmlColor[strtolower($css)];
            $r = floatVal(hexdec(substr($css, 0, 2)));
            $g = floatVal(hexdec(substr($css, 2, 2)));
            $b = floatVal(hexdec(substr($css, 4, 2)));
            return [$r, $g, $b];
        }

        // like #FFFFFF
        if (preg_match('/^#[0-9A-Fa-f]{6}$/isU', $css)) {
            $r = floatVal(hexdec(substr($css, 1, 2)));
            $g = floatVal(hexdec(substr($css, 3, 2)));
            $b = floatVal(hexdec(substr($css, 5, 2)));
            return [$r, $g, $b];
        }

        // like #FFF
        if (preg_match('/^#[0-9A-F]{3}$/isU', $css)) {
            $r = floatVal(hexdec(substr($css, 1, 1).substr($css, 1, 1)));
            $g = floatVal(hexdec(substr($css, 2, 1).substr($css, 2, 1)));
            $b = floatVal(hexdec(substr($css, 3, 1).substr($css, 3, 1)));
            return [$r, $g, $b];
        }

        // like rgb(100, 100, 100)
        $sub = '[\s]*([0-9%\.]+)[\s]*';
        if (preg_match('/rgb\('.$sub.','.$sub.','.$sub.'\)/isU', $css, $match)) {
            $r = $this->convertSubColor($match[1]);
            $g = $this->convertSubColor($match[2]);
            $b = $this->convertSubColor($match[3]);
            return [$r * 255., $g * 255., $b * 255.];
        }

        // like cmyk(100, 100, 100, 100)
        $sub = '[\s]*([0-9%\.]+)[\s]*';
        if (preg_match('/cmyk\('.$sub.','.$sub.','.$sub.','.$sub.'\)/isU', $css, $match)) {
            $c = $this->convertSubColor($match[1]);
            $m = $this->convertSubColor($match[2]);
            $y = $this->convertSubColor($match[3]);
            $k = $this->convertSubColor($match[4]);
            return [$c * 100., $m * 100., $y * 100., $k * 100.];
        }

        $res = false;
        return [0., 0., 0.];
    }

    /**
     * color value to convert
     *
     * @return float $c 0.->1.
     */
    protected function convertSubColor(string $c): float
    {
        if (substr($c, -1) === '%') {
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
     * $css css background properties
     * $value parsed values (by reference, because, there is a legacy of the parent CSS properties)
     */
    public function convertBackground(string $css, array &$value): void
    {
        // is there an image ?
        $text = '/url\(([^)]*)\)/isU';
        if (preg_match($text, $css, $match)) {
            $value['image'] = $this->convertBackgroundImage($match[0]);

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
            $ok = false;
            $color = $this->convertToColor($val, $ok);

            // if ok => it is a color
            if ($ok) {
                $value['color'] = $color;
                // else if transparent => no color
            } elseif ($val === 'transparent') {
                $value['color'] = null;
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
            // try to read it
            $pos = $this->convertBackgroundPosition($pos, $ok);
            if ($ok) {
                $value['position'] = $pos;
            }
        }
    }

    /**
     * @return float[]|null
     */
    public function convertBackgroundColor(string $css): ?array
    {
        $res = null;
        if ($css === 'transparent') {
            return null;
        }

        return $this->convertToColor($css, $res);
    }

    public function convertBackgroundImage(string $css): ?string
    {
        if ($css === 'none') {
            return null;
        }

        if (preg_match('/^url\(([^)]*)\)$/isU', $css, $match)) {
            return $match[1];
        }

        return null;
    }

    /**
     * @return array|null (x, y), or null if the position is not valid
     *
     * $res flag if convert is ok or not
     */
    public function convertBackgroundPosition(string $css, ?bool &$res): ?array
    {
        $res = false;

        $css = explode(' ', trim((string) preg_replace('/[\s]+/', ' ', $css)));

        // we must have 2 values. if 0 or >2 : error. if 1 => put center for 2
        if (count($css)<2) {
            if ($css[0] === '') {
                return null;
            }
            $css[1] = 'center';
        }
        if (count($css)>2) {
            return null;
        }

        $x = 0.;
        $y = 0.;
        $res = true;

        if ($css[0] === 'left') {
            $x = '0%';
        } elseif ($css[0] === 'center') {
            $x = '50%';
        } elseif ($css[0] === 'right') {
            $x = '100%';
        } elseif ($css[0] === 'top') {
            $y = '0%';
        } elseif ($css[0] === 'bottom') {
            $y = '100%';
        } elseif (preg_match('/^[-]?[0-9\.]+%$/isU', $css[0])) {
            $x = $css[0];
        } elseif ($this->convertToMM($css[0]) !== null) {
            $x = $this->convertToMM($css[0]);
        } else {
            $res = false;
        }

        if ($css[1] === 'left') {
            $x = '0%';
        } elseif ($css[1] === 'right') {
            $x = '100%';
        } elseif ($css[1] === 'top') {
            $y = '0%';
        } elseif ($css[1] === 'center') {
            $y = '50%';
        } elseif ($css[1] === 'bottom') {
            $y = '100%';
        } elseif (preg_match('/^[-]?[0-9\.]+%$/isU', $css[1])) {
            $y = $css[1];
        } elseif ($this->convertToMM($css[1]) !== null) {
            $y = $this->convertToMM($css[1]);
        } else {
            $res = false;
        }

        return [$x, $y];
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
        switch ($css) {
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
}

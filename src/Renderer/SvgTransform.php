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

namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Parsing\CssConverter;

/**
 * Convert the transform attribute of the SVG tags into a matrix
 */
class SvgTransform
{
    private CssConverter $cssConverter;

    public function __construct(CssConverter $cssConverter)
    {
        $this->cssConverter = $cssConverter;
    }

    /**
     * @param string $transform transformations to apply one after the other, like "translate(10mm, 5mm) rotate(45)"
     * @param float $width width of the drawing, in mm: the horizontal percentages depend on it
     * @param float $height height of the drawing, in mm: the vertical percentages depend on it
     *
     * @return float[]|null matrix of the transformation, null if there is none
     */
    public function getMatrix(string $transform, float $width, float $height): ?array
    {
        preg_match_all('/([a-z]+)\(([^)]*)\)/i', $transform, $actions, PREG_SET_ORDER);

        $result = null;
        foreach ($actions as [, $name, $values]) {
            foreach ($this->getMatrices(strtolower($name), $this->splitValues($values), $width, $height) as $matrix) {
                $result = (($result === null) ? $matrix : $this->multiply($result, $matrix));
            }
        }

        return $result;
    }

    /**
     * Like in SVG, the values are separated by commas or by spaces
     *
     * @return array<int, string> values by position, without the empty ones
     */
    private function splitValues(string $values): array
    {
        return array_filter(preg_split('/\s*,\s*|\s+/', trim($values)), static fn (string $value): bool => ($value !== ''));
    }

    /**
     * @param string $name name of the transformation
     * @param array<int, string> $values values by position
     * @param float $width width of the drawing, in mm
     * @param float $height height of the drawing, in mm
     *
     * @return array<int, array<int, float|null>> matrices to apply, empty if the transformation is unknown
     */
    private function getMatrices(string $name, array $values, float $width, float $height): array
    {
        switch ($name) {
            case 'scale':
                $scaleX = (float) ($values[0] ?? 1.);
                return [[$scaleX, 0., 0., (float) ($values[1] ?? $scaleX), 0., 0.]];

            case 'translate':
                return [[
                    1.,
                    0.,
                    0.,
                    1.,
                    $this->cssConverter->convertToMM($values[0] ?? '0', $width),
                    $this->cssConverter->convertToMM($values[1] ?? '0', $height),
                ]];

            case 'rotate':
                return $this->getRotationMatrices(
                    deg2rad((float) ($values[0] ?? 0.)),
                    (float) $this->cssConverter->convertToMM($values[1] ?? '0', $width),
                    (float) $this->cssConverter->convertToMM($values[2] ?? '0', $height)
                );

            case 'skewx':
                return [[1., 0., tan(deg2rad((float) ($values[0] ?? 0.))), 1., 0., 0.]];

            case 'skewy':
                return [[1., tan(deg2rad((float) ($values[0] ?? 0.))), 0., 1., 0., 0.]];

            case 'matrix':
                return [[
                    (float) ($values[0] ?? 0.),
                    (float) ($values[1] ?? 0.),
                    (float) ($values[2] ?? 0.),
                    (float) ($values[3] ?? 0.),
                    $this->cssConverter->convertToMM($values[4] ?? '0', $width),
                    $this->cssConverter->convertToMM($values[5] ?? '0', $height),
                ]];
        }

        return [];
    }

    /**
     * @param float $angle angle in radians
     * @param float $x horizontal position of the center of the rotation, in mm
     * @param float $y vertical position of the center of the rotation, in mm
     *
     * @return array<int, float[]>
     */
    private function getRotationMatrices(float $angle, float $x, float $y): array
    {
        $rotation = [cos($angle), sin($angle), -sin($angle), cos($angle), 0., 0.];
        if (($x === 0.) && ($y === 0.)) {
            return [$rotation];
        }

        return [[1., 0., 0., 1., $x, $y], $rotation, [1., 0., 0., 1., -$x, -$y]];
    }

    private function multiply(array $first, array $second): array
    {
        return [
            $first[0] * $second[0] + $first[2] * $second[1],
            $first[1] * $second[0] + $first[3] * $second[1],
            $first[0] * $second[2] + $first[2] * $second[3],
            $first[1] * $second[2] + $first[3] * $second[3],
            $first[0] * $second[4] + $first[2] * $second[5] + $first[4],
            $first[1] * $second[4] + $first[3] * $second[5] + $first[5],
        ];
    }
}

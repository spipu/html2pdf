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

use Spipu\Html2Pdf\Model\SvgMatrix;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\SvgValueParser;

/**
 * Convert the transform attribute of the SVG tags into a matrix
 */
class SvgTransform
{
    private CssConverter $cssConverter;
    private SvgValueParser $valueParser;

    public function __construct(CssConverter $cssConverter, SvgValueParser $valueParser)
    {
        $this->cssConverter = $cssConverter;
        $this->valueParser = $valueParser;
    }

    /**
     * @param string $transform transformations to apply one after the other, like "translate(10mm, 5mm) rotate(45)"
     * @param float $width width of the drawing, in mm: the horizontal percentages depend on it
     * @param float $height height of the drawing, in mm: the vertical percentages depend on it
     *
     * @return SvgMatrix|null null if there is no transformation
     */
    public function getMatrix(string $transform, float $width, float $height): ?SvgMatrix
    {
        preg_match_all('/([a-z]+)\(([^)]*)\)/i', $transform, $actions, PREG_SET_ORDER);

        $result = null;
        foreach ($actions as [, $name, $values]) {
            foreach ($this->getMatrices(strtolower($name), $this->valueParser->parse($values), $width, $height) as $matrix) {
                $result = ($result?->multiply($matrix) ?? $matrix);
            }
        }

        return $result;
    }

    /**
     * @param string $name name of the transformation
     * @param array<int, string> $values values by position
     * @param float $width width of the drawing, in mm
     * @param float $height height of the drawing, in mm
     *
     * @return SvgMatrix[] matrices to apply, empty if the transformation is unknown
     */
    private function getMatrices(string $name, array $values, float $width, float $height): array
    {
        switch ($name) {
            case 'scale':
                $scaleX = (float) ($values[0] ?? 1.);
                return [new SvgMatrix($scaleX, 0., 0., (float) ($values[1] ?? $scaleX))];

            case 'translate':
                return [$this->getTranslation(
                    (float) $this->cssConverter->convertToMM($values[0] ?? '0', $width),
                    (float) $this->cssConverter->convertToMM($values[1] ?? '0', $height)
                )];

            case 'rotate':
                return $this->getRotationMatrices(
                    deg2rad((float) ($values[0] ?? 0.)),
                    (float) $this->cssConverter->convertToMM($values[1] ?? '0', $width),
                    (float) $this->cssConverter->convertToMM($values[2] ?? '0', $height)
                );

            case 'skewx':
                return [new SvgMatrix(1., 0., tan(deg2rad((float) ($values[0] ?? 0.))))];

            case 'skewy':
                return [new SvgMatrix(1., tan(deg2rad((float) ($values[0] ?? 0.))))];

            case 'matrix':
                return [new SvgMatrix(
                    (float) ($values[0] ?? 0.),
                    (float) ($values[1] ?? 0.),
                    (float) ($values[2] ?? 0.),
                    (float) ($values[3] ?? 0.),
                    (float) $this->cssConverter->convertToMM($values[4] ?? '0', $width),
                    (float) $this->cssConverter->convertToMM($values[5] ?? '0', $height)
                )];
        }

        return [];
    }

    /**
     * @param float $angle angle in radians
     * @param float $x horizontal position of the center of the rotation, in mm
     * @param float $y vertical position of the center of the rotation, in mm
     *
     * @return SvgMatrix[]
     */
    private function getRotationMatrices(float $angle, float $x, float $y): array
    {
        $rotation = new SvgMatrix(cos($angle), sin($angle), -sin($angle), cos($angle));
        if (($x === 0.) && ($y === 0.)) {
            return [$rotation];
        }

        return [$this->getTranslation($x, $y), $rotation, $this->getTranslation(-$x, -$y)];
    }

    private function getTranslation(float $x, float $y): SvgMatrix
    {
        return new SvgMatrix(1., 0., 0., 1., $x, $y);
    }
}

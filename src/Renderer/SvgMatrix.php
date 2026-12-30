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

/**
 * Matrix of a SVG transformation. Its values have the names of the SVG specification: matrix(a, b, c, d, e, f)
 */
class SvgMatrix
{
    public readonly float $a;
    public readonly float $b;
    public readonly float $c;
    public readonly float $d;
    public readonly float $e;
    public readonly float $f;

    /**
     * Without values, the matrix changes nothing
     *
     * @param float $a horizontal scale
     * @param float $b vertical skew
     * @param float $c horizontal skew
     * @param float $d vertical scale
     * @param float $e horizontal move, in mm
     * @param float $f vertical move, in mm
     */
    public function __construct(float $a = 1., float $b = 0., float $c = 0., float $d = 1., float $e = 0., float $f = 0.)
    {
        $this->a = $a;
        $this->b = $b;
        $this->c = $c;
        $this->d = $d;
        $this->e = $e;
        $this->f = $f;
    }

    /**
     * @param SvgMatrix $next transformation written after this one, or on a tag inside the one of this matrix
     */
    public function multiply(SvgMatrix $next): self
    {
        return new self(
            $this->a * $next->a + $this->c * $next->b,
            $this->b * $next->a + $this->d * $next->b,
            $this->a * $next->c + $this->c * $next->d,
            $this->b * $next->c + $this->d * $next->d,
            $this->a * $next->e + $this->c * $next->f + $this->e,
            $this->b * $next->e + $this->d * $next->f + $this->f
        );
    }

    /**
     * Position of a point once it is transformed
     *
     * @return array{0: float, 1: float}
     */
    public function transform(float $x, float $y): array
    {
        return [
            $x * $this->a + $y * $this->c + $this->e,
            $x * $this->b + $y * $this->d + $this->f,
        ];
    }
}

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

namespace Spipu\Html2Pdf\Layout;

/**
 * Size of a content measured by a sub Html2Pdf, in mm
 */
class ContentSize
{
    public readonly float $width;
    public readonly float $height;
    public readonly int $nbPages;

    public function __construct(float $width, float $height, int $nbPages)
    {
        $this->width = $width;
        $this->height = $height;
        $this->nbPages = $nbPages;
    }
}

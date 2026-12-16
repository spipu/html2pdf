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

namespace Spipu\Html2Pdf\Extension\Core;

use Spipu\Html2Pdf\Extension\AbstractExtension;
use Spipu\Html2Pdf\Tag\Svg;

class SvgExtension extends AbstractExtension
{
    public function getName(): string
    {
        return 'core_svg';
    }

    protected function initTags(): array
    {
        return array(
            new Svg\Circle(),
            new Svg\Draw(),
            new Svg\Ellipse(),
            new Svg\G(),
            new Svg\Line(),
            new Svg\Path(),
            new Svg\Polygon(),
            new Svg\Polyline(),
            new Svg\Rect(),
        );
    }
}

<?php
/**
 * Html2Pdf Library - Tag class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tag\Barcode;

use Spipu\Html2Pdf\Tag\AbstractRendererTag;

class Barcode extends AbstractRendererTag
{
    public function getName(): string
    {
        return 'barcode';
    }

    public function open(array $properties): bool
    {
        $this->renderers->getBarcode()->drawBarcode($properties);

        return true;
    }

    public function close(array $properties): bool
    {
        return true;
    }
}

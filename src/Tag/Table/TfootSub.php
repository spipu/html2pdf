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

namespace Spipu\Html2Pdf\Tag\Table;

use Spipu\Html2Pdf\Tag\AbstractRendererTag;

/**
 * It is not a real tag, and it can not be used in the HTML: it replaces tfoot when its rows are drawn
 */
class TfootSub extends AbstractRendererTag
{
    public function getName(): string
    {
        return '#tfoot';
    }

    public function open(array $properties): bool
    {
        return $this->renderers->getTable()->openStyleGroup($properties, 'tfoot');
    }

    public function close(array $properties): bool
    {
        return $this->renderers->getTable()->closeStyleGroup();
    }
}

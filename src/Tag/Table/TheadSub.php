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
 * It is not a real tag, and it can not be used in the HTML: it replaces thead when its rows are drawn
 */
class TheadSub extends AbstractRendererTag
{
    public function getName(): string
    {
        return '#thead';
    }

    public function open(array $properties): bool
    {
        return $this->renderers->getTable()->openStyleGroup($properties, 'thead');
    }

    public function close(array $properties): bool
    {
        return $this->renderers->getTable()->closeStyleGroup();
    }
}

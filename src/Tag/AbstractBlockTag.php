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

namespace Spipu\Html2Pdf\Tag;

/**
 * used by all the block tags
 */
abstract class AbstractBlockTag extends AbstractRendererTag
{
    public function open(array $properties): bool
    {
        return $this->renderers->getBlock()->open($properties, $this->getName());
    }

    public function close(array $properties): bool
    {
        return $this->renderers->getBlock()->close($this->getName());
    }
}

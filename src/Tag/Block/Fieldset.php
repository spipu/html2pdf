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

namespace Spipu\Html2Pdf\Tag\Block;

use Spipu\Html2Pdf\Tag\AbstractBlockTag;

class Fieldset extends AbstractBlockTag
{
    public function getName(): string
    {
        return 'fieldset';
    }

    public function open(array $properties): bool
    {
        return $this->renderers->getBlock()->openFieldset($properties);
    }
}

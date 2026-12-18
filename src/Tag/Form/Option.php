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

namespace Spipu\Html2Pdf\Tag\Form;

use Spipu\Html2Pdf\Tag\AbstractFormTag;

class Option extends AbstractFormTag
{
    public function getName(): string
    {
        return 'option';
    }

    public function open(array $properties): bool
    {
        $this->renderers->getForm()->addSelectOption(
            $properties['value'] ?? null,
            $this->renderers->getForm()->readText(),
            $this->isEnabled($properties, 'selected')
        );

        return true;
    }
}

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

class Select extends AbstractFormTag
{
    public function getName(): string
    {
        return 'select';
    }

    public function open(array $properties): bool
    {
        $properties['name'] = $this->renderers->getForm()->registerField($properties['name'] ?? null);

        $this->openStyle($properties);
        $size = max(1, (int) ($properties['size'] ?? 1));
        $this->renderers->getForm()->startSelect($properties['name'], isset($properties['multiple']), $size);

        return true;
    }

    public function close(array $properties): bool
    {
        $select = $this->renderers->getForm()->stopSelect();
        if ($select !== null) {
            $this->drawSelect($select);
        }

        $this->closeStyle();

        return true;
    }

    protected function drawSelect(array $select): void
    {
        $posX = $this->pdf->GetX();
        $posY = $this->pdf->GetY();

        $width = ($this->parsingCss->value['width'] ?: 50);
        $height = 1.08 * $this->parsingCss->value['font-size'] * 1.07 * $select['size'] + 1.;

        $style = $this->parsingCss->getFormStyle();
        if ($select['multiple']) {
            $style['multipleSelection'] = 'true';
        }

        $method = (($select['size'] > 1) ? 'ListBox' : 'ComboBox');
        $this->pdf->{$method}($select['name'], $width, $height, $select['options'], $style);

        $this->renderers->getForm()->addField($posX, $posY, $width, $height);
    }
}

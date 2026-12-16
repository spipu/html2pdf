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

class Textarea extends AbstractFormTag
{
    public function getName(): string
    {
        return 'textarea';
    }

    public function open(array $properties): bool
    {
        $properties['name'] = $this->renderers->getForm()->registerField($properties['name'] ?? null);

        $this->openStyle($properties);

        $posX = $this->pdf->GetX();
        $posY = $this->pdf->GetY();

        $nbCols = ((int) ($properties['cols'] ?? 0) ?: 22);
        $nbRows = ((int) ($properties['rows'] ?? 0) ?: 3);

        $fontSize = $this->parsingCss->value['font-size'];
        $width = 0.65 * $fontSize * $nbCols + 1.;
        $height = 1.08 * $fontSize * 1.07 * $nbRows + 3.;

        $style = $this->parsingCss->getFormStyle();
        $style['multiline'] = true;
        $style['value'] = $this->renderers->getForm()->readText();
        $style['readonly'] = $this->isReadOnly($properties);

        $this->pdf->TextField($properties['name'], $width, $height, $style, [], $posX, $posY);

        $this->renderers->getForm()->addField($posX, $posY, $width, $height);

        return true;
    }

    public function close(array $properties): bool
    {
        $this->closeStyle();

        return true;
    }
}

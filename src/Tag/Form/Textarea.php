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

        $nbCols = ((int) ($properties['cols'] ?? 0) ?: 22);
        $nbRows = ((int) ($properties['rows'] ?? 0) ?: 3);

        $fontSize = $this->parsingCss->value['font-size'];
        // the CSS size has priority over the cols and rows attributes, like in HTML
        $width = ($this->parsingCss->value['width'] ?: 0.65 * $fontSize * $nbCols + 1.);
        $height = ($this->parsingCss->value['height'] ?: 1.08 * $fontSize * 1.07 * $nbRows + 3.);
        $ascent = $this->getAscent($height, true);
        $posX = $this->pdf->GetX();
        $posY = $this->renderers->getForm()->getFieldY($ascent);

        $style = $this->parsingCss->getFormStyle();
        $style['multiline'] = true;
        $style['value'] = $this->renderers->getForm()->readText();
        $style['readonly'] = $this->isEnabled($properties, 'readonly');
        $appearance = $this->pdf->getFieldAppearance($width, $height, $style['value'], $style, false);

        $this->pdf->TextField($properties['name'], $width, $height, $style, ['ap' => $appearance], $posX, $posY);

        $this->renderers->getForm()->addField($posX, $posY, $width, $height, $ascent);

        return true;
    }

    public function close(array $properties): bool
    {
        $this->closeStyle();

        return true;
    }
}

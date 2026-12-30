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

class Input extends AbstractFormTag
{
    public function getName(): string
    {
        return 'input';
    }

    public function open(array $properties): bool
    {
        $properties['name'] = $this->renderers->getForm()->registerField($properties['name'] ?? null);
        $properties['value'] = $properties['value'] ?? '';
        $properties['type'] = strtolower($properties['type'] ?? 'text');

        if (!in_array($properties['type'], ['button', 'checkbox', 'hidden', 'radio', 'reset', 'submit', 'text'], true)) {
            $properties['type'] = 'text';
        }

        $this->openStyle($properties);
        $this->drawInput($properties);
        $this->closeStyle();

        return true;
    }

    protected function drawInput(array $properties): void
    {
        switch ($properties['type']) {
            case 'checkbox':
            case 'radio':
                $this->drawChoice($properties);
                break;

            case 'hidden':
                $this->drawHidden($properties);
                break;

            case 'submit':
                $action = ['S' => 'SubmitForm', 'F' => $this->renderers->getForm()->getAction(), 'Flags' => ['ExportFormat']];
                $this->drawButton($properties, $action);
                break;

            case 'reset':
                $this->drawButton($properties, ['S' => 'ResetForm']);
                break;

            case 'button':
                $this->drawButton($properties, $properties['onclick'] ?? '');
                break;

            default:
                $this->drawText($properties);
                break;
        }
    }

    protected function drawChoice(array $properties): void
    {
        $name = $properties['name'];
        $value = $properties['value'];
        $checked = $this->isEnabled($properties, 'checked');
        $style = $this->parsingCss->getFormStyle();

        $size = 4.;
        $ascent = $this->getAscent($size, false);
        $posX = $this->pdf->GetX();
        $posY = $this->renderers->getForm()->getFieldY($ascent);

        if ($properties['type'] === 'checkbox') {
            $this->pdf->CheckBox($name, $size, $checked, $style, [], ($value ?: 'Yes'), $posX, $posY);
        }
        if ($properties['type'] === 'radio') {
            $this->pdf->RadioButton($name, $size, $style, [], ($value ?: 'On'), $checked, $posX, $posY);
        }

        $this->renderers->getForm()->addField($posX, $posY, $size, $size, $ascent);
    }

    protected function drawHidden(array $properties): void
    {
        $posX = $this->pdf->GetX();
        $posY = $this->pdf->GetY();

        $style = $this->parsingCss->getFormStyle();
        $style['value'] = $properties['value'];

        $this->pdf->TextField($properties['name'], 0, 0, $style, [], $posX, $posY);

        $this->renderers->getForm()->addField($posX, $posY, 0., 0.);
    }

    protected function drawText(array $properties): void
    {
        $width = ($this->parsingCss->style['width'] ?: 40);
        $height = ($this->parsingCss->style['height'] ?: $this->getLineHeight() * 1.3);
        $ascent = $this->getAscent($height, false);
        $posX = $this->pdf->GetX();
        $posY = $this->renderers->getForm()->getFieldY($ascent);

        $style = $this->parsingCss->getFormStyle();
        $style['value'] = $properties['value'];
        $style['readonly'] = $this->isEnabled($properties, 'readonly');
        $appearance = $this->pdf->getFieldAppearance($width, $height, $properties['value'], $style, true);

        $this->pdf->TextField($properties['name'], $width, $height, $style, ['ap' => $appearance], $posX, $posY);

        $this->renderers->getForm()->addField($posX, $posY, $width, $height, $ascent);
    }

    /**
     * @param array $properties attributes of the tag
     * @param array|string $action PDF action, or JavaScript code
     */
    protected function drawButton(array $properties, array|string $action): void
    {
        $width = ($this->parsingCss->style['width'] ?: 40);
        $height = ($this->parsingCss->style['height'] ?: $this->getLineHeight() * 1.3);
        $ascent = $this->getAscent($height, false);
        $posX = $this->pdf->GetX();
        $posY = $this->renderers->getForm()->getFieldY($ascent);
        $style = $this->parsingCss->getFormStyle();

        // TCPDF always draws a grey button: its appearance is replaced only if the CSS gives a background or a border
        $options = [];
        if (isset($style['fillColor']) || isset($style['strokeColor'])) {
            $style = array_merge(['fillColor' => [204, 204, 204], 'strokeColor' => [51, 51, 51]], $style, ['alignment' => 'center']);
            $options['ap'] = $this->pdf->getFieldAppearance($width, $height, $properties['value'], $style, true);
        }

        $this->pdf->Button($properties['name'], $width, $height, $properties['value'], $action, $style, $options, $posX, $posY);

        $this->renderers->getForm()->addField($posX, $posY, $width, $height, $ascent);
    }

    protected function getLineHeight(): float
    {
        return 1.08 * $this->parsingCss->style['font-size'];
    }
}

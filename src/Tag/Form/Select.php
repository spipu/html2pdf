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
        $width = ($this->parsingCss->value['width'] ?: 50);
        $height = ($this->parsingCss->value['height'] ?: 1.08 * $this->parsingCss->value['font-size'] * 1.07 * $select['size'] + 1.);

        $style = $this->parsingCss->getFormStyle();
        if ($select['multiple']) {
            $style['multipleSelection'] = 'true';
        }

        $selection = $this->getSelection($select);
        $isList = ($select['size'] > 1);
        $ascent = $this->getAscent($height, $isList);
        $posX = $this->pdf->GetX();
        $posY = $this->renderers->getForm()->getFieldY($ascent);

        // a list displays all its options, a drop-down list only the selected one
        $labels = array_column($select['options'], 1);
        $text = ($isList ? implode("\n", $labels) : ($labels[$selection['i'][0] ?? -1] ?? ''));
        $selectedLines = ($isList ? ($selection['i'] ?? []) : []);
        $selection['ap'] = $this->pdf->getFieldAppearance($width, $height, $text, $style, !$isList, $selectedLines);

        $method = ($isList ? 'ListBox' : 'ComboBox');
        $this->pdf->{$method}(
            $select['name'],
            $width,
            $height,
            $this->getOptions($select['options']),
            $style,
            $selection,
            $posX,
            $posY
        );

        $this->renderers->getForm()->addField($posX, $posY, $width, $height, $ascent);
    }

    /**
     * An option is given as its label alone when its value is the same
     *
     * @return array<string|string[]>
     */
    protected function getOptions(array $options): array
    {
        return array_map(
            static fn (array $option): string|array => (($option[0] === $option[1]) ? $option[1] : $option),
            $options
        );
    }

    /**
     * Value, default value and indexes of the selected options. Like in HTML, a drop-down list without selected option
     * selects its first one, and only a multiple list can have several selected options.
     * The value of a multiple list is not given: TCPDF writes an array of values without its brackets and quotes
     */
    protected function getSelection(array $select): array
    {
        $indexes = $select['selected'];
        if (($indexes === []) && ($select['size'] === 1) && ($select['options'] !== [])) {
            $indexes = [0];
        }
        if (!$select['multiple']) {
            $indexes = array_slice($indexes, -1);
        }
        if ($indexes === []) {
            return [];
        }
        if ($select['multiple']) {
            return ['i' => $indexes];
        }

        $value = $select['options'][$indexes[0]][0];

        return ['v' => $value, 'dv' => $value, 'i' => $indexes];
    }
}

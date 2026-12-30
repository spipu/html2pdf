<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\HtmlContent;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * State of the form being drawn, and place of its fields in the document
 */
class FormRenderer
{
    private TcpdfProxy $pdf;
    private HtmlContent $htmlContent;
    private Layout $layout;

    private ?string $action = null;
    /**
     * @var array<string, bool>
     */
    private array $fieldNames = [];

    private ?array $select = null;

    public function __construct(TcpdfProxy $pdf, HtmlContent $htmlContent, Layout $layout)
    {
        $this->pdf = $pdf;
        $this->htmlContent = $htmlContent;
        $this->layout = $layout;
    }

    public function startForm(string $action): void
    {
        $this->action = $action;
    }

    public function stopForm(): void
    {
        $this->action = null;
    }

    /**
     * Get the action of the current form, null if we are not in a form
     */
    public function getAction(): ?string
    {
        return $this->action;
    }

    /**
     * Register a field and get its final name, an automatic one is given to the fields without name
     */
    public function registerField(?string $name): string
    {
        if ($name === null) {
            $name = 'champs_pdf_'.(count($this->fieldNames) + 1);
        }

        $name = strtolower($name);
        $this->fieldNames[$name] = true;

        return $name;
    }

    /**
     * @param string $name name of the field
     * @param bool $multiple true if several options can be selected
     * @param int $size number of visible options
     */
    public function startSelect(string $name, bool $multiple, int $size): void
    {
        if ($multiple && ($size < 3)) {
            $size = 3;
        }

        $this->select = [
            'name'     => $name,
            'multiple' => $multiple,
            'size'     => $size,
            'options'  => [],
            'selected' => [],
        ];
    }

    /**
     * Without value, the value of an option is its label, like in HTML
     */
    public function addSelectOption(?string $value, string $label, bool $selected): void
    {
        if ($this->select === null) {
            return;
        }

        $this->select['options'][] = [$value ?? $label, $label];
        if ($selected) {
            $this->select['selected'][] = count($this->select['options']) - 1;
        }
    }

    /**
     * Stop the current select and get its definition, null if there is no select:
     * name, multiple, size, options ([value, label]) and selected (indexes of the selected options)
     */
    public function stopSelect(): ?array
    {
        $select = $this->select;
        $this->select = null;

        return $select;
    }

    /**
     * Get the text of the current tag, and move the parsing after it: it is not written in the document
     */
    public function readText(): string
    {
        $codes = $this->htmlContent->getLevel($this->htmlContent->position);
        $this->htmlContent->position += count($codes);

        if (count($codes) === 0) {
            return '';
        }

        return $codes[0]->getParam('#txt', '');
    }

    /**
     * Position of a field from the top of the current line, aligned on the baseline of the text
     *
     * @param float $ascent height of the field above the baseline, in mm, see AbstractFormTag::getAscent
     */
    public function getFieldY(float $ascent): float
    {
        return $this->pdf->GetY() + $this->layout->getAlignedElementY($ascent);
    }

    /**
     * Add the area of a field to the current line, and move after it. A field without ascent is not aligned
     */
    public function addField(float $posX, float $posY, float $width, float $height, ?float $ascent = null): void
    {
        if ($ascent === null) {
            $this->layout->addElement($posX, $posY, $width, $height);
        }
        if ($ascent !== null) {
            $this->layout->addAlignedElement($posX, $posY, $width, $height, $ascent);
        }
        $this->pdf->SetX($posX + $width);
    }
}

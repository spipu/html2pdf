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

class Form extends AbstractFormTag
{
    public function getName(): string
    {
        return 'form';
    }

    public function open(array $properties): bool
    {
        $this->openStyle($properties);

        $this->pdf->setFormDefaultProp(
            [
                'lineWidth'   => 1,
                'borderStyle' => 'solid',
                'fillColor'   => [220, 220, 255],
                'strokeColor' => [128, 128, 200],
            ]
        );

        $this->renderers->getForm()->startForm($properties['action'] ?? '');

        return true;
    }

    public function close(array $properties): bool
    {
        $this->renderers->getForm()->stopForm();
        $this->closeStyle();

        return true;
    }
}

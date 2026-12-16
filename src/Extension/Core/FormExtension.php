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

namespace Spipu\Html2Pdf\Extension\Core;

use Spipu\Html2Pdf\Extension\AbstractExtension;
use Spipu\Html2Pdf\Tag\Form;

class FormExtension extends AbstractExtension
{
    public function getName(): string
    {
        return 'core_form';
    }

    protected function initTags(): array
    {
        return [
            new Form\Form(),
            new Form\Input(),
            new Form\Option(),
            new Form\Select(),
            new Form\Textarea(),
        ];
    }
}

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

namespace Spipu\Html2Pdf\Tag\Table;

use Spipu\Html2Pdf\Tag\AbstractRendererTag;

class Tr extends AbstractRendererTag
{
    public function getName(): string
    {
        return 'tr';
    }

    public function open(array $properties): bool
    {
        return $this->renderers->getTable()->openRow($properties);
    }

    public function close(array $properties): bool
    {
        return $this->renderers->getTable()->closeRow($properties);
    }
}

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

namespace Spipu\Html2Pdf\Tag\Page;

use Spipu\Html2Pdf\Tag\AbstractRendererTag;

class NoBreak extends AbstractRendererTag
{
    public function getName(): string
    {
        return 'nobreak';
    }

    public function open(array $properties): bool
    {
        $this->renderers->getPage()->openNoBreak();

        return true;
    }

    public function close(array $properties): bool
    {
        $this->renderers->getPage()->closeNoBreak();

        return true;
    }
}

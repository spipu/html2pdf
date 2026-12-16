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

namespace Spipu\Html2Pdf\Tag\Html;

use Spipu\Html2Pdf\Tag\AbstractHtmlTag;

class Strike extends AbstractHtmlTag
{
    public function getName(): string
    {
        return 'strike';
    }

    protected function overrideStyles(): self
    {
        $this->parsingCss->value['font-linethrough'] = true;

        return $this;
    }
}

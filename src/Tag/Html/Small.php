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

class Small extends AbstractHtmlTag
{
    public function getName(): string
    {
        return 'small';
    }

    protected function overrideStyles(): self
    {
        $this->parsingCss->style['mini-decal']+= $this->parsingCss->style['mini-size']*0.05;
        $this->parsingCss->style['mini-size'] *= 0.82;

        return $this;
    }
}

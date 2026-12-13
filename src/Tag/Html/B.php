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
namespace Spipu\Html2Pdf\Tag\Html;

use Spipu\Html2Pdf\Tag\AbstractHtmlTag;

/**
 * Tag B
 */
class B extends AbstractHtmlTag
{
    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return 'b';
    }

    /**
     * @inheritdoc
     */
    protected function overrideStyles(): self
    {
        $this->parsingCss->value['font-bold'] = true;

        return $this;
    }
}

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
 * Tag S
 */
class S extends AbstractHtmlTag
{
    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return 's';
    }

    /**
     * @inheritdoc
     */
    protected function overrideStyles(): self
    {
        $this->parsingCss->value['font-linethrough'] = true;

        return $this;
    }
}

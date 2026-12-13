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
namespace Spipu\Html2Pdf\Tag;

/**
 * Abstract Default Tag
 * used by all the simple tags like b, u, i, ...
 */
abstract class AbstractHtmlTag extends AbstractTag
{
    /**
     * Open the HTML tag
     */
    public function open(array $properties): bool
    {
        $this->parsingCss->save();
        $this->overrideStyles();
        $this->parsingCss->analyse($this->getName(), $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();

        return true;
    }

    /**
     * override some styles
     */
    protected function overrideStyles(): self
    {
        return $this;
    }

    /**
     * Close the HTML tag
     */
    public function close(array $properties): bool
    {
        $this->parsingCss->load();
        $this->parsingCss->fontSet();

        return true;
    }
}

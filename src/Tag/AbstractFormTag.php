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

namespace Spipu\Html2Pdf\Tag;

/**
 * used by all the form tags
 */
abstract class AbstractFormTag extends AbstractRendererTag
{
    public function close(array $properties): bool
    {
        return true;
    }

    protected function openStyle(array $properties): void
    {
        $this->parsingCss->save();
        $this->parsingCss->analyse($this->getName(), $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();
    }

    protected function closeStyle(): void
    {
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
    }

    /**
     * A boolean attribute (checked, readonly, selected...) is true with any value, like in HTML, except "false" and "0"
     */
    protected function isEnabled(array $properties, string $attribute): bool
    {
        if (!isset($properties[$attribute])) {
            return false;
        }

        return !in_array(strtolower((string) $properties[$attribute]), ['false', '0'], true);
    }
}

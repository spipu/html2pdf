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
     * Height of the field above the baseline of the text, depending on its vertical-align, like in HTML:
     * a field on one line has its text on the baseline, a list or a textarea has its bottom on it.
     * The text is written 80% above the baseline, and its middle is 30% of the line height above it
     */
    protected function getAscent(float $height, bool $isMultiline): float
    {
        $lineHeight = $this->parsingCss->getLineHeight();

        switch ($this->parsingCss->value['vertical-align']) {
            case 'top':
            case 'text-top':
                return 0.8 * $lineHeight;

            case 'bottom':
            case 'text-bottom':
                return $height - 0.2 * $lineHeight;

            case 'middle':
                return $height / 2. + 0.3 * $lineHeight;
        }

        return ($isMultiline ? $height : $height / 2. + 0.3 * $lineHeight);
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

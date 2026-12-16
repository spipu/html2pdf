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

class Span extends AbstractHtmlTag
{
    public function getName(): string
    {
        return 'span';
    }

    public function close(array $properties): bool
    {
        $this->parsingCss->restorePosition();

        return parent::close($properties);
    }
}

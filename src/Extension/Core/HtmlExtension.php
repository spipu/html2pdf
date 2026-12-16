<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Extension\Core;

use Spipu\Html2Pdf\Extension\AbstractExtension;
use Spipu\Html2Pdf\Tag\Html;

class HtmlExtension extends AbstractExtension
{
    public function getName(): string
    {
        return 'core_html';
    }

    protected function initTags(): array
    {
        return array(
            new Html\A(),
            new Html\Address(),
            new Html\B(),
            new Html\Big(),
            new Html\Bookmark(),
            new Html\Cite(),
            new Html\Code(),
            new Html\Del(),
            new Html\Em(),
            new Html\Figure(),
            new Html\Font(),
            new Html\I(),
            new Html\Ins(),
            new Html\Label(),
            new Html\S(),
            new Html\Samp(),
            new Html\Small(),
            new Html\Span(),
            new Html\Strong(),
            new Html\Sub(),
            new Html\Sup(),
            new Html\U(),
            new Html\Strike(),
        );
    }
}

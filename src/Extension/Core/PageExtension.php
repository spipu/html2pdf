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
use Spipu\Html2Pdf\Tag\Page;

class PageExtension extends AbstractExtension
{
    public function getName(): string
    {
        return 'core_page';
    }

    protected function initTags(): array
    {
        return [
            new Page\EndLastPage(),
            new Page\NoBreak(),
            new Page\Page(),
            new Page\PageFooter(),
            new Page\PageFooterSub(),
            new Page\PageHeader(),
            new Page\PageHeaderSub(),
            new Page\PageWatermark(),
        ];
    }
}

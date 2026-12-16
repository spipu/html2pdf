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
use Spipu\Html2Pdf\Tag\Paragraph;

class ParagraphExtension extends AbstractExtension
{
    public function getName(): string
    {
        return 'core_paragraph';
    }

    protected function initTags(): array
    {
        return [
            new Paragraph\Br(),
            new Paragraph\H1(),
            new Paragraph\H2(),
            new Paragraph\H3(),
            new Paragraph\H4(),
            new Paragraph\H5(),
            new Paragraph\H6(),
            new Paragraph\Hr(),
            new Paragraph\P(),
        ];
    }
}

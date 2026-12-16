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
use Spipu\Html2Pdf\Tag\Block;

class BlockExtension extends AbstractExtension
{
    public function getName(): string
    {
        return 'core_block';
    }

    protected function initTags(): array
    {
        return [
            new Block\Blockquote(),
            new Block\Div(),
            new Block\Fieldset(),
            new Block\Legend(),
            new Block\Pre(),
        ];
    }
}

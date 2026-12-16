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
namespace Spipu\Html2Pdf\Tag\Block;

use Spipu\Html2Pdf\Tag\AbstractBlockTag;

class Blockquote extends AbstractBlockTag
{
    public function getName(): string
    {
        return 'blockquote';
    }
}

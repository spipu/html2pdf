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

use Spipu\Html2Pdf\Tag\AbstractTag;

class Bookmark extends AbstractTag
{
    public function getName(): string
    {
        return 'bookmark';
    }

    public function open(array $properties): bool
    {
        $title = trim($properties['title'] ?? '');
        $level = max(0, (int) ($properties['level'] ?? 0));

        if ($title !== '') {
            $this->pdf->Bookmark($title, $level, -1);
        }

        return true;
    }

    public function close(array $properties): bool
    {
        return true;
    }
}

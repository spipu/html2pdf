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
use Spipu\Html2Pdf\Tag\Table;

class TableExtension extends AbstractExtension
{
    public function getName(): string
    {
        return 'core_table';
    }

    protected function initTags(): array
    {
        return [
            new Table\Col(),
            new Table\Colgroup(),
            new Table\Table(),
            new Table\Tbody(),
            new Table\Td(),
            new Table\Tfoot(),
            new Table\TfootSub(),
            new Table\Th(),
            new Table\Thead(),
            new Table\TheadSub(),
            new Table\Tr(),
        ];
    }
}

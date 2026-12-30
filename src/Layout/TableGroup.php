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

namespace Spipu\Html2Pdf\Layout;

use Spipu\Html2Pdf\Parsing\Node;

/**
 * The thead or the tfoot of a table: it is drawn on each page
 */
class TableGroup
{
    /**
     * Content to draw, empty if the table does not have this group
     *
     * @var Node[]
     */
    public array $nodes = [];

    /**
     * Rows of the table that are in this group
     *
     * @var int[]
     */
    public array $rows = [];

    public float $height = 0.;
}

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

/**
 * Cell of a table: its place in the grid of the table, and its sizes in mm
 */
class TableCell
{
    public readonly int $row;
    public readonly int $column; // the first one, if the cell uses several columns
    public readonly int $rowspan;
    public int $colspan;

    // sizes with the padding and the borders
    public float $width = 0.;
    public float $height = 0.;
    public float $contentWidth = 0.;
    public float $contentHeight = 0.;

    public float $offset = 0.; // width of the cells of the previous rows that are just before this one, because of their rowspan

    public function __construct(int $row, int $column, int $rowspan, int $colspan)
    {
        $this->row = $row;
        $this->column = $column;
        $this->rowspan = $rowspan;
        $this->colspan = $colspan;
    }
}

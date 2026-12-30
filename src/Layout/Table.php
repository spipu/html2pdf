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
 * State of a table, while it is measured then drawn. The distances are in mm
 */
class Table
{
    public readonly string $align;
    public readonly ?array $border; // border given to the cells by the border attribute
    public readonly float $cellPadding;
    public readonly float $cellSpacing;
    public readonly TableGrid $grid;

    /**
     * Distances between the sides of the table and its cells
     *
     * @var array{t: float, r: float, b: float, l: float}
     */
    public readonly array $margins;

    public readonly TableGroup $thead;
    public readonly TableGroup $tfoot;

    public array $columns = []; // properties of the col tags

    // place in the grid of the current row and of the current cell, -1 before the first one
    public int $currentRow = -1;
    public int $currentCellIndex = -1;

    // position of the table on the current page, and of its current cell
    public float $posX;
    public float $posY;
    public float $cellX = 0.;
    public float $cellY = 0.;

    public float $width = 0.;

    /**
     * Height of the table on each page, null if there is no row on the page
     *
     * @var array<int, float|null>
     */
    public array $pageHeights = [];

    public int $currentPage = 0;
    public bool $isPageStart = true; // no row is drawn yet on the current page

    public array $style = [];    // CSS style of the table
    public int $styleLevel = 0; // number of its parents, in the history of the styles

    public function __construct(
        string $align,
        ?array $border,
        float $cellPadding,
        float $cellSpacing,
        array $margins,
        float $posX,
        float $posY
    ) {
        $this->align = $align;
        $this->border = $border;
        $this->cellPadding = $cellPadding;
        $this->cellSpacing = $cellSpacing;
        $this->margins = $margins;
        $this->posX = $posX;
        $this->posY = $posY;

        $this->grid = new TableGrid();
        $this->thead = new TableGroup();
        $this->tfoot = new TableGroup();
    }

    /**
     * @param string $name thead or tfoot
     */
    public function getGroup(string $name): TableGroup
    {
        if ($name === 'thead') {
            return $this->thead;
        }

        return $this->tfoot;
    }

    /**
     * Null during the measure, when the cell is opened but not yet in the grid
     */
    public function getCurrentCell(): ?TableCell
    {
        return $this->grid->getCell($this->currentRow, $this->currentCellIndex);
    }

    /**
     * Rows outside the thead and the tfoot
     *
     * @return int[]
     */
    public function getBodyRows(): array
    {
        return array_diff(array_keys($this->grid->getRows()), $this->thead->rows, $this->tfoot->rows);
    }
}

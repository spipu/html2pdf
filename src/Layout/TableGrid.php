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
 * Rows and columns of a table. A cell uses several slots of the grid if it has a colspan or a rowspan
 */
class TableGrid
{
    /**
     * Cells of each row, in the order of the HTML
     *
     * @var array<int, TableCell[]>
     */
    private array $rows = [];

    /**
     * Cell that uses each slot, by row and by column
     *
     * @var array<int, array<int, TableCell>>
     */
    private array $slots = [];

    /**
     * @var array<int, float>
     */
    private array $rowHeights = [];

    private int $nextColumn = 0;

    public function addRow(): void
    {
        $this->rows[] = [];
        $this->slots[count($this->rows) - 1] ??= [];

        $this->nextColumn = 0;
        $this->skipUsedSlots();
    }

    /**
     * Add a cell to the last row, in its first free slots
     */
    public function addCell(int $rowspan, int $colspan): TableCell
    {
        $row = count($this->rows) - 1;
        $cell = new TableCell($row, $this->nextColumn, $rowspan, $colspan);

        $this->rows[$row][] = $cell;
        for ($rowIndex = 0; $rowIndex < $rowspan; $rowIndex++) {
            for ($columnIndex = 0; $columnIndex < $colspan; $columnIndex++) {
                $this->slots[$row + $rowIndex][$cell->column + $columnIndex] = $cell;
            }
        }

        $this->nextColumn += $colspan;
        $this->skipUsedSlots();

        return $cell;
    }

    /**
     * Column of the next cell added to the last row
     */
    public function getNextColumn(): int
    {
        return $this->nextColumn;
    }

    /**
     * @return array<int, TableCell[]>
     */
    public function getRows(): array
    {
        return $this->rows;
    }

    /**
     * @param array<int, float> $rowHeights height of each row, in mm
     */
    public function setRowHeights(array $rowHeights): void
    {
        $this->rowHeights = $rowHeights;
    }

    /**
     * Height of a row, calculated by TableCellSizeCalculator
     */
    public function getRowHeight(int $row): float
    {
        return $this->rowHeights[$row];
    }

    /**
     * Height of the highest cell of a row, that can continue on the next rows
     */
    public function getHighestCellHeight(int $row): float
    {
        $height = 0.;
        foreach ($this->rows[$row] as $cell) {
            $height = max($height, $cell->height);
        }

        return $height;
    }

    /**
     * @param int $row number of the row
     * @param int $index number of the cell in its row, in the HTML
     */
    public function getCell(int $row, int $index): ?TableCell
    {
        return $this->rows[$row][$index] ?? null;
    }

    /**
     * First cell of a row that starts from a column
     */
    public function findCell(int $row, int $column): ?TableCell
    {
        foreach ($this->rows[$row] ?? [] as $cell) {
            if ($cell->column >= $column) {
                return $cell;
            }
        }

        return null;
    }

    /**
     * Like in HTML, a colspan does not create a column: the last column is the last one in which a cell starts
     */
    public function countColumns(): int
    {
        $nbColumns = 0;
        foreach ($this->rows as $cells) {
            if ($cells !== []) {
                $nbColumns = max($nbColumns, end($cells)->column + 1);
            }
        }

        return $nbColumns;
    }

    private function skipUsedSlots(): void
    {
        while (isset($this->slots[count($this->rows) - 1][$this->nextColumn])) {
            $this->nextColumn++;
        }
    }
}

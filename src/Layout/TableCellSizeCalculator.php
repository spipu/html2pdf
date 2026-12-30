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

use Spipu\Html2Pdf\Model\TableCell;
use Spipu\Html2Pdf\Model\TableGrid;

/**
 * Calculate the size of each cell of a table, from the size of their content
 */
class TableCellSizeCalculator
{
    /**
     * @return float width of all the columns
     */
    public function calculate(TableGrid $grid): float
    {
        $this->limitSpans($grid);

        $columnWidths = $this->getColumnWidths($grid);
        foreach ($grid->getRows() as $cells) {
            foreach ($cells as $cell) {
                $cell->width = $this->sum($columnWidths, $cell->column, $cell->colspan);
            }
        }

        $rowHeights = $this->getRowHeights($grid);
        $grid->setRowHeights($rowHeights);
        foreach ($grid->getRows() as $cells) {
            foreach ($cells as $cell) {
                $cell->height = $this->sum($rowHeights, $cell->row, $cell->rowspan);
                $this->moveNextCells($grid, $cell);
            }
        }

        return array_sum($columnWidths);
    }

    /**
     * A cell ends at the last column and at the last row
     */
    private function limitSpans(TableGrid $grid): void
    {
        $nbColumns = $grid->countColumns();
        $nbRows = count($grid->getRows());
        foreach ($grid->getRows() as $cells) {
            foreach ($cells as $cell) {
                $cell->colspan = min($cell->colspan, $nbColumns - $cell->column);
                $cell->rowspan = min($cell->rowspan, $nbRows - $cell->row);
            }
        }
    }

    /**
     * Each column takes its largest cell. The columns under a larger colspan are enlarged, in proportion
     *
     * @return array<int, float>
     */
    private function getColumnWidths(TableGrid $grid): array
    {
        $simpleWidths = [];
        $sharedWidths = [];
        $spannedCells = [];
        foreach ($grid->getRows() as $cells) {
            foreach ($cells as $cell) {
                if ($cell->colspan === 1) {
                    $simpleWidths[$cell->column] = max($simpleWidths[$cell->column] ?? 0., $cell->width);
                    continue;
                }

                $spannedCells[$cell->column][] = $cell;
                for ($column = $cell->column; $column < $cell->column + $cell->colspan; $column++) {
                    $sharedWidths[$column] = max($sharedWidths[$column] ?? 0., $cell->width / $cell->colspan);
                }
            }
        }

        // the width of a colspan is shared only for the columns without any other cell
        $widths = [];
        $nbColumns = $grid->countColumns();
        for ($column = 0; $column < $nbColumns; $column++) {
            $widths[$column] = $simpleWidths[$column] ?? $sharedWidths[$column] ?? 0.;
        }

        ksort($spannedCells);
        foreach ($spannedCells as $cells) {
            foreach ($cells as $cell) {
                $widths = $this->enlarge($widths, $cell->column, $cell->colspan, $cell->width);
            }
        }

        return $widths;
    }

    /**
     * Each row takes its highest cell. The rows next to a higher rowspan are enlarged, in proportion
     *
     * @return array<int, float>
     */
    private function getRowHeights(TableGrid $grid): array
    {
        $heights = array_fill(0, count($grid->getRows()), 0.);
        $spannedCells = [];
        foreach ($grid->getRows() as $row => $cells) {
            foreach ($cells as $cell) {
                if ($cell->rowspan === 1) {
                    $heights[$row] = max($heights[$row], $cell->height);
                    continue;
                }
                $spannedCells[] = $cell;
            }
        }

        foreach ($spannedCells as $cell) {
            $heights = $this->enlarge($heights, $cell->row, $cell->rowspan, $cell->height);
        }

        return $heights;
    }

    /**
     * Enlarge some following columns or rows, if a cell needs more place
     *
     * @param array<int, float> $sizes sizes of all the columns or of all the rows, in mm
     * @param int $first first column or row of the cell
     * @param int $number number of columns or rows of the cell
     * @param float $needed size needed by the cell, in mm
     *
     * @return array<int, float>
     */
    private function enlarge(array $sizes, int $first, int $number, float $needed): array
    {
        $sum = $this->sum($sizes, $first, $number);
        if ($sum >= $needed) {
            return $sizes;
        }

        for ($index = $first; $index < $first + $number; $index++) {
            // without any size, there is no proportion to keep
            $sizes[$index] = (($sum > 0.) ? $sizes[$index] / $sum * $needed : $needed / $number);
        }

        return $sizes;
    }

    /**
     * @param array<int, float> $sizes sizes of all the columns or of all the rows, in mm
     * @param int $first first column or row to add
     * @param int $number number of columns or rows to add
     */
    private function sum(array $sizes, int $first, int $number): float
    {
        return array_sum(array_slice($sizes, $first, $number));
    }

    /**
     * A cell on several rows moves the cell that is after it on each of its next rows
     */
    private function moveNextCells(TableGrid $grid, TableCell $cell): void
    {
        for ($row = $cell->row + 1; $row < $cell->row + $cell->rowspan; $row++) {
            $nextCell = $grid->findCell($row, $cell->column + 1);
            if ($nextCell !== null) {
                $nextCell->offset += $cell->width;
            }
        }
    }
}

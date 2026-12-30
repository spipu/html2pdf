<?php
/**
 * Html2Pdf Library - Tests
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\Layout;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Layout\TableCell;
use Spipu\Html2Pdf\Layout\TableCellSizeCalculator;
use Spipu\Html2Pdf\Layout\TableGrid;

class TableCellSizeCalculatorTest extends TestCase
{
    public function testEmptyTable(): void
    {
        $this->assertSame(0., (new TableCellSizeCalculator())->calculate(new TableGrid()));
    }

    /**
     * Each column takes its largest cell, and each row its highest cell
     */
    public function testSimpleTable(): void
    {
        $grid = $this->getGrid([
            [['width' => 10., 'height' => 5.], ['width' => 20., 'height' => 8.]],
            [['width' => 15., 'height' => 6.], ['width' => 12., 'height' => 4.]],
        ]);

        $this->assertSizes([[15., 20.], [15., 20.]], [[8., 8.], [6., 6.]], $grid);
    }

    /**
     * The columns are enlarged, in proportion, for a colspan that is larger than them
     */
    public function testColspan(): void
    {
        $grid = $this->getGrid([
            [['width' => 60., 'colspan' => 2]],
            [['width' => 10.], ['width' => 20.]],
        ]);

        $this->assertSizes([[60.], [20., 40.]], [[5.], [5., 5.]], $grid);
    }

    /**
     * A column without its own cell shares the width of the colspan
     */
    public function testOnlyColspans(): void
    {
        $grid = $this->getGrid([
            [['width' => 30., 'colspan' => 2], ['width' => 10.]],
            [['width' => 20.], ['width' => 30., 'colspan' => 2]],
        ]);

        // the columns are 20, 15 (shared) and 10, then the last two ones are enlarged to 30: 18 and 12
        $this->assertSizes([[38., 12.], [20., 30.]], [[5., 5.], [5., 5.]], $grid);
    }

    /**
     * The columns are the ones of the longest row
     */
    public function testShortFirstRow(): void
    {
        $grid = $this->getGrid([
            [['width' => 10.]],
            [['width' => 15.], ['width' => 20.], ['width' => 30.]],
        ]);

        $this->assertSizes([[15.], [15., 20., 30.]], [[5.], [5., 5., 5.]], $grid);
    }

    /**
     * A colspan ends at the last column in which a cell starts, whatever the order of the rows
     */
    public function testTooLargeColspan(): void
    {
        $spanned = [['width' => 12., 'colspan' => 5]];
        $row = [['width' => 10.], ['width' => 20.]];

        $this->assertSizes([[30.], [10., 20.]], [[5.], [5., 5.]], $this->getGrid([$spanned, $row]));
        $this->assertSizes([[10., 20.], [30.]], [[5., 5.], [5.]], $this->getGrid([$row, $spanned]));
    }

    /**
     * The rows are enlarged, in proportion, and the cell next to a rowspan is moved to the right
     */
    public function testRowspan(): void
    {
        $grid = $this->getGrid([
            [['width' => 10., 'height' => 20., 'rowspan' => 2], ['width' => 30.]],
            [['width' => 30.]],
        ]);

        $this->assertSizes([[10., 30.], [30.]], [[20., 10.], [10.]], $grid);
        $this->assertEqualsWithDelta(10., $grid->getCell(1, 0)->offset, 0.00001);
    }

    /**
     * Rows without any cell on only one row: they share the height of the rowspan
     */
    public function testOnlyRowspans(): void
    {
        $grid = $this->getGrid([
            [['width' => 10., 'height' => 20., 'rowspan' => 2]],
            [['width' => 30., 'height' => 30., 'rowspan' => 2]],
            [['width' => 10., 'height' => 5.]],
        ]);
        (new TableCellSizeCalculator())->calculate($grid);

        // the first two rows share 20, then the last two ones are enlarged from 10 and 5 to 30
        $this->assertEqualsWithDelta([10., 20., 10.], array_map($grid->getRowHeight(...), [0, 1, 2]), 0.00001);
        $this->assertEqualsWithDelta(30., $grid->getCell(0, 0)->height, 0.00001);
        $this->assertEqualsWithDelta(30., $grid->getCell(1, 0)->height, 0.00001);
    }

    public function testTooLargeRowspan(): void
    {
        $grid = $this->getGrid([
            [['width' => 10., 'height' => 20., 'rowspan' => 5], ['width' => 30.]],
        ]);

        $this->assertSizes([[10., 30.]], [[20., 20.]], $grid);
    }

    /**
     * @param array<int, array<int, array<string, float|int>>> $rows sizes of the cells before the calculation
     */
    private function getGrid(array $rows): TableGrid
    {
        $grid = new TableGrid();
        foreach ($rows as $cells) {
            $grid->addRow();
            foreach ($cells as $values) {
                $cell = $grid->addCell($values['rowspan'] ?? 1, $values['colspan'] ?? 1);
                $cell->width = $values['width'];
                $cell->height = $values['height'] ?? 5.;
            }
        }

        return $grid;
    }

    /**
     * @param array<int, float[]> $widths
     * @param array<int, float[]> $heights
     * @param TableGrid $grid
     */
    private function assertSizes(array $widths, array $heights, TableGrid $grid): void
    {
        $tableWidth = (new TableCellSizeCalculator())->calculate($grid);

        $getSizes = static fn (string $name): array => array_map(
            static fn (array $cells): array => array_map(static fn (TableCell $cell): float => $cell->$name, $cells),
            $grid->getRows()
        );
        $this->assertEqualsWithDelta($widths, $getSizes('width'), 0.00001);
        $this->assertEqualsWithDelta($heights, $getSizes('height'), 0.00001);
        $this->assertEqualsWithDelta(max(array_map('array_sum', $widths)), $tableWidth, 0.00001);
    }
}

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
use Spipu\Html2Pdf\Layout\TableGrid;

class TableGridTest extends TestCase
{
    /**
     * A | A | B
     * A | A | C
     * D | E | C
     */
    public function testPlaceOfTheCells(): void
    {
        $grid = new TableGrid();
        $grid->addRow();
        $grid->addCell(2, 2);
        $this->assertSame(2, $grid->getNextColumn());
        $grid->addCell(1, 1);
        $grid->addRow();
        $this->assertSame(2, $grid->getNextColumn());
        $grid->addCell(2, 1);
        $grid->addRow();
        $grid->addCell(1, 1);
        $grid->addCell(1, 1);

        $places = array_map(
            static fn (array $cells): array => array_map(static fn (TableCell $cell): array => [$cell->row, $cell->column], $cells),
            $grid->getRows()
        );
        $this->assertSame([[[0, 0], [0, 2]], [[1, 2]], [[2, 0], [2, 1]]], $places);
        $this->assertSame(3, $grid->countColumns());
    }

    public function testFindCell(): void
    {
        $grid = new TableGrid();
        $grid->addRow();
        $grid->addCell(1, 2);
        $last = $grid->addCell(1, 1);

        $this->assertSame($last, $grid->findCell(0, 1));
        $this->assertNull($grid->findCell(0, 3));
        $this->assertNull($grid->findCell(1, 0));
        $this->assertSame($last, $grid->getCell(0, 1));
        $this->assertNull($grid->getCell(0, 2));
    }

    /**
     * The height of a row is calculated from its cells. The highest one can continue on the next rows
     */
    public function testHeights(): void
    {
        $grid = new TableGrid();
        $grid->addRow();
        $grid->addCell(2, 1)->height = 20.;
        $grid->addCell(1, 1)->height = 8.;
        $grid->addCell(1, 1)->height = 5.;

        $grid->setRowHeights([8., 12.]);

        $this->assertSame(8., $grid->getRowHeight(0));
        $this->assertSame(20., $grid->getHighestCellHeight(0));
    }

    /**
     * A colspan does not create a column, and a rowspan does not create a row
     */
    public function testTooLargeCell(): void
    {
        $grid = new TableGrid();
        $grid->addRow();
        $grid->addCell(1, 1);
        $grid->addCell(4, 5);

        $this->assertSame(2, $grid->countColumns());
        $this->assertCount(1, $grid->getRows());
    }
}

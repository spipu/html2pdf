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
use Spipu\Html2Pdf\Layout\Table;

class TableTest extends TestCase
{
    public function testCurrentCell(): void
    {
        $table = $this->getTable();
        $this->assertNull($table->getCurrentCell());

        $table->grid->addRow();
        $table->currentRow++;
        $table->currentCellIndex++;
        $this->assertNull($table->getCurrentCell());

        $cell = $table->grid->addCell(1, 1);
        $this->assertSame($cell, $table->getCurrentCell());
    }

    public function testGroups(): void
    {
        $table = $this->getTable();
        for ($row = 0; $row < 5; $row++) {
            $table->grid->addRow();
        }
        $table->getGroup('thead')->rows = [0, 1];
        $table->getGroup('tfoot')->rows = [4];

        $this->assertSame([0, 1], $table->thead->rows);
        $this->assertSame([4], $table->tfoot->rows);
        $this->assertSame([2, 3], array_values($table->getBodyRows()));
    }

    private function getTable(): Table
    {
        return new Table('left', null, 1., 0.5, ['t' => 0., 'r' => 0., 'b' => 0., 'l' => 0.], 5., 5.);
    }
}

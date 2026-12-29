<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\Layout;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Layout\TableCellSizeCalculator;

class TableCellSizeCalculatorTest extends TestCase
{
    public function testEmptyTable(): void
    {
        $cases = [];
        $corr = [];
        (new TableCellSizeCalculator())->calculate($cases, $corr);

        $this->assertSame([], $cases);
    }

    /**
     * Each column takes its largest cell, and each row its highest cell
     */
    public function testSimpleTable(): void
    {
        $cases = [
            [$this->getCell(10., 5.), $this->getCell(20., 8.)],
            [$this->getCell(15., 6.), $this->getCell(12., 4.)],
        ];
        $corr = [
            [[0, 0, 1, 1], [1, 0, 1, 1]],
            [[0, 1, 1, 1], [1, 1, 1, 1]],
        ];
        (new TableCellSizeCalculator())->calculate($cases, $corr);

        $this->assertSame([[15., 20.], [15., 20.]], [array_column($cases[0], 'w'), array_column($cases[1], 'w')]);
        $this->assertSame([[8., 8.], [6., 6.]], [array_column($cases[0], 'h'), array_column($cases[1], 'h')]);
    }

    /**
     * The columns are enlarged, in proportion, for a colspan that is larger than them
     */
    public function testColspan(): void
    {
        $cases = [
            [$this->getCell(60., 5.)],
            [$this->getCell(10., 5.), $this->getCell(20., 5.)],
        ];
        $corr = [
            [[0, 0, 2, 1], ''],
            [[0, 1, 1, 1], [1, 1, 1, 1]],
        ];
        (new TableCellSizeCalculator())->calculate($cases, $corr);

        $this->assertEqualsWithDelta([60.], array_column($cases[0], 'w'), 0.00001);
        $this->assertEqualsWithDelta([20., 40.], array_column($cases[1], 'w'), 0.00001);
    }

    /**
     * The columns are the ones of the longest row
     */
    public function testShortFirstRow(): void
    {
        $cases = [
            [$this->getCell(10., 5.)],
            [$this->getCell(15., 5.), $this->getCell(20., 5.), $this->getCell(30., 5.)],
        ];
        $corr = [
            [[0, 0, 1, 1]],
            [[0, 1, 1, 1], [1, 1, 1, 1], [2, 1, 1, 1]],
        ];

        $this->assertEqualsWithDelta(65., (new TableCellSizeCalculator())->calculate($cases, $corr), 0.00001);
        $this->assertEqualsWithDelta([15.], array_column($cases[0], 'w'), 0.00001);
        $this->assertEqualsWithDelta([15., 20., 30.], array_column($cases[1], 'w'), 0.00001);
    }

    /**
     * A colspan ends at the last column in which a cell starts, whatever the order of the rows
     */
    public function testTooLargeColspan(): void
    {
        $spanned = [$this->getCell(12., 5.)];
        $row = [$this->getCell(10., 5.), $this->getCell(20., 5.)];

        $cases = [$spanned, $row];
        $corr = [
            [[0, 0, 5, 1], '', '', '', ''],
            [[0, 1, 1, 1], [1, 1, 1, 1]],
        ];
        $this->assertEqualsWithDelta(30., (new TableCellSizeCalculator())->calculate($cases, $corr), 0.00001);
        $this->assertEqualsWithDelta([30.], array_column($cases[0], 'w'), 0.00001);

        $cases = [$row, $spanned];
        $corr = [
            [[0, 0, 1, 1], [1, 0, 1, 1]],
            [[0, 1, 5, 1], '', '', '', ''],
        ];
        $this->assertEqualsWithDelta(30., (new TableCellSizeCalculator())->calculate($cases, $corr), 0.00001);
        $this->assertEqualsWithDelta([30.], array_column($cases[1], 'w'), 0.00001);
    }

    /**
     * The cell next to a rowspan is moved to the right
     */
    public function testRowspan(): void
    {
        $cases = [
            [$this->getCell(10., 20.), $this->getCell(30., 5.)],
            [$this->getCell(30., 5.)],
        ];
        $corr = [
            [[0, 0, 1, 2], [1, 0, 1, 1]],
            ['', [0, 1, 1, 1]],
        ];
        (new TableCellSizeCalculator())->calculate($cases, $corr);

        $this->assertEqualsWithDelta([20., 10.], array_column($cases[0], 'h'), 0.00001);
        $this->assertEqualsWithDelta(10., $cases[1][0]['h'], 0.00001);
        $this->assertEqualsWithDelta(10., $cases[1][0]['dw'], 0.00001);
    }

    private function getCell(float $width, float $height): array
    {
        return ['w' => $width, 'h' => $height, 'dw' => 0];
    }
}

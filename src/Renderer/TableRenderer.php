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

namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Exception\TableException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Layout\TableCellSizeCalculator;
use Spipu\Html2Pdf\Model\ContentSize;
use Spipu\Html2Pdf\Model\HtmlContent;
use Spipu\Html2Pdf\Model\Node;
use Spipu\Html2Pdf\Model\Table;
use Spipu\Html2Pdf\Model\TableCell;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Draw the tables, and the lists that are displayed like a table.
 * The tags of a table are executed twice: to measure its cells (Layout::$isTableMeasure), then to draw them.
 */
class TableRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private HtmlContent $htmlContent;
    private CssConverter $cssConverter;
    private Layout $layout;
    private RectangleRenderer $rectangleRenderer;
    private TableCellSizeCalculator $cellSizeCalculator;
    private ?DebugInterface $debug = null;

    /**
     * Tables of the document, by number
     *
     * @var array<int, Table>
     */
    private array $tables = [];

    private ?ContentSize $cellContentSize = null;
    private ?string $drawnGroup = null;
    private bool $testTdInOnePage = true;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        HtmlContent $htmlContent,
        CssConverter $cssConverter,
        Layout $layout,
        RectangleRenderer $rectangleRenderer,
        TableCellSizeCalculator $cellSizeCalculator
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->htmlContent = $htmlContent;
        $this->cssConverter = $cssConverter;
        $this->layout = $layout;
        $this->rectangleRenderer = $rectangleRenderer;
        $this->cellSizeCalculator = $cellSizeCalculator;
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->debug = $debug;
    }

    /**
     * Test that the content of each TD fits on one page
     */
    public function setTestTdInOnePage(bool $mode): void
    {
        $this->testTdInOnePage = $mode;
    }

    public function isTestTdInOnePage(): bool
    {
        return $this->testTdInOnePage;
    }

    public function clean(): void
    {
        $this->tables = [];
    }

    /**
     * @param array $properties attributes of the tag
     * @param string $tagName name of the tag displayed as a table
     */
    public function openTable(array $properties, string $tagName = 'table'): bool
    {
        if ($this->layout->maxH && !$this->layout->finishLine()) {
            return false;
        }

        if ($this->layout->isForOneLine) {
            $this->layout->maxX = $this->layout->getAvailableWidth();
            return false;
        }

        $this->layout->maxH = 0.;

        $align = strtolower($properties['align'] ?? 'left');
        unset($properties['align']);
        if (!in_array($align, ['left', 'center', 'right'], true)) {
            $align = 'left';
        }

        $this->openStyle($tagName, $properties);

        if ($this->parsingCss->style['margin-auto']) {
            $align = 'center';
        }

        // with collapse, only the cells have borders
        if (($tagName === 'table') && ($this->parsingCss->style['border']['collapse'] ?? false)) {
            $properties['cellspacing'] = 0.;
            $none = $this->parsingCss->readBorder('none');
            foreach (['t', 'r', 'b', 'l'] as $side) {
                $this->parsingCss->style['border'][$side] = $none;
            }
        }

        if ($this->layout->isTableMeasure) {
            $this->startTableMeasure($properties, $align);
            return true;
        }

        $this->startTableDrawing($this->tables[$properties['#num']]);

        return true;
    }

    public function closeTable(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $table = $this->tables[$properties['#num']];
        if ($this->layout->isTableMeasure) {
            $this->stopTableMeasure($table);
            $this->closeStyle();
            return true;
        }

        $this->stopTableDrawing($table);
        $this->addDebugStep($properties, false);
        $this->closeStyle();

        // the next line depends on the text-align of the parent: it is already at the left
        if (($this->parsingCss->style['text-align'] !== 'left')) {
            $this->layout->startLine();
        }

        return true;
    }

    /**
     * Open a thead or a tfoot
     */
    public function openGroup(array $properties, string $group): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->openStyle($group, $properties);

        $table = $this->tables[$properties['#num']];
        if ($this->layout->isTableMeasure) {
            $table->getGroup($group)->rows = [$table->currentRow + 1];
            $table->getGroup($group)->nodes = $this->getGroupNodes($group);
            return true;
        }

        // the rows are drawn by drawGroup, on each page
        $this->htmlContent->position += count($this->htmlContent->getLevel($this->htmlContent->position));
        $table->currentRow += count($table->getGroup($group)->rows);

        return true;
    }

    /**
     * Close a thead or a tfoot
     */
    public function closeGroup(array $properties, string $group): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->closeStyle();

        if ($this->layout->isTableMeasure) {
            $table = $this->tables[$properties['#num']];
            $table->getGroup($group)->rows = range($table->getGroup($group)->rows[0], $table->currentRow);
        }

        return true;
    }

    /**
     * Open a tag that only gives its style to the rows
     */
    public function openStyleGroup(array $properties, string $tagName): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->openStyle($tagName, $properties);

        return true;
    }

    public function closeStyleGroup(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->closeStyle();

        return true;
    }

    public function addColumn(array $properties): void
    {
        $span = max(1, (int) ($properties['span'] ?? 1));
        for ($index = 0; $index < $span; $index++) {
            $this->tables[$properties['#num']]->columns[] = $properties;
        }
    }

    /**
     * @param array $properties attributes of the tag
     * @param string $tagName name of the tag displayed as a row
     */
    public function openRow(array $properties, string $tagName = 'tr'): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $this->openStyle($tagName, $properties);

        $table = $this->tables[$properties['#num']];
        $table->currentRow++;
        $table->currentCellIndex = -1;

        if ($this->layout->isTableMeasure) {
            $table->grid->addRow();
            return true;
        }

        // the rows of the thead and of the tfoot are drawn with the other ones: they can not start a new page
        if (($this->drawnGroup === null) && !$this->isRowOnPage($table, $table->grid->getHighestCellHeight($table->currentRow))) {
            $this->addTablePage($table);
        }

        if ($table->isPageStart && ($table->thead->nodes !== [])) {
            $table->isPageStart = false;
            $this->drawGroup($table, 'thead');
            $table->isPageStart = true;
        }

        return true;
    }

    /**
     * The row must fit on the current page with the tfoot, and with the thead if it is the first row of the page
     */
    private function isRowOnPage(Table $table, float $height): bool
    {
        $maxY = $this->pdf->getH() - $this->pdf->getbMargin();
        $height += $table->margins['b'] + $table->tfoot->height;

        // if they do not fit together on an empty page, a new page is useless
        $fullHeight = $height + $table->thead->height;
        if ($table->isPageStart && ($this->layout->marginTop + $table->margins['t'] + $fullHeight <= $maxY)) {
            $height = $fullHeight;
        }

        return ($table->cellY + $height <= $maxY);
    }

    public function closeRow(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $this->closeStyle();

        $table = $this->tables[$properties['#num']];
        if ($this->layout->isTableMeasure) {
            return true;
        }

        $table->cellX = $table->posX + $table->margins['l'];
        $table->cellY += $table->grid->getRowHeight($table->currentRow);
        $table->isPageStart = false;

        return true;
    }

    /**
     * @param array $properties attributes of the tag
     * @param string $tagName name of the tag displayed as a cell
     * @param bool $fillRow true if the cell takes all the width left on its row by the previous cells
     * @param array|null $nodes content of the cell to measure, the content of the current tag by default
     */
    public function openCell(array $properties, string $tagName = 'td', bool $fillRow = false, ?array $nodes = null): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $table = $this->tables[$properties['#num']];
        $table->currentCellIndex++;

        $properties['cellpadding'] = $table->cellPadding.'mm';
        $properties['cellspacing'] = $table->cellSpacing.'mm';

        $isTableCell = in_array($tagName, ['td', 'th'], true);
        $collapse = false;
        $defaultStyle = [];
        if ($isTableCell) {
            $properties = $this->addColumnStyle($table, $properties);
            $collapse = ($this->parsingCss->style['border']['collapse'] ?? false);
        }

        $this->parsingCss->save();

        if ($isTableCell) {
            $defaultStyle = $this->getDefaultCellStyle($table);
        }
        $hasWidth = $this->parsingCss->analyse($tagName, $properties, $defaultStyle);

        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();

        if ($collapse) {
            $this->collapseBorders($table, $hasWidth);
        }

        if ($fillRow) {
            $this->parsingCss->style['width'] = $this->getFreeWidth($table);
        }

        if ($this->layout->isTableMeasure) {
            $this->measureCell($table, $properties, $nodes);
            return true;
        }

        $this->startCellDrawing($table, $table->getCurrentCell());

        return true;
    }

    public function closeCell(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $table = $this->tables[$properties['#num']];
        $cell = $table->getCurrentCell();

        if ($this->layout->isTableMeasure) {
            $this->saveCellSize($table, $cell);
            $this->closeStyle();
            return true;
        }

        $this->layout->loadMargins();
        $table->cellX += $cell->width;
        $this->closeStyle();

        return true;
    }

    public function openHeaderCell(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->parsingCss->save();
        $this->parsingCss->style['font-bold'] = true;

        return $this->openCell($properties, 'th');
    }

    public function closeHeaderCell(array $properties): bool
    {
        if (!$this->closeCell($properties)) {
            return false;
        }

        $this->parsingCss->load();

        return true;
    }

    private function openStyle(string $tagName, array $properties): void
    {
        $this->parsingCss->save();
        $this->parsingCss->analyse($tagName, $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();
    }

    private function closeStyle(): void
    {
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
    }

    private function startTableMeasure(array $properties, string $align): void
    {
        $this->addDebugStep($properties, true);

        $style = $this->parsingCss->style;
        $cellSpacing = $this->cssConverter->convertToMM($properties['cellspacing'] ?? '2px') ?? 0.;

        $margins = [];
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $margins[$side] = $style['padding'][$side] + $style['border'][$side]['width'] + $cellSpacing * 0.5;
        }

        $border = null;
        if (isset($properties['border'])) {
            $border = $this->parsingCss->readBorder($properties['border']);
        }

        $this->tables[$properties['#num']] = new Table(
            $align,
            $border,
            $this->cssConverter->convertToMM($properties['cellpadding'] ?? '1px') ?? 0.,
            $cellSpacing,
            $margins,
            $this->pdf->GetX(),
            $this->pdf->GetY()
        );

        $this->layout->saveMargins($this->pdf->getlMargin(), $this->pdf->gettMargin(), $this->pdf->getrMargin());

        $this->parsingCss->style['width'] -= $margins['l'] + $margins['r'];
    }

    private function stopTableMeasure(Table $table): void
    {
        $width = $this->cellSizeCalculator->calculate($table->grid);

        foreach ([$table->thead, $table->tfoot] as $group) {
            $group->height = 0.;
            foreach ($group->rows as $row) {
                $group->height += $table->grid->getRowHeight($row);
            }
        }

        $table->width = $table->margins['l'] + $table->margins['r'] + $width;

        $freeWidth = ($this->parsingCss->getParentStyle()['width'] ?: $this->layout->getAvailableWidth()) - $table->width;
        if (($freeWidth > 0) && ($table->align === 'center')) {
            $table->posX += $freeWidth * 0.5;
        }
        if (($freeWidth > 0) && ($table->align === 'right')) {
            $table->posX += $freeWidth;
        }

        $table->pageHeights = $this->getPageHeights($table);
    }

    /**
     * Height of the table on each page, null if there is no row on the page
     *
     * @return array<int, float|null>
     */
    private function getPageHeights(Table $table): array
    {
        // the margins, the thead and the tfoot are on each page
        $minHeight = $table->margins['t'] + $table->margins['b'] + ($table->thead->height + $table->tfoot->height);
        $maxY = $this->pdf->getH() - $this->pdf->getbMargin();

        $heights = [];
        $posY = $table->posY;
        $height = $minHeight;
        $bodyRows = $table->getBodyRows();

        foreach ($bodyRows as $row) {
            if ($posY + $table->grid->getHighestCellHeight($row) + $height > $maxY) {
                $heights[] = (($height === $minHeight) ? null : $height);
                $height = $minHeight;
                $posY = $this->layout->marginTop;
            }
            $height += $table->grid->getRowHeight($row);
        }

        // without any row, the thead and the tfoot are displayed
        if (($bodyRows === []) && ($posY + $minHeight > $maxY)) {
            $heights[] = null;
        }
        if (($height !== $minHeight) || ($bodyRows === [])) {
            $heights[] = $height;
        }

        return $heights;
    }

    /**
     * The thead is drawn with the first row of each page: without any row, it must be drawn at the end of the table
     */
    private function drawTableWithoutRow(Table $table): void
    {
        // the first page has no height if the table does not fit on it
        if (count($table->pageHeights) > 1) {
            $this->moveTableToNewPage($table);
        }

        $table->isPageStart = false;
        $this->drawGroup($table, 'thead');
    }

    private function startTableDrawing(Table $table): void
    {
        $table->currentPage = 0;
        $table->currentRow = -1;
        $table->currentCellIndex = -1;
        $table->cellX = $table->margins['l'] + $table->posX;
        $table->cellY = $table->margins['t'] + $table->posY;
        $table->style = $this->parsingCss->style;
        $table->styleLevel = count($this->parsingCss->parentStyles);

        $this->drawTableBackground($table, 0.);
    }

    private function stopTableDrawing(Table $table): void
    {
        if ($table->getBodyRows() === []) {
            $this->drawTableWithoutRow($table);
        }

        $this->drawGroup($table, 'tfoot');

        $posY = $table->posY;
        $nbPages = count($table->pageHeights);
        if ($nbPages > 1) {
            $posY = $this->layout->marginTop;
        }
        if ($nbPages > 0) {
            $posY += $table->pageHeights[$nbPages - 1];
        }
        $posY += $this->parsingCss->style['margin']['b'];

        $this->layout->addArea($table->posX, $posY, $table->width, 0.);
        $this->pdf->SetXY($this->pdf->getlMargin(), $posY);
        $this->layout->loadMargins();
    }

    /**
     * Draw the background and the borders of the table on the current page, if its height is known
     */
    private function drawTableBackground(Table $table, float $margin): void
    {
        if (!isset($table->pageHeights[$table->currentPage])) {
            return;
        }

        $this->rectangleRenderer->draw(
            $table->posX,
            $table->posY,
            $table->width,
            $table->pageHeights[$table->currentPage],
            $table->style['border'],
            $margin,
            $table->style['background']
        );
    }

    /**
     * Continue the table on a new page
     */
    private function addTablePage(Table $table): void
    {
        // if there is no row on the current page, the whole table goes to the next one
        if (!$table->isPageStart) {
            $this->drawGroup($table, 'tfoot');
        }
        $this->moveTableToNewPage($table);
    }

    private function moveTableToNewPage(Table $table): void
    {
        $table->isPageStart = true;
        $this->layout->newPage();

        $table->currentPage++;
        $table->posY = $this->pdf->GetY();
        $table->cellY = $table->posY + $table->margins['t'];

        $this->drawTableBackground($table, $table->cellSpacing * 0.5);
    }

    /**
     * Draw the thead or the tfoot, if there is one. It can be drawn once a row is opened: it must not have its style
     *
     * @param Table $table table that contains the group
     * @param string $name thead or tfoot
     */
    private function drawGroup(Table $table, string $name): void
    {
        $group = $table->getGroup($name);
        if ($group->nodes === []) {
            return;
        }

        $oldRow = $table->currentRow;
        $oldCell = $table->currentCellIndex;
        $oldGroup = $this->drawnGroup;

        $table->currentRow = $group->rows[0] - 1;
        $table->currentCellIndex = -1;

        $this->drawnGroup = $name;
        $this->parsingCss->executeWithParentStyle($table->styleLevel, fn () => $this->layout->execute($group->nodes));
        $this->drawnGroup = $oldGroup;

        $table->currentRow = $oldRow;
        $table->currentCellIndex = $oldCell;
    }

    /**
     * Get the nodes of the current thead or tfoot. It is renamed, to be executed only by drawGroup.
     * It can contain a table with the same group: this one is not renamed
     *
     * @return Node[]
     */
    private function getGroupNodes(string $group): array
    {
        $nodes = [];
        $level = 0;
        $nbNodes = count($this->htmlContent->nodes);
        for ($position = $this->htmlContent->measurePosition; $position < $nbNodes; $position++) {
            $node = clone $this->htmlContent->nodes[$position];
            $nodes[] = $node;
            if (strtolower($node->getName()) !== $group) {
                continue;
            }

            $isClose = $node->isClose();
            if (!$isClose) {
                $level++;
            }
            if ($level === 1) {
                $node->setName('#'.$group);
            }
            if ($isClose) {
                $level--;
            }
            if ($level === 0) {
                break;
            }
        }

        return $nodes;
    }

    /**
     * Add the style and the class of the COL tags to the properties of a cell
     */
    private function addColumnStyle(Table $table, array $properties): array
    {
        $index = $table->getCurrentCell()?->column ?? $table->grid->getNextColumn();
        if (!isset($table->columns[$index])) {
            return $properties;
        }

        $column = $table->columns[$index];

        $widths = [];
        foreach (array_slice($table->columns, $index, $properties['colspan'] ?? 1) as $spannedColumn) {
            if (isset($spannedColumn['style']['width'])) {
                $widths[] = $spannedColumn['style']['width'];
            }
        }

        unset($column['style']['width']);
        $width = $this->sumWidths($widths);
        if ($width) {
            $column['style']['width'] = $width;
        }

        $properties['style'] = array_merge($column['style'], $properties['style']);
        if (isset($column['class'])) {
            $properties['class'] = $column['class'].(isset($properties['class']) ? ' '.$properties['class'] : '');
        }

        return $properties;
    }

    /**
     * Sum some CSS widths: in percent if they all are, else in mm
     */
    private function sumWidths(array $widths): string
    {
        $total = (string) array_shift($widths);
        $parentWidth = $this->parsingCss->getLastWidth();

        foreach ($widths as $width) {
            if (str_ends_with($total, '%') && str_ends_with($width, '%')) {
                $total = (str_replace('%', '', $total) + str_replace('%', '', $width)).'%';
                continue;
            }
            $total = ($this->cssConverter->convertToMM($total, $parentWidth) + $this->cssConverter->convertToMM($width, $parentWidth)).'mm';
        }

        return $total;
    }

    /**
     * Style given by the row and the table to the cells
     */
    private function getDefaultCellStyle(Table $table): array
    {
        $defaultStyle = [];

        $background = $this->parsingCss->getLastBackground();
        if (($background !== null) && ($background['color'] || $background['image'])) {
            $defaultStyle['background'] = $background;
        }

        if ($table->border !== null) {
            $defaultStyle['border'] = array_fill_keys(['l', 't', 'r', 'b'], $table->border);
        }

        return $defaultStyle;
    }

    /**
     * Remove the borders already drawn by the previous cells
     */
    private function collapseBorders(Table $table, bool $hasWidth): void
    {
        $isAfterRow = (($table->currentRow > 0) && !$table->isPageStart);
        $isAfterHead = (($this->drawnGroup !== 'thead') && ($table->thead->nodes !== []));
        if (!$this->layout->isTableMeasure && ($isAfterRow || $isAfterHead)) {
            $this->parsingCss->style['border']['t'] = $this->parsingCss->readBorder('none');
        }

        if ($table->currentCellIndex > 0) {
            if (!$hasWidth) {
                $this->parsingCss->style['width'] += $this->parsingCss->style['border']['l']['width'];
            }
            $this->parsingCss->style['border']['l'] = $this->parsingCss->readBorder('none');
        }
    }

    /**
     * Padding, spacing and border of the current cell
     */
    private function getCellMargins(Table $table): array
    {
        $style = $this->parsingCss->style;

        $margins = [];
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $margins[$side] = $style['padding'][$side] + 0.5 * $table->cellSpacing + $style['border'][$side]['width'];
        }

        return $margins;
    }

    /**
     * Width of the content of a cell that takes all the width left on its row by the previous cells
     */
    private function getFreeWidth(Table $table): float
    {
        $width = (float) $this->parsingCss->style['width'];
        for ($index = 0; $index < $table->currentCellIndex; $index++) {
            $width -= $table->grid->getCell($table->currentRow, $index)->width;
        }

        $margins = $this->getCellMargins($table);

        return max(0., $width - $margins['l'] - $margins['r']);
    }

    private function measureCell(Table $table, array $properties, ?array $nodes): void
    {
        $table->grid->addCell($properties['rowspan'] ?? 1, $properties['colspan'] ?? 1);

        if ($nodes === null) {
            $nodes = $this->htmlContent->getLevel($this->htmlContent->measurePosition);
            $this->htmlContent->measurePosition += count($nodes);
        }

        // the width of the cell does not include its padding and its borders
        $this->parsingCss->save();
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $this->parsingCss->style['padding'][$side] = 0.;
            $this->parsingCss->style['border'][$side]['width'] = 0.;
        }
        $this->cellContentSize = $this->layout->measure($nodes);
        $this->parsingCss->load();
    }

    /**
     * Save the size of the cell, once its content is measured
     *
     * @throws TableException
     */
    private function saveCellSize(Table $table, TableCell $cell): void
    {
        if ($this->testTdInOnePage && ($this->cellContentSize->nbPages > 1)) {
            throw new TableException('The content of the TD tag does not fit on only one page');
        }

        $margins = $this->getCellMargins($table);
        foreach ($margins as $side => $margin) {
            $margins[$side] = $margin + 0.001;
        }

        $cell->contentWidth = $this->cellContentSize->width + $margins['l'] + $margins['r'];
        $cell->contentHeight = $this->cellContentSize->height + $margins['t'] + $margins['b'];
        $cell->width = max($cell->contentWidth, $this->parsingCss->style['width'] + $margins['l'] + $margins['r']);
        $cell->height = max($cell->contentHeight, $this->parsingCss->style['height'] + $margins['t'] + $margins['b']);

        $this->cellContentSize = null;
    }

    private function startCellDrawing(Table $table, TableCell $cell): void
    {
        $table->cellX += $cell->offset;

        $this->rectangleRenderer->draw(
            $table->cellX,
            $table->cellY,
            $cell->width,
            $cell->height,
            $this->parsingCss->style['border'],
            $table->cellSpacing * 0.5,
            $this->parsingCss->style['background']
        );

        $margins = $this->getCellMargins($table);
        $this->parsingCss->style['width'] = $cell->width - $margins['l'] - $margins['r'];

        $correction = 0.;
        switch ($this->parsingCss->style['vertical-align']) {
            case 'bottom':
                $correction = $cell->height - $cell->contentHeight;
                break;

            case 'middle':
                $correction = ($cell->height - $cell->contentHeight) * 0.5;
                break;
        }

        $posX = $table->cellX + $margins['l'];
        $posY = $table->cellY + $margins['t'] + $correction;

        $this->layout->saveMargins($posX, 0., $this->pdf->getW() - $posX - $this->parsingCss->style['width']);
        $this->pdf->SetXY($posX, $posY);
        $this->layout->startLine();
    }

    private function addDebugStep(array $properties, bool $level): void
    {
        if ($this->debug !== null) {
            $this->debug->addStep('Table '.$properties['#num'], $level);
        }
    }
}

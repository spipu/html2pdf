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

use Spipu\Html2Pdf\Layout\ContentSize;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Exception\TableException;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\HtmlContent;
use Spipu\Html2Pdf\Parsing\Node;
use Spipu\Html2Pdf\Layout\TableCellSizeCalculator;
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
     * State of each table of the document, by number (see startTableMeasure)
     *
     * @var array<int|string, array<string, mixed>>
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
        RectangleRenderer $rectangleRenderer
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->htmlContent = $htmlContent;
        $this->cssConverter = $cssConverter;
        $this->layout = $layout;
        $this->rectangleRenderer = $rectangleRenderer;
        $this->cellSizeCalculator = new TableCellSizeCalculator();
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
     * $tagName name of the tag displayed as a table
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

        if ($this->parsingCss->value['margin-auto']) {
            $align = 'center';
        }

        // with collapse, only the cells have borders
        if (($tagName === 'table') && ($this->parsingCss->value['border']['collapse'] ?? false)) {
            $properties['cellspacing'] = 0.;
            $none = $this->parsingCss->readBorder('none');
            foreach (['t', 'r', 'b', 'l'] as $side) {
                $this->parsingCss->value['border'][$side] = $none;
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

        $table = &$this->tables[$properties['#num']];
        if ($this->layout->isTableMeasure) {
            $this->stopTableMeasure($table);
        }
        if (!$this->layout->isTableMeasure) {
            $this->stopTableDrawing($table);
            $this->addDebugStep($properties, false);
        }

        $this->closeStyle();

        // the next line depends on the text-align of the parent: it is already at the left
        if (!$this->layout->isTableMeasure && ($this->parsingCss->value['text-align'] !== 'left')) {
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

        $table = &$this->tables[$properties['#num']];
        if ($this->layout->isTableMeasure) {
            $table[$group]['tr'][0] = $table['tr_curr'];
            $table[$group]['code'] = $this->getGroupCodes($group);
            return true;
        }

        // the rows are drawn by drawGroup, on each page
        $this->htmlContent->position += count($this->htmlContent->getLevel($this->htmlContent->position));
        $table['tr_curr'] += count($table[$group]['tr']);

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
            $table = &$this->tables[$properties['#num']];
            $table[$group]['tr'] = range($table[$group]['tr'][0], $table['tr_curr'] - 1);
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
            $this->tables[$properties['#num']]['cols'][] = $properties;
        }
    }

    /**
     * $tagName name of the tag displayed as a row
     */
    public function openRow(array $properties, string $tagName = 'tr'): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $this->openStyle($tagName, $properties);

        $table = &$this->tables[$properties['#num']];
        $table['tr_curr']++;
        $table['td_curr'] = 0;

        if ($this->layout->isTableMeasure) {
            $table['cases'][$table['tr_curr'] - 1] = [];
            if (!isset($table['corr'][$table['corr_y']])) {
                $table['corr'][$table['corr_y']] = [];
            }
            $table['corr_x'] = 0;
            $this->skipSpannedCells($table);
            return true;
        }

        $height = null;
        foreach ($table['cases'][$table['tr_curr'] - 1] as $cell) {
            $height = max($height, $cell['h']);
        }

        // the rows of the thead and of the tfoot are drawn with the other ones: they can not start a new page
        if (($this->drawnGroup === null) && !$this->isRowOnPage($table, (float) $height)) {
            $this->addTablePage($table);
        }

        if ($table['new_page'] && (count($table['thead']['code']) > 0)) {
            $table['new_page'] = false;
            $this->drawGroup($table, 'thead');
            $table['new_page'] = true;
        }

        return true;
    }

    /**
     * The row must fit on the current page with the tfoot, and with the thead if it is the first row of the page
     */
    private function isRowOnPage(array $table, float $height): bool
    {
        $maxY = $this->pdf->getH() - $this->pdf->getbMargin();
        $height += $table['margins']['b'] + $table['tfoot']['height'];

        // if they do not fit together on an empty page, a new page is useless
        $fullHeight = $height + $table['thead']['height'];
        if ($table['new_page'] && ($this->layout->marginTop + $table['margins']['t'] + $fullHeight <= $maxY)) {
            $height = $fullHeight;
        }

        return ($table['td_y'] + $height <= $maxY);
    }

    public function closeRow(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $this->closeStyle();

        $table = &$this->tables[$properties['#num']];
        if ($this->layout->isTableMeasure) {
            $table['corr_y']++;
            return true;
        }

        $height = null;
        foreach ($table['cases'][$table['tr_curr'] - 1] as $cell) {
            if ($cell['rowspan'] === 1) {
                $height = $cell['h'];
            }
        }

        $table['td_x'] = $table['curr_x'] + $table['margins']['l'];
        $table['td_y'] += $height;
        $table['new_page'] = false;

        return true;
    }

    /**
     * $tagName name of the tag displayed as a cell
     * $fillRow true if the cell takes all the width left on its row by the previous cells
     * $codes content of the cell to measure, the content of the current tag by default
     */
    public function openCell(array $properties, string $tagName = 'td', bool $fillRow = false, ?array $codes = null): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $table = &$this->tables[$properties['#num']];
        $properties['cellpadding'] = $table['cellpadding'].'mm';
        $properties['cellspacing'] = $table['cellspacing'].'mm';

        $isTableCell = in_array($tagName, ['td', 'th'], true);
        $collapse = false;
        $legacy = null;
        if ($isTableCell) {
            $properties = $this->addColumnStyle($table, $properties);
            $collapse = ($this->parsingCss->value['border']['collapse'] ?? false);
        }

        $this->parsingCss->save();

        if ($isTableCell) {
            $legacy = $this->getLegacyStyle($table);
        }
        $hasWidth = $this->parsingCss->analyse($tagName, $properties, $legacy);

        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();

        if ($collapse) {
            $this->collapseBorders($table, $hasWidth);
        }

        $colIndex = $table['td_curr'];
        $rowIndex = $table['tr_curr'] - 1;
        $table['td_curr']++;

        if ($fillRow) {
            $this->parsingCss->value['width'] = $this->getFreeWidth($table, $rowIndex, $colIndex);
        }

        if ($this->layout->isTableMeasure) {
            $this->measureCell($table, $properties, $rowIndex, $colIndex, $codes);
            return true;
        }

        $this->startCellDrawing($table, $table['cases'][$rowIndex][$colIndex]);

        return true;
    }

    public function closeCell(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;

        $table = &$this->tables[$properties['#num']];
        $cell = &$table['cases'][$table['tr_curr'] - 1][$table['td_curr'] - 1];

        if ($this->layout->isTableMeasure) {
            $this->saveCellSize($table, $cell);
        }
        if (!$this->layout->isTableMeasure) {
            $this->layout->loadMargins();
            $table['td_x'] += $cell['w'];
        }

        $this->closeStyle();

        return true;
    }

    public function openHeaderCell(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->parsingCss->save();
        $this->parsingCss->value['font-bold'] = true;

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

        $value = $this->parsingCss->value;
        $cellSpacing = $this->cssConverter->convertToMM($properties['cellspacing'] ?? '2px');

        $margins = [];
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $margins[$side] = $value['padding'][$side] + $value['border'][$side]['width'] + $cellSpacing * 0.5;
        }

        $this->tables[$properties['#num']] = [
            'border'      => (isset($properties['border']) ? $this->parsingCss->readBorder($properties['border']) : null),
            'cellpadding' => $this->cssConverter->convertToMM($properties['cellpadding'] ?? '1px'),
            'cellspacing' => $cellSpacing,
            'cases'       => [],    // properties of each TR/TD
            'corr'        => [],    // link between TR/TD and colspan/rowspan
            'corr_x'      => 0,     // position in 'corr'
            'corr_y'      => 0,     // position in 'corr'
            'td_curr'     => 0,     // current column
            'tr_curr'     => 0,     // current row
            'curr_x'      => $this->pdf->GetX(),
            'curr_y'      => $this->pdf->GetY(),
            'width'       => 0,     // global width
            'height'      => [],    // height of the table on each page
            'align'       => $align,
            'margins'     => $margins,
            'page'        => 0,     // number of pages
            'new_page'    => true,  // flag : new page for the current TR
            'style_value' => null,  // CSS style of the table
            'thead'       => ['tr' => [], 'height' => 0, 'code' => []],
            'tfoot'       => ['tr' => [], 'height' => 0, 'code' => []],
            'cols'        => [],    // properties of the COLs
        ];

        $this->layout->saveMargins($this->pdf->getlMargin(), $this->pdf->gettMargin(), $this->pdf->getrMargin());

        $this->parsingCss->value['width'] -= $margins['l'] + $margins['r'];
    }

    private function stopTableMeasure(array &$table): void
    {
        $this->cellSizeCalculator->calculate($table['cases'], $table['corr']);

        foreach (['thead', 'tfoot'] as $group) {
            $table[$group]['height'] = 0;
            foreach ($table[$group]['tr'] as $rowIndex) {
                $table[$group]['height'] += $this->getRowHeight($table['cases'][$rowIndex]);
            }
        }

        $table['width'] = $table['margins']['l'] + $table['margins']['r'];
        foreach ($table['cases'][0] ?? [] as $cell) {
            $table['width'] += $cell['w'];
        }

        $freeWidth = ($this->parsingCss->getOldValues()['width'] ?: $this->layout->getAvailableWidth()) - $table['width'];
        if (($freeWidth > 0) && ($table['align'] === 'center')) {
            $table['curr_x'] += $freeWidth * 0.5;
        }
        if (($freeWidth > 0) && ($table['align'] === 'right')) {
            $table['curr_x'] += $freeWidth;
        }

        $table['height'] = $this->getPageHeights($table);
    }

    /**
     * Height of a row, without the cells on several rows
     */
    private function getRowHeight(array $cells): float
    {
        $height = 0.;
        foreach ($cells as $cell) {
            if ($cell['rowspan'] === 1) {
                $height = max($height, $cell['h']);
            }
        }

        return $height;
    }

    /**
     * Height of the table on each page, null if there is no row on the page
     *
     * @return array<int, float|null>
     */
    private function getPageHeights(array $table): array
    {
        // the margins, the thead and the tfoot are on each page
        $minHeight = $table['margins']['t'] + $table['margins']['b'] + ($table['thead']['height'] + $table['tfoot']['height']);
        $maxY = $this->pdf->getH() - $this->pdf->getbMargin();

        $heights = [];
        $posY = $table['curr_y'];
        $height = $minHeight;

        foreach ($table['cases'] as $rowIndex => $cells) {
            if (in_array($rowIndex, $table['thead']['tr'], true) || in_array($rowIndex, $table['tfoot']['tr'], true)) {
                continue;
            }

            $fullHeight = 0.;
            foreach ($cells as $cell) {
                $fullHeight = max($fullHeight, $cell['h']);
            }

            if ($posY + $fullHeight + $height > $maxY) {
                $heights[] = (($height === $minHeight) ? null : $height);
                $height = $minHeight;
                $posY = $this->layout->marginTop;
            }
            $height += $this->getRowHeight($cells);
        }

        // without any row, the thead and the tfoot are displayed
        $hasRows = $this->hasRows($table);
        if (!$hasRows && ($posY + $minHeight > $maxY)) {
            $heights[] = null;
        }
        if (($height !== $minHeight) || !$hasRows) {
            $heights[] = $height;
        }

        return $heights;
    }

    /**
     * True if there is at least a row outside of the thead and of the tfoot
     */
    private function hasRows(array $table): bool
    {
        $rows = array_diff(array_keys($table['cases']), $table['thead']['tr'], $table['tfoot']['tr']);

        return count($rows) > 0;
    }

    /**
     * The thead is drawn with the first row of each page: without any row, it must be drawn at the end of the table
     */
    private function drawTableWithoutRow(array &$table): void
    {
        // the first page has no height if the table does not fit on it
        if (count($table['height']) > 1) {
            $this->moveTableToNewPage($table);
        }

        $table['new_page'] = false;
        $this->drawGroup($table, 'thead');
    }

    private function startTableDrawing(array &$table): void
    {
        $table['page'] = 0;
        $table['td_curr'] = 0;
        $table['tr_curr'] = 0;
        $table['td_x'] = $table['margins']['l'] + $table['curr_x'];
        $table['td_y'] = $table['margins']['t'] + $table['curr_y'];
        $table['style_value'] = $this->parsingCss->value;
        $table['style_level'] = count($this->parsingCss->table);

        $this->drawTableBackground($table, 0.);
    }

    private function stopTableDrawing(array &$table): void
    {
        if (!$this->hasRows($table)) {
            $this->drawTableWithoutRow($table);
        }

        $this->drawGroup($table, 'tfoot');

        $posY = $table['curr_y'];
        $nbPages = count($table['height']);
        if ($nbPages > 1) {
            $posY = $this->layout->marginTop;
        }
        if ($nbPages > 0) {
            $posY += $table['height'][$nbPages - 1];
        }
        $posY += $this->parsingCss->value['margin']['b'];

        $this->layout->addArea($table['curr_x'], $posY, $table['width'], 0.);
        $this->pdf->SetXY($this->pdf->getlMargin(), $posY);
        $this->layout->loadMargins();
    }

    /**
     * Draw the background and the borders of the table on the current page, if its height is known
     */
    private function drawTableBackground(array $table, float $margin): void
    {
        if (!isset($table['height'][$table['page']])) {
            return;
        }

        $this->rectangleRenderer->draw(
            $table['curr_x'],
            $table['curr_y'],
            (float) $table['width'],
            $table['height'][$table['page']],
            $table['style_value']['border'],
            $margin,
            $table['style_value']['background']
        );
    }

    /**
     * Continue the table on a new page
     */
    private function addTablePage(array &$table): void
    {
        // if there is no row on the current page, the whole table goes to the next one
        if (!$table['new_page']) {
            $this->drawGroup($table, 'tfoot');
        }
        $this->moveTableToNewPage($table);
    }

    private function moveTableToNewPage(array &$table): void
    {
        $table['new_page'] = true;
        $this->layout->newPage();

        $table['page']++;
        $table['curr_y'] = $this->pdf->GetY();
        $table['td_y'] = $table['curr_y'] + $table['margins']['t'];

        $this->drawTableBackground($table, $table['cellspacing'] * 0.5);
    }

    /**
     * Draw the thead or the tfoot, if there is one. It can be drawn once a row is opened: it must not have its style
     */
    private function drawGroup(array &$table, string $group): void
    {
        if (count($table[$group]['code']) === 0) {
            return;
        }

        $oldRow = $table['tr_curr'];
        $oldCell = $table['td_curr'];
        $oldGroup = $this->drawnGroup;

        $table['tr_curr'] = $table[$group]['tr'][0];
        $table['td_curr'] = 0;

        $this->drawnGroup = $group;
        $this->parsingCss->executeWithParentStyle(
            $table['style_level'],
            fn () => $this->layout->execute($table[$group]['code'])
        );
        $this->drawnGroup = $oldGroup;

        $table['tr_curr'] = $oldRow;
        $table['td_curr'] = $oldCell;
    }

    /**
     * Get the codes of the current thead or tfoot. It is renamed, to be executed only by drawGroup.
     * It can contain a table with the same group: this one is not renamed
     *
     * @return Node[]
     */
    private function getGroupCodes(string $group): array
    {
        $codes = [];
        $level = 0;
        $nbCodes = count($this->htmlContent->code);
        for ($position = $this->htmlContent->measurePosition; $position < $nbCodes; $position++) {
            $node = clone $this->htmlContent->code[$position];
            $codes[] = $node;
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

        return $codes;
    }

    /**
     * Move to the next cell of the grid that is not used by a colspan or a rowspan
     */
    private function skipSpannedCells(array &$table): void
    {
        while (isset($table['corr'][$table['corr_y']][$table['corr_x']])) {
            $table['corr_x']++;
        }
    }

    /**
     * Add the style and the class of the COL tags to the properties of a cell
     */
    private function addColumnStyle(array $table, array $properties): array
    {
        $cell = $table['cases'][$table['tr_curr'] - 1][$table['td_curr']] ?? [];
        $colIndex = $cell['Xr'] ?? $table['corr_x'];
        if (!isset($table['cols'][$colIndex])) {
            return $properties;
        }

        $column = $table['cols'][$colIndex];

        $widths = [];
        $colspan = $properties['colspan'] ?? 1;
        for ($index = 0; $index < $colspan; $index++) {
            if (isset($table['cols'][$colIndex + $index]['style']['width'])) {
                $widths[] = $table['cols'][$colIndex + $index]['style']['width'];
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
    private function getLegacyStyle(array $table): array
    {
        $legacy = [];

        $background = $this->parsingCss->getLastBackground();
        if (($background !== null) && ($background['color'] || $background['image'])) {
            $legacy['background'] = $background;
        }

        if ($table['border']) {
            $legacy['border'] = array_fill_keys(['l', 't', 'r', 'b'], $table['border']);
        }

        return $legacy;
    }

    /**
     * Remove the borders already drawn by the previous cells
     */
    private function collapseBorders(array $table, bool $hasWidth): void
    {
        $isAfterRow = (($table['tr_curr'] > 1) && !$table['new_page']);
        $isAfterHead = (($this->drawnGroup !== 'thead') && (count($table['thead']['code']) > 0));
        if (!$this->layout->isTableMeasure && ($isAfterRow || $isAfterHead)) {
            $this->parsingCss->value['border']['t'] = $this->parsingCss->readBorder('none');
        }

        if ($table['td_curr'] > 0) {
            if (!$hasWidth) {
                $this->parsingCss->value['width'] += $this->parsingCss->value['border']['l']['width'];
            }
            $this->parsingCss->value['border']['l'] = $this->parsingCss->readBorder('none');
        }
    }

    /**
     * Padding, spacing and border of the current cell
     */
    private function getCellMargins(array $table): array
    {
        $value = $this->parsingCss->value;

        $margins = [];
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $margins[$side] = $value['padding'][$side] + 0.5 * $table['cellspacing'] + $value['border'][$side]['width'];
        }

        return $margins;
    }

    /**
     * Width of the content of a cell that takes all the width left on its row by the previous cells
     */
    private function getFreeWidth(array $table, int $rowIndex, int $colIndex): float
    {
        $width = (float) $this->parsingCss->value['width'];
        for ($col = 0; $col < $colIndex; $col++) {
            $width -= $table['cases'][$rowIndex][$col]['w'];
        }

        $margins = $this->getCellMargins($table);

        return max(0., $width - $margins['l'] - $margins['r']);
    }

    private function measureCell(array &$table, array $properties, int $rowIndex, int $colIndex, ?array $codes): void
    {
        $colspan = $properties['colspan'] ?? 1;
        $rowspan = $properties['rowspan'] ?? 1;

        $table['cases'][$rowIndex][$colIndex] = [
            'w'       => 0,
            'h'       => 0,
            'dw'      => 0,
            'colspan' => $colspan,
            'rowspan' => $rowspan,
            'Xr'      => $table['corr_x'],
            'Yr'      => $table['corr_y'],
        ];

        for ($row = 0; $row < $rowspan; $row++) {
            for ($col = 0; $col < $colspan; $col++) {
                $table['corr'][$table['corr_y'] + $row][$table['corr_x'] + $col] = '';
            }
        }
        $table['corr'][$table['corr_y']][$table['corr_x']] = [$colIndex, $rowIndex, $colspan, $rowspan];

        $table['corr_x'] += $colspan;
        $this->skipSpannedCells($table);

        if ($codes === null) {
            $codes = $this->htmlContent->getLevel($this->htmlContent->measurePosition);
            $this->htmlContent->measurePosition += count($codes);
        }

        // the width of the cell does not include its padding and its borders
        $this->parsingCss->save();
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $this->parsingCss->value['padding'][$side] = 0.;
            $this->parsingCss->value['border'][$side]['width'] = 0.;
        }
        $this->cellContentSize = $this->layout->measure($codes);
        $this->parsingCss->load();
    }

    /**
     * Save the size of the cell, once its content is measured
     *
     * @throws TableException
     */
    private function saveCellSize(array $table, array &$cell): void
    {
        if ($this->testTdInOnePage && ($this->cellContentSize->nbPages > 1)) {
            throw new TableException('The content of the TD tag does not fit on only one page');
        }

        $margins = $this->getCellMargins($table);
        foreach ($margins as $side => $margin) {
            $margins[$side] = $margin + 0.001;
        }

        $cell['real_w'] = $this->cellContentSize->width + $margins['l'] + $margins['r'];
        $cell['real_h'] = $this->cellContentSize->height + $margins['t'] + $margins['b'];
        $cell['w'] = max($cell['real_w'], $this->parsingCss->value['width'] + $margins['l'] + $margins['r']);
        $cell['h'] = max($cell['real_h'], $this->parsingCss->value['height'] + $margins['t'] + $margins['b']);

        $this->cellContentSize = null;
    }

    private function startCellDrawing(array &$table, array $cell): void
    {
        $table['td_x'] += $cell['dw'];

        $this->rectangleRenderer->draw(
            $table['td_x'],
            $table['td_y'],
            (float) $cell['w'],
            $cell['h'],
            $this->parsingCss->value['border'],
            $table['cellspacing'] * 0.5,
            $this->parsingCss->value['background']
        );

        $margins = $this->getCellMargins($table);
        $this->parsingCss->value['width'] = $cell['w'] - $margins['l'] - $margins['r'];

        $correction = 0.;
        switch ($this->parsingCss->value['vertical-align']) {
            case 'bottom':
                $correction = $cell['h'] - $cell['real_h'];
                break;

            case 'middle':
                $correction = ($cell['h'] - $cell['real_h']) * 0.5;
                break;
        }

        $posX = $table['td_x'] + $margins['l'];
        $posY = $table['td_y'] + $margins['t'] + $correction;

        $this->layout->saveMargins($posX, 0., $this->pdf->getW() - $posX - $this->parsingCss->value['width']);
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

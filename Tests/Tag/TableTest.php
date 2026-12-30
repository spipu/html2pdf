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

namespace Spipu\Html2Pdf\Tests\Tag;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Tests\AbstractTest;

class TableTest extends AbstractTest
{
    /**
     * An invalid span is a span of one column
     */
    #[DataProvider('spanProvider')]
    public function testColSpan(string $span): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<table><col span="'.$span.'"><col style="color: #FF0000"><tr><td>a</td><td>b</td></tr></table>');

        $this->assertStringContainsString('1.000000 0.000000 0.000000 rg', $object->output('test.pdf', 'S'));
    }

    /**
     * The padding and the borders of a cell are added once to its width and to its height, like for a div
     */
    #[DataProvider('cellSizeProvider')]
    public function testSizeOfACell(float $width, float $height, string $style, string $tagName = 'td'): void
    {
        $cell = '<' . $tagName . ' style="background:#FF0000;' . $style . '">text on one line</' . $tagName . '>';

        $this->assertSize($width, $height, '<table cellspacing="0"><tr>' . $cell . '</tr></table>');
    }

    public static function cellSizeProvider(): array
    {
        $border = 'border:solid 1mm #FF0000;';

        return [
            'padding'            => [60., 30., 'width:50mm;height:20mm;padding:5mm'],
            'one padding'        => [55., 20., 'width:50mm;height:20mm;padding:0 0 0 5mm'],
            'border'             => [52., 22., 'width:50mm;height:20mm;padding:0;' . $border],
            'padding and border' => [62., 32., 'width:50mm;height:20mm;padding:5mm;' . $border],
            'no padding'         => [50., 20., 'width:50mm;height:20mm;padding:0'],
            'default padding'    => [50.53, 20.53, 'width:50mm;height:20mm'],
            'th'                 => [60., 30., 'width:50mm;height:20mm;padding:5mm', 'th'],
        ];
    }

    /**
     * The text has one line of 3.81 mm, in a content of 35 mm: its height does not depend on the padding and on the border of the cell
     */
    public function testHeightOfACellInPercent(): void
    {
        $format = '<div style="width:%dmm"><table cellspacing="0" style="width:100%%"><tr>'
            . '<td style="width:100%%;background:#FF0000;%s">text on only one line</td></tr></table></div>';

        $this->assertSize(35., 3.81, sprintf($format, 35, 'padding:0'));
        $this->assertSize(45., 13.81, sprintf($format, 45, 'padding:5mm'));
        $this->assertSize(47., 15.81, sprintf($format, 47, 'padding:5mm;border:solid 1mm #FF0000'));
    }

    /**
     * Check the size, in mm, of the first rectangle of the document
     */
    private function assertSize(float $width, float $height, string $html): void
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        $this->assertSame(1, preg_match('/ ([\d.]+) -([\d.]+) re/', $object->output('test.pdf', 'S'), $match));
        $this->assertEqualsWithDelta($width, (float) $match[1] * 25.4 / 72, 0.1);
        $this->assertEqualsWithDelta($height, (float) $match[2] * 25.4 / 72, 0.1);
    }

    public static function spanProvider(): array
    {
        return [['1'], ['0'], ['-2'], ['abc'], ['']];
    }

    /**
     * The table in the group is displayed like the same one with its rows in the display order, without thead or tfoot
     */
    #[DataProvider('nestedGroupProvider')]
    public function testNestedGroup(string $group, string $table, string $expectedTable): void
    {
        $format = '<page><table><%1$s><tr><td>%2$s</td></tr></%1$s>%3$s</table></page>';
        $rows = str_repeat('<tr><td>row</td></tr>', 100);

        $this->assertSame(
            $this->getTexts(sprintf($format, $group, $expectedTable, $rows)),
            $this->getTexts(sprintf($format, $group, $table, $rows))
        );
    }

    public static function nestedGroupProvider(): array
    {
        $in = '<tr><td>in</td></tr>';
        $row = '<tr><td>x</td></tr>';

        $tables = [];
        foreach (['thead', 'tfoot'] as $group) {
            foreach (['thead', 'tfoot'] as $nestedGroup) {
                $tables[$nestedGroup . ' in ' . $group] = [
                    $group,
                    '<table><' . $nestedGroup . '>' . $in . '</' . $nestedGroup . '>' . $row . '</table>',
                    '<table>' . (($nestedGroup === 'thead') ? ($in . $row) : ($row . $in)) . '</table>',
                ];
            }

            $format = '<table><' . $group . '><tr><td>%s</td></tr></' . $group . '><tr><td>x</td></tr></table>';
            $expectedFormat = (($group === 'thead') ? '<tr><td>%s</td></tr><tr><td>x</td></tr>' : '<tr><td>x</td></tr><tr><td>%s</td></tr>');
            $expectedFormat = '<table>' . $expectedFormat . '</table>';
            $tables['3 levels of ' . $group] = [
                $group,
                sprintf($format, sprintf($format, 'in')),
                sprintf($expectedFormat, sprintf($expectedFormat, 'in')),
            ];
        }

        return $tables;
    }

    /**
     * Wherever the table starts, each one of its pages has the header, at least one row, and the footer
     */
    #[DataProvider('tableGroupProvider')]
    public function testTableThatStartsAtTheEndOfThePage(string $header, string $footer): void
    {
        $rows = str_repeat('<tr><td>row</td></tr>', 3);
        $table = '<table border="1">'
            . ($header ? '<thead><tr><td>' . $header . '</td></tr></thead>' : '')
            . ($footer ? '<tfoot><tr><td>' . $footer . '</td></tr></tfoot>' : '')
            . $rows . '</table>';

        for ($nbLines = 64; $nbLines <= 74; $nbLines++) {
            $texts = implode(' ', $this->getTexts('<page>' . str_repeat('line<br>', $nbLines) . $table . '</page>'));
            preg_match_all('/\((header|row|footer)\)/', $texts, $matches);

            $this->assertMatchesRegularExpression('/^(' . $header . '(row)+' . $footer . '){1,2}$/', implode('', $matches[1]));
            $this->assertSame(3, substr_count($texts, '(row)'));
        }
    }

    public static function tableGroupProvider(): array
    {
        return [
            'header and footer' => ['header', 'footer'],
            'header' => ['header', ''],
            'footer' => ['', 'footer'],
        ];
    }

    /**
     * A new page is useless if the header and the first row do not fit together on an empty page
     */
    public function testHighHeader(): void
    {
        $object = (new Html2PdfFactory())->create();
        $object->writeHTML(
            '<page><table><thead><tr><td style="height:200mm">header</td></tr></thead><tr><td style="height:100mm">row</td></tr></table></page>'
        );

        $this->assertSame(1, $object->getNbPages());
    }

    /**
     * Without any row, the thead and the tfoot are displayed like rows
     */
    #[DataProvider('tableWithoutRowProvider')]
    public function testTableWithoutRow(string $table, string $expectedTable): void
    {
        $format = '<page>%sbefore%safter</page>';

        // in the page, then at its end: the table goes to the next page
        foreach (['', str_repeat('line<br>', 73)] as $text) {
            $this->assertSame(
                $this->getTexts(sprintf($format, $text, $expectedTable)),
                $this->getTexts(sprintf($format, $text, $table))
            );
        }
    }

    public static function tableWithoutRowProvider(): array
    {
        $header = '<tr><td>header</td></tr>';
        $footer = '<tr><td>footer</td></tr>';

        return [
            'thead' => [
                '<table border="1"><thead>' . $header . '</thead></table>',
                '<table border="1">' . $header . '</table>',
            ],
            'thead with two rows' => [
                '<table border="1"><thead>' . $header . $header . '</thead></table>',
                '<table border="1">' . $header . $header . '</table>',
            ],
            'tfoot' => [
                '<table border="1"><tfoot>' . $footer . '</tfoot></table>',
                '<table border="1">' . $footer . '</table>',
            ],
            'thead and tfoot' => [
                '<table border="1"><thead>' . $header . '</thead><tfoot>' . $footer . '</tfoot><tbody></tbody></table>',
                '<table border="1">' . $header . $footer . '</table>',
            ],
        ];
    }

    /**
     * The line after a table is aligned like the first line of its parent
     */
    #[DataProvider('contentProvider')]
    public function testLineAfterTable(string $content): void
    {
        foreach (['left', 'center', 'right'] as $align) {
            $format = '<page><div style="text-align:' . $align . '">%s' . $content . '</div></page>';
            $texts = $this->getTexts(sprintf($format, ''));
            $textsAfterTable = $this->getTexts(sprintf($format, '<table><tr><td>table</td></tr></table>'));

            // the x of the text is the first value
            $this->assertSame(
                preg_replace('/^(BT [\d.]+) [\d.]+/', '$1', $texts[0]),
                preg_replace('/^(BT [\d.]+) [\d.]+/', '$1', $textsAfterTable[1])
            );
        }
    }

    public static function contentProvider(): array
    {
        return [
            'text' => ['text'],
            'several tags' => ['<b>text</b> text'],
            'inline draw' => ['text<draw style="display:inline;width:9mm;height:5mm"></draw>'],
            'nobreak' => ['<nobreak>text</nobreak>'],
            'text before an absolute div' => ['text<div style="position:absolute;top:50mm">absolute</div> text'],
            'div' => ['<div style="width:20mm">text</div>'],
            'table' => ['<table><tr><td>text</td></tr></table>'],
        ];
    }

    /**
     * In a text aligned on the right, the end of the text is on the right margin, at 205 mm
     */
    public function testTagsThatDoNotEndTheLine(): void
    {
        $format = '<page><div style="text-align:right">%s</div></page>';
        $expected = $this->getTexts(sprintf($format, 'abc'));

        $this->assertSame($expected, $this->getTexts(sprintf($format, '<nobreak>abc</nobreak>')));

        $texts = $this->getTexts(sprintf($format, '<draw style="position:absolute;width:9mm;height:5mm"></draw>abc'));
        $this->assertSame($expected, $texts);

        $texts = $this->getTexts(sprintf($format, '<div style="position:absolute;top:50mm">absolute</div>abc'));
        $this->assertSame($expected[0], $texts[1]);
    }

    public function testBlockDrawInAnAlignedText(): void
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><div style="text-align:right"><draw style="width:9mm;height:5mm;background:#FF0000"></draw></div></page>');

        // the background starts on the left margin: 5 mm, and the inner margin of the div
        $found = preg_match('/([\d.]+) [\d.]+ 25\.51\d+ -?[\d.]+ re f/', $object->output('test.pdf', 'S'), $match);
        $this->assertSame(1, $found);
        $this->assertEqualsWithDelta(14.17, (float) $match[1], 0.2);
    }

    /**
     * Texts of the document, with their position
     *
     * @return string[]
     */
    private function getTexts(string $html): array
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        preg_match_all('/BT [\d.]+ [\d.]+ Td \[\([^)]*\)\]/', $object->output('test.pdf', 'S'), $matches);

        return $matches[0];
    }

    /**
     * The thead and the tfoot are drawn once a row is opened: they do not have its style, nor the one of its tbody
     */
    public function testGroupsWithoutTheStyleOfTheRows(): void
    {
        $object = (new Html2PdfFactory())->create((new Config())->setFormat([100, 60]));
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML(
            '<style>table > thead > tr > th {text-transform: uppercase}</style><page><table>'
            . '<thead><tr><th>head</th></tr></thead><tfoot><tr><td>foot</td></tr></tfoot><tbody style="font-size: 12pt">'
            . str_repeat('<tr style="color: #FF0000; font-size: 14pt; font-style: italic"><td>row</td></tr>', 20) . '</tbody></table></page>'
        );
        $this->assertGreaterThan(1, $object->getNbPages());
        $result = preg_replace('/\s+/', ' ', $object->output('test.pdf', 'S'));

        // the color, then the position and the text
        preg_match_all('/([\d.]+ [\d.]+ [\d.]+ rg|[\d.]+ g) BT 0 Tr [\d.]+ w ET BT [\d.]+ [\d.]+ Td \[\((HEAD|foot|row)\)\]/', $result, $matches);
        $colors = [];
        foreach ($matches[2] as $index => $text) {
            $colors[$text][$matches[1][$index]] = true;
        }

        $this->assertSame(['1.000000 0.000000 0.000000 rg'], array_keys($colors['row']));
        $this->assertSame(['0.000000 0.000000 0.000000 rg'], array_keys($colors['HEAD']));
        $this->assertSame(['0.000000 0.000000 0.000000 rg'], array_keys($colors['foot']));
    }
}

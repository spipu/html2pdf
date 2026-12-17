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
use Spipu\Html2Pdf\Html2Pdf;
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
     * Texts of the document, with their position
     *
     * @return string[]
     */
    private function getTexts(string $html): array
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        preg_match_all('/BT [\d.]+ [\d.]+ Td \[\([^)]*\)\]/', $object->output('test.pdf', 'S'), $matches);

        return $matches[0];
    }
}

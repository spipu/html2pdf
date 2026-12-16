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

/**
 * Div Tag test
 */
class DivTest extends AbstractTest
{
    /**
     * test No Break
     */
    public function testNoBreak(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div>Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(1, $object->getNbPages());
    }

    /**
     * test Break Before
     */
    public function testBreakBefore(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div style="page-break-before:always">Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(2, $object->getNbPages());
    }

    /**
     * test Break After
     */
    public function testBreakAfter(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div style="page-break-after:always">Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(2, $object->getNbPages());
    }


    /**
     * test Break before and After
     */
    public function testBreakBeforeAndAfter(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div style="page-break-before:always; page-break-after:always">Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(3, $object->getNbPages());
    }

    /**
     * The block is compared with the same one at a known place: at the start of a line, and not aligned by its parent
     */
    #[DataProvider('blockPositionProvider')]
    public function testBlockPosition(string $html, string $expectedHtml): void
    {
        $this->assertSame($this->getPositions($expectedHtml), $this->getPositions($html));
    }

    public static function blockPositionProvider(): array
    {
        return [
            'after a text' => [
                'text<div style="text-align:right">block</div>',
                'text<br><div style="text-align:right">block</div>',
            ],
            'after a bold text and a space' => [
                '<b>text</b> <div>block</div>',
                '<b>text</b><br><div>block</div>',
            ],
            'relative, after a text' => [
                'text<div style="position:relative;left:5mm">block</div>',
                'text<br><div style="position:relative;left:5mm">block</div>',
            ],
            'in a cell aligned on the right' => [
                '<table><tr><td style="width:60mm;text-align:right"><div>block</div></td></tr></table>',
                '<table><tr><td style="width:60mm"><div style="text-align:right">block</div></td></tr></table>',
            ],
            'in a centered block' => [
                '<div style="width:60mm;text-align:center"><div>block</div></div>',
                '<div style="width:60mm"><div style="text-align:center">block</div></div>',
            ],
            'smaller than its parent aligned on the right' => [
                '<div style="width:60mm;text-align:right"><div style="width:20mm">block</div></div>',
                '<div style="width:60mm"><div style="width:20mm;text-align:right">block</div></div>',
            ],
            'fieldset after a text' => [
                'text<fieldset><legend>legend</legend>block</fieldset>',
                'text<br><fieldset><legend>legend</legend>block</fieldset>',
            ],
        ];
    }

    public function testInlineBlockStaysOnTheLine(): void
    {
        $positions = $this->getPositions('text<div style="display:inline;width:20mm">block</div>');

        $this->assertCount(2, $positions);
        // a block has an inner margin of 0.03 mm
        $this->assertEqualsWithDelta((float) $positions[0][1], (float) $positions[1][1], 0.1);
        $this->assertGreaterThan((float) $positions[0][0], (float) $positions[1][0]);
    }

    public function testBlockAtTheEndOfTheLastPage(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text<end_last_page end_height="30mm"><div style="height:29mm">block</div></end_last_page></page>');

        $this->assertSame(1, $object->getNbPages());
    }

    /**
     * Positions x and y of the texts of the document, in the PDF unit, without the one added by TCPDF
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function getPositions(string $html): array
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>' . $html . '</page>');

        preg_match_all('/BT ([\d.]+) ([\d.]+) Td \[\((?!Powered by TCPDF)/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        return array_map(static fn (array $match): array => [$match[1], $match[2]], $matches);
    }
}

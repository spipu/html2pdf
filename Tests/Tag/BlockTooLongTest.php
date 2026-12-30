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
use Spipu\Html2Pdf\Exception\BlockException;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * A block must fit on one page. The page is 297 mm high, with a top margin of 5 mm and a bottom margin of 8 mm: 284 mm can be used
 */
class BlockTooLongTest extends AbstractTest
{
    #[DataProvider('refusedProvider')]
    public function testRefused(string $html, string $expectedTag): void
    {
        $this->expectException(BlockException::class);
        $this->expectExceptionCode(6);
        $this->expectExceptionMessage('The content of the ' . $expectedTag . ' tag does not fit on only one page');

        (new Html2PdfFactory())->create()->writeHTML('<page>' . $html . '</page>');
    }

    public static function refusedProvider(): array
    {
        $lines = str_repeat('line<br>', 100);

        return [
            'div' => [
                '<div>' . $lines . '</div>',
                'DIV',
            ],
            'div after a text' => [
                'text<div>' . $lines . '</div>',
                'DIV',
            ],
            'div in a div' => [
                '<div><div>' . $lines . '</div></div>',
                'DIV',
            ],
            'div in a cell' => [
                '<table><tr><td><div>' . $lines . '</div></td></tr></table>',
                'DIV',
            ],
            'div with a height' => [
                '<div style="height:285mm">text</div>',
                'DIV',
            ],
            'div with a hidden overflow and a height' => [
                '<div style="height:285mm;overflow:hidden">text</div>',
                'DIV',
            ],
            'rotated div' => [
                '<div style="width:285mm;rotate:90">text</div>',
                'DIV',
            ],
            'blockquote' => [
                '<blockquote>' . $lines . '</blockquote>',
                'BLOCKQUOTE',
            ],
            'fieldset' => [
                '<fieldset>' . $lines . '</fieldset>',
                'FIELDSET',
            ],
            'pre' => [
                '<pre>' . str_repeat("line\n", 100) . '</pre>',
                'PRE',
            ],
        ];
    }

    public function testRefusedWithTheMarginsOfThePage(): void
    {
        $this->expectException(BlockException::class);

        (new Html2PdfFactory())->create()->writeHTML('<page backtop="20mm" backbottom="20mm"><div style="height:245mm">text</div></page>');
    }

    #[DataProvider('acceptedProvider')]
    public function testAccepted(string $html, int $expectedNbPages): void
    {
        $object = (new Html2PdfFactory())->create();
        $object->writeHTML('<page>' . $html . '</page>');

        $this->assertSame($expectedNbPages, $object->getNbPages());
    }

    public static function acceptedProvider(): array
    {
        $lines = str_repeat('line<br>', 100);

        return [
            'height of the page' => [
                '<div style="height:284mm">text</div>',
                1,
            ],
            'height in percent' => [
                '<div style="height:100%">text</div>',
                1,
            ],
            'hidden overflow' => [
                '<div style="height:20mm;overflow:hidden">' . $lines . '</div>',
                1,
            ],
            'block that fits on the next page only' => [
                str_repeat('line<br>', 40) . '<div>' . str_repeat('line<br>', 60) . '</div>',
                2,
            ],
            'long text without block' => [
                $lines,
                2,
            ],
            'long paragraph' => [
                '<p>' . $lines . '</p>',
                2,
            ],
        ];
    }
}

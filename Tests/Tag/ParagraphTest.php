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
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Width of the p tag: it is the same as the one of a paragraph with margins. The content of the page is 200 mm wide
 */
class ParagraphTest extends AbstractTest
{
    #[DataProvider('widthProvider')]
    public function testWidth(string $style, string $expectedStyle): void
    {
        // the margins are not calculated in the same way
        $this->assertEqualsWithDelta($this->getTexts($expectedStyle), $this->getTexts($style), 0.01);
    }

    public static function widthProvider(): array
    {
        return [
            'mm' => ['width:60mm', 'margin-right:140mm'],
            'percent' => ['width:50%', 'margin-right:100mm'],
            'left margin' => ['width:60mm;margin-left:20mm', 'margin-left:20mm;margin-right:120mm'],
            'automatic margins' => ['width:60mm;margin:auto', 'margin-left:70mm;margin-right:70mm'],
            'padding' => ['width:60mm;padding:0 5mm', 'padding:0 5mm;margin-right:130mm'],
            'percent and padding' => ['width:50%;padding:0 5mm', 'padding:0 5mm;margin-right:100mm'],
            'on the right' => ['width:60mm;text-align:right', 'margin-right:140mm;text-align:right'],
            'justify' => ['width:60mm;text-align:justify', 'margin-right:140mm;text-align:justify'],
            'wider than the page' => ['width:300mm', ''],
            'invalid' => ['width:abc', ''],
            'negative' => ['width:-5mm', ''],
            'null' => ['width:0', ''],
        ];
    }

    /**
     * Texts of the document, on several pages, with their position and the spacing of their words
     */
    private function getTexts(string $style): array
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><p style="' . $style . '">' . str_repeat('lorem ipsum dolor sit amet ', 150) . '</p>after</page>');

        preg_match_all('/BT ([\d.]+) ([\d.]+) Td (.+) TJ|([\d.]+) Tw/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        return array_map(
            static fn (array $match): array => [(float) $match[1], (float) $match[2], $match[3], (float) ($match[4] ?? 0)],
            $matches
        );
    }
}

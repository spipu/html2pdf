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

namespace Spipu\Html2Pdf\Tests\Parsing;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Tests\AbstractTest;

class CssTest extends AbstractTest
{
    private const string RED = '1.000000 0.000000 0.000000 rg';

    /**
     * PHP converts the numeric keys of an array into integers
     */
    public function testNumericSelector(): void
    {
        $result = $this->getPdf('<style>100 {color: #0000FF} p {color: #FF0000}</style><p>a</p>');

        $this->assertStringContainsString(self::RED, $result);
    }

    /**
     * ".5" and ".50" are equal numbers, but not the same selector
     */
    public function testNumericClasses(): void
    {
        $this->assertStringNotContainsString(self::RED, $this->getPdf('<style>.50 {color: #FF0000}</style><span class="5">a</span>'));
    }

    #[DataProvider('positionProvider')]
    public function testEmptyPosition(string $property): void
    {
        $result = $this->getPdf('<div style="position: absolute; '.$property.':; width: 20mm">content</div>');

        $this->assertStringContainsString('[(content)]', $result);
    }

    public static function positionProvider(): array
    {
        return [['top'], ['right'], ['bottom'], ['left']];
    }

    #[DataProvider('invalidNumberProvider')]
    public function testInvalidNumber(string $html): void
    {
        $this->assertStringContainsString(self::RED, $this->getPdf($html));
    }

    public static function invalidNumberProvider(): array
    {
        $draw = '<draw style="width: 20mm; height: 20mm">%s</draw>';

        return [
            'line-height'  => ['<p style="color: #FF0000; line-height: .">a</p>'],
            'fill-opacity' => [sprintf($draw, '<rect w="5mm" h="5mm" style="fill: #FF0000; fill-opacity: abc"></rect>')],
            'rotate'       => [sprintf($draw, '<g transform="rotate(abc)"><rect w="5mm" h="5mm" style="fill: #FF0000"></rect></g>')],
        ];
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $object->output('test.pdf', 'S');
    }
}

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
use Spipu\Html2Pdf\Tests\AbstractTest;

class BarcodeTest extends AbstractTest
{
    #[DataProvider('labelProvider')]
    public function testLabel(string $attributes, int $expected): void
    {
        $result = $this->getPdf('<barcode type="C39" value="ABC" '.$attributes.'></barcode>');

        $this->assertSame($expected, substr_count($result, '(ABC)'));
    }

    public static function labelProvider(): array
    {
        return [
            'default' => ['', 1],
            'label'   => ['label="label"', 1],
            'none'    => ['label="none"', 0],
        ];
    }

    /**
     * An empty QR code draws nothing
     */
    public function testEmptyQrcode(): void
    {
        $empty = $this->getPdf('<qrcode value=""></qrcode>');
        $this->setUp();
        $full = $this->getPdf('<qrcode value="test"></qrcode>');

        $this->assertStringNotContainsString(' re f', $empty);
        $this->assertStringContainsString(' re f', $full);
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $object->output('test.pdf', 'S');
    }
}

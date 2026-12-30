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

namespace Spipu\Html2Pdf\Tests\Image;

use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * The existence of the images is not tested
 */
class FallbackTest extends AbstractTest
{
    protected function createConfig(): Config
    {
        return parent::createConfig()->setImageRequired(false);
    }

    /**
     * A gray area is drawn instead of the missing image, also in a content that is measured
     */
    public function testWithoutFallback(): void
    {
        $result = $this->getPdf('<table><tr><td><img src="/res/wrong.png"></td></tr></table>');

        $this->assertStringContainsString('0.941176 0.862745 0.862745 rg', $result);
        $this->assertStringNotContainsString('/Subtype /Image', $result);
    }

    public function testFallback(): void
    {
        $this->startDocument($this->createConfig()->setFallbackImage(__DIR__.'/res/logo.png'));
        $result = $this->getPdf('<table><tr><td><img src="/res/wrong.png"></td></tr></table>');

        $this->assertStringContainsString('/Subtype /Image', $result);
    }

    public function testMissingFallback(): void
    {
        $this->startDocument($this->createConfig()->setFallbackImage('/res/wrong2.png'));

        $this->expectException(ImageException::class);
        $this->expectExceptionMessage('fallback image [/res/wrong2.png]');
        $this->getPdf('<img src="/res/wrong.png">');
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $object->output('test.pdf', 'S');
    }
}

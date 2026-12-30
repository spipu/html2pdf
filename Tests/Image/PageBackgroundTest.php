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
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Background image of a page tag: same rule as the other images
 */
class PageBackgroundTest extends AbstractTest
{
    public function testPageBackground(): void
    {
        $result = $this->getPdf('<page backimg="' . __DIR__ . '/res/logo.png">Hello</page>');

        $this->assertStringContainsString('/Subtype /Image', $result);
    }

    public function testMissingPageBackground(): void
    {
        $image = __DIR__ . '/res/wrong.png';

        try {
            $this->getPdf('<page backimg="' . $image . '">Hello</page>');
            $this->fail('A missing background image must raise an exception');
        } catch (ImageException $exception) {
            $this->assertSame('Unable to get the size of the image [' . $image . ']', $exception->getMessage());
            $this->assertSame($image, $exception->getImage());
        }
    }

    public function testMissingPageBackgroundNotTested(): void
    {
        $this->startDocument($this->createConfig()->setImageRequired(false));
        $result = $this->getPdf('<page backimg="' . __DIR__ . '/res/wrong.png">Hello</page>');

        $this->assertStringNotContainsString('/Subtype /Image', $result);
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $object->output('test.pdf', 'S');
    }
}

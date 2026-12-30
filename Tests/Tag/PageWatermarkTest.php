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

use Spipu\Html2Pdf\Tests\AbstractTest;

class PageWatermarkTest extends AbstractTest
{
    public function testOnEachPage(): void
    {
        $result = $this->getPdf($this->getPage('', '<page_watermark>WM</page_watermark>', 3), 3);

        $this->assertSame(3, substr_count($result, '[(WM)]'));
    }

    public function testHidden(): void
    {
        $result = $this->getPdf($this->getPage('hidewatermark="1,3"', '<page_watermark>WM</page_watermark>', 3));

        $this->assertSame(1, substr_count($result, '[(WM)]'));
    }

    public function testEmpty(): void
    {
        $result = $this->getPdf($this->getPage('', '<page_watermark> </page_watermark>', 1));

        $this->assertStringNotContainsString('/CA 0.300000', $result);
        $this->assertStringContainsString('[(content)]', $result);
    }

    /**
     * Only the old page set keeps the watermark of the previous page
     */
    public function testPageSet(): void
    {
        $html = '<page><page_watermark>WM</page_watermark>a</page>';
        $html .= '<page pageset="old">b</page>';
        $html .= '<page>c</page>';
        $result = $this->getPdf($html, 3);

        $this->assertSame(2, substr_count($result, '[(WM)]'));
    }

    public function testOverTheContent(): void
    {
        $result = $this->getPdf($this->getPage('', '<page_watermark>WM</page_watermark>', 1));

        $this->assertGreaterThan(strpos($result, '[(content)]'), strpos($result, '[(WM)]'));
    }

    public function testUnderTheContent(): void
    {
        $result = $this->getPdf($this->getPage('', '<page_watermark layer="under">WM</page_watermark>', 1));

        $this->assertLessThan(strpos($result, '[(content)]'), strpos($result, '[(WM)]'));
    }

    /**
     * Red, 40pt and an opacity of 0.3 by default
     */
    public function testDefaultStyle(): void
    {
        $result = $this->getPdf($this->getPage('', '<page_watermark>WM</page_watermark>', 1));

        $this->assertStringContainsString('/F1 40.000000 Tf', $this->getWatermarkPart($result));
        $this->assertStringContainsString('1.000000 0.000000 0.000000 rg', $this->getWatermarkPart($result));
        $this->assertStringContainsString('/CA 0.300000 /ca 0.300000', $result);
    }

    public function testStyle(): void
    {
        $result = $this->getPdf($this->getPage(
            '',
            '<page_watermark style="color: #0000FF; font-size: 20pt; opacity: 0.5; font-family: courier">WM</page_watermark>',
            1
        ));

        $this->assertStringContainsString(' 20.000000 Tf', $this->getWatermarkPart($result));
        $this->assertStringContainsString('0.000000 0.000000 1.000000 rg', $this->getWatermarkPart($result));
        $this->assertStringContainsString('/CA 0.500000 /ca 0.500000', $result);
        $this->assertStringContainsString('/BaseFont /Courier', $result);
    }

    /**
     * The angle of the diagonal of the page by default
     */
    public function testDiagonalRotation(): void
    {
        $result = $this->getPdf($this->getPage('', '<page_watermark>WM</page_watermark>', 1));

        $angle = atan(297 / 210);
        $expected = sprintf('%F %F %F %F', cos($angle), sin($angle), -sin($angle), cos($angle));
        $this->assertStringContainsString($expected, $this->getWatermarkPart($result));
    }

    public function testRotateAttribute(): void
    {
        $result = $this->getPdf($this->getPage('', '<page_watermark rotate="90">WM</page_watermark>', 1));

        $expected = sprintf('%F %F %F %F', cos(M_PI_2), 1., -1., cos(M_PI_2));
        $this->assertStringContainsString($expected, $this->getWatermarkPart($result));
    }

    /**
     * PDF commands that set the font, the opacity, the rotation and the color of the watermark, just before its text
     */
    private function getWatermarkPart(string $pdf): string
    {
        $end = (int) strpos($pdf, '[(WM)]');

        return substr($pdf, max(0, $end - 300), min($end, 300));
    }

    private function getPage(string $attributes, string $watermark, int $nbPages): string
    {
        $html = '<page '.$attributes.'>'.$watermark;
        $html .= implode('', array_fill(0, $nbPages, '<div style="height: 250mm">content</div>'));

        return $html.'</page>';
    }

    /**
     * @param string $html HTML to convert
     * @param int|null $nbPages expected number of pages, null to not verify it
     */
    private function getPdf(string $html, ?int $nbPages = null): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);
        if ($nbPages !== null) {
            $this->assertSame($nbPages, $object->getNbPages());
        }

        return $object->output('test.pdf', 'S');
    }
}

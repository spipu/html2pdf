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

class PageTest extends AbstractTest
{
    public function testHeaderAndFooterOnEachPage(): void
    {
        $result = $this->getPdf($this->getPage('', 3), 3);

        $this->assertSame(3, substr_count($result, '[(header)]'));
        $this->assertSame(3, substr_count($result, '[(footer)]'));
    }

    public function testHiddenHeaderAndFooter(): void
    {
        $result = $this->getPdf($this->getPage('hideheader="1,3" hidefooter="2"', 3));

        $this->assertSame(1, substr_count($result, '[(header)]'));
        $this->assertSame(2, substr_count($result, '[(footer)]'));
    }

    /**
     * Only the old page set keeps the header and the footer of the previous page
     */
    public function testPageSet(): void
    {
        $result = $this->getPdf($this->getPage('', 1).'<page pageset="old">a</page><page>b</page>', 3);

        $this->assertSame(2, substr_count($result, '[(header)]'));
    }

    /**
     * The orientation of the previous page is kept by default
     */
    public function testFormatAndOrientation(): void
    {
        $result = $this->getPdf(
            '<page format="100x200" orientation="paysage">a</page><page format="A5">b</page><page orientation="P" format="A5">c</page>'
        );

        $this->assertStringContainsString('/MediaBox [0.000000 0.000000 566.929134 283.464567]', $result);
        $this->assertStringContainsString('/MediaBox [0.000000 0.000000 595.276000 419.528000]', $result);
        $this->assertStringContainsString('/MediaBox [0.000000 0.000000 419.528000 595.276000]', $result);
    }

    public function testNoBreak(): void
    {
        $lines = str_repeat('line<br>', 60);
        $this->getPdf('<page>'.$lines.'<nobreak>'.str_repeat('line<br>', 20).'</nobreak></page>', 2);
    }

    /**
     * The spaces of the last line of a justified text must not be enlarged
     */
    public function testEndLastPageAfterJustifiedText(): void
    {
        $result = $this->getPdf('<div style="text-align: justify">a b c<end_last_page end_height="20mm">end</end_last_page></div>');

        preg_match_all('/([0-9.]+) Tw/', $result, $match);
        $this->assertSame(0., max(array_map('floatval', $match[1])));
    }

    public function testHeaderAndFooterWithDefaultFont(): void
    {
        $this->startDocument($this->createConfig()->setDefaultFont('courier'));
        $result = $this->getPdf($this->getPage('', 1));

        $this->assertSame(1, preg_match('/\/BaseFont \/Courier \/Name \/(F\d+)/', $result, $match));
        foreach (['header', 'footer', 'content'] as $text) {
            $this->assertSame($match[1], $this->getFontOfText($result, $text), $text);
        }
    }

    /**
     * Name of the last font selected before the text
     */
    private function getFontOfText(string $pdf, string $text): string
    {
        $before = substr($pdf, 0, (int) strpos($pdf, '[(' . $text . ')]'));
        preg_match_all('/\/(F\d+) [\d.]+ Tf/', $before, $match);

        return (string) end($match[1]);
    }

    private function getPage(string $attributes, int $nbPages): string
    {
        $html = '<page backtop="10mm" backbottom="10mm" '.$attributes.'>';
        $html .= '<page_header>header</page_header><page_footer>footer</page_footer>';
        $html .= implode('', array_fill(0, $nbPages, '<div style="height: 200mm">content</div>'));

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

    /**
     * The first line of the page is measured after the header, the footer and the watermark
     */
    #[DataProvider('alignProvider')]
    public function testFirstLineAfterTheHeader(string $align): void
    {
        $format = '<page backtop="30mm" backbottom="30mm" style="text-align: '.$align.'">%s'
            . 'some <span style="font-size: 16pt">big</span> words'.str_repeat(' word', 40).'<br>end</page>';
        $header = '<page_header style="font-size: 20pt">h</page_header><page_footer style="font-size: 20pt">f</page_footer>'
            . '<page_watermark>w</page_watermark>';

        $expected = $this->getContentTexts(sprintf($format, ''));
        $this->assertNotSame([], $expected);
        $this->assertSame($expected, $this->getContentTexts(sprintf($format, $header)));
    }

    public static function alignProvider(): array
    {
        return [['left'], ['center'], ['right'], ['justify']];
    }

    /**
     * Texts of more than one character, with their position
     *
     * @return string[]
     */
    private function getContentTexts(string $html): array
    {
        $object = (new Html2PdfFactory())->create();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);
        preg_match_all('/[\d.]+ [\d.]+ Td \[\([^)]{2,}\)\] TJ/', $object->output('test.pdf', 'S'), $matches);

        return $matches[0];
    }
}

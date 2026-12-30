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

/**
 * A font added with a file, outside the font directory of TCPDF, and without its bold and italic styles
 */
class AddedFontTest extends AbstractTest
{
    private const array FONT_FILES = [
        'dejavusans.ctg.z',
        'dejavusans.php',
        'dejavusans.z',
    ];

    private string $fontDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fontDirectory = sys_get_temp_dir() . '/html2pdf_font_' . uniqid();
        mkdir($this->fontDirectory);
        $tcpdfFonts = dirname(__DIR__, 2) . '/vendor/tecnickcom/tcpdf/fonts/';
        foreach (self::FONT_FILES as $file) {
            copy($tcpdfFonts . $file, $this->fontDirectory . '/' . $file);
        }
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (self::FONT_FILES as $file) {
            unlink($this->fontDirectory . '/' . $file);
        }
        rmdir($this->fontDirectory);
    }

    public static function providerMissingStyle(): array
    {
        return [
            'italic tag'      => ['<i style="font-family: myfont">text</i>', 'myfontI'],
            'bold tag'        => ['<b style="font-family: myfont">text</b>', 'myfontB'],
            'bold and italic' => ['<b><i style="font-family: myfont">text</i></b>', 'myfontBI'],
            'class'           => ['<style>.icon { font-family: myfont; }</style><i class="icon">text</i>', 'myfontI'],
            'empty tag'       => ['<i style="font-family: myfont"></i>', 'myfontI'],
        ];
    }

    #[DataProvider('providerMissingStyle')]
    public function testMissingStyleUsesRegularFile(string $html, string $fontKey): void
    {
        $object = $this->getObject();
        $object->addFont('MyFont', '', $this->fontDirectory . '/dejavusans.php');
        $object->writeHTML('<p>' . $html . '</p>');
        $this->assertTrue($object->getTcpdf()->isLoadedFont($fontKey));
        $this->assertStringStartsWith('%PDF-', $object->output('test.pdf', 'S'));
    }

    public function testMissingStyleKeepsAddedFontWithDefaultFont(): void
    {
        $object = $this->startDocument($this->createConfig()->setDefaultFont('courier'));
        $object->addFont('myfont', '', $this->fontDirectory . '/dejavusans.php');
        $object->writeHTML('<p><i style="font-family: myfont">text</i></p>');
        $this->assertTrue($object->getTcpdf()->isLoadedFont('myfontI'));
        $this->assertStringStartsWith('%PDF-', $object->output('test.pdf', 'S'));
    }

    public function testFontAddedAfterAWrite(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text</page>');
        $object->addFont('courier', 'B');
        $object->writeHTML('<page><table><tr><td style="font-family: courier"><b>text</b></td></tr></table></page>');

        $this->assertStringContainsString('/BaseFont /Courier-Bold', $object->output('test.pdf', 'S'));
    }
}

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

namespace Spipu\Html2Pdf\Tests\Document;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Html2PdfInterface;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Security\Security;

/**
 * A document can be created while another one is not finished
 */
class TwoDocumentsTest extends TestCase
{
    private const string TABLE = '<page><table><tr><td><span class="big">word word</span></td><td>x</td></tr></table></page>';

    public function testStyleOfTheOtherDocument(): void
    {
        $alone = $this->startDocument();
        $alone->writeHTML(self::TABLE);
        $expected = $this->getCells($alone);
        $this->assertCount(4, $expected);

        $document = $this->startDocument();
        $other = (new Html2PdfFactory())->create((new Config())->setFormat('A5'));
        $other->writeHTML(self::TABLE);
        $document->writeHTML(self::TABLE);

        $this->assertSame($expected, $this->getCells($document));
    }

    /**
     * The image of a cell is loaded first when the cell is measured
     */
    public function testSecurityOfTheOtherDocument(): void
    {
        $directory = dirname(__DIR__) . '/Image/res';
        $security = new Security();
        $security->addAllowedDirectory($directory);

        $document = (new Html2PdfFactory($security))->create((new Config())->setFormat('A5'));
        $document->writeHTML(self::TABLE);

        $otherSecurity = new Security();
        $otherSecurity->addAllowedDirectory(__DIR__);
        $other = (new Html2PdfFactory($otherSecurity))->create((new Config())->setFormat('A5'));
        $other->writeHTML(self::TABLE);

        $document->writeHTML('<page><table><tr><td><img src="' . $directory . '/logo.png"></td></tr></table></page>');

        $this->assertStringContainsString('/Subtype /Image', $document->output('test.pdf', 'S'));
    }

    private function startDocument(): Html2PdfInterface
    {
        $document = (new Html2PdfFactory())->create((new Config())->setFormat('A5'));
        $document->getTcpdf()->setCompression(false);
        $document->writeHTML('<style>.big { font-size: 40px }</style>' . self::TABLE);

        return $document;
    }

    /**
     * @return string[] each text with its position
     */
    private function getCells(Html2PdfInterface $document): array
    {
        preg_match_all('/BT [\d.]+ [\d.]+ Td .*? ET/', $document->output('test.pdf', 'S'), $matches);

        return $matches[0];
    }
}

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
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Html2Pdf;

class EncodingTest extends TestCase
{
    private const string HTML = '<page footer="page"><p>café  noir : 10 € &euro;</p>'
        .'<table><tr><td style="text-transform: uppercase">été œuvre</td></tr></table><pre>là</pre></page>';

    /**
     * The PDF is the same as the one of the HTML in UTF-8
     */
    #[DataProvider('encodingProvider')]
    public function testEncoding(string $encoding): void
    {
        $expected = $this->getContent(new Html2Pdf(), self::HTML);
        $this->assertStringContainsString('[(caf', $expected);
        $object = new Html2Pdf('P', 'A4', 'fr', $encoding);

        $this->assertSame($expected, $this->getContent($object, mb_convert_encoding(self::HTML, $encoding, 'UTF-8')));
    }

    public static function encodingProvider(): array
    {
        return [
            ['UTF-8'],
            ['utf8'],
            ['ISO-8859-15'],
            ['iso-8859-15'],
            ['Windows-1252'],
            ['UTF-16'],
        ];
    }

    public function testUnknownEncoding(): void
    {
        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('The encoding [unknown] is not supported');

        new Html2Pdf('P', 'A4', 'fr', 'unknown');
    }

    /**
     * The formats that are not text encodings could create tags that were escaped
     */
    #[DataProvider('refusedEncodingProvider')]
    public function testRefusedEncoding(string $encoding): void
    {
        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('The encoding ['.$encoding.'] is not supported');

        new Html2Pdf('P', 'A4', 'fr', $encoding);
    }

    public static function refusedEncodingProvider(): array
    {
        return [
            ['7bit'],
            ['base64'],
            ['html'],
            ['HTML-ENTITIES'],
            ['Quoted-Printable'],
            ['UTF-7'],
            ['UUENCODE'],
        ];
    }

    /**
     * An invalid text must not disappear from the PDF without any error
     */
    #[DataProvider('invalidTextProvider')]
    public function testInvalidText(string $encoding, string $html, string $expected): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('The text ['.$expected.'] is not valid in UTF-8');

        $this->getContent(new Html2Pdf('P', 'A4', 'fr', $encoding), $html);
    }

    public static function invalidTextProvider(): array
    {
        return [
            'text'           => ['UTF-8', "<p>caf\xE9 noir</p>", 'caf? noir'],
            'text, utf8'     => ['utf8', "<p>caf\xE9 noir</p>", 'caf? noir'],
            'multiple lines' => ['UTF-8', "<pre>ok\ncaf\xE9</pre>", 'caf?'],
            'attribute'      => ['UTF-8', "<input type=\"text\" name=\"a\" value=\"caf\xE9 noir\">", 'caf? noir'],
        ];
    }

    /**
     * Only the displayed texts are checked
     */
    public function testInvalidComment(): void
    {
        $html = '<style>/* %s */ p {color: #FF0000}</style><!-- %s --><p>text</p>';

        $this->assertSame(
            $this->getContent(new Html2Pdf(), sprintf($html, 'a', 'a')),
            $this->getContent(new Html2Pdf(), sprintf($html, "caf\xE9", "caf\xE9"))
        );
    }

    public function testIndexTitle(): void
    {
        $contents = [];
        foreach (['UTF-8', 'ISO-8859-15'] as $encoding) {
            $object = new Html2Pdf('P', 'A4', 'fr', $encoding);
            $object->createIndex(mb_convert_encoding('Résumé', $encoding, 'UTF-8'));
            $contents[] = $this->getContent($object, '<page>text</page>');
        }

        $this->assertSame($contents[0], $contents[1]);
    }

    public function testPreview(): void
    {
        ob_start();
        (new Html2Pdf('P', 'A4', 'fr', 'ISO-8859-15'))->previewHTML("<p>caf\xE9</p>");
        $result = (string) ob_get_clean();

        $this->assertStringContainsString('charset=UTF-8', $result);
        $this->assertStringContainsString('<p>café</p>', $result);
    }

    /**
     * Get the drawing commands of all the pages
     */
    private function getContent(Html2Pdf $object, string $html): string
    {
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);
        $this->assertGreaterThan(0, preg_match_all('/stream\n(q?.*? Tf.*?)\nendstream/s', $object->output('test.pdf', 'S'), $match));

        return implode("\n", $match[1]);
    }
}

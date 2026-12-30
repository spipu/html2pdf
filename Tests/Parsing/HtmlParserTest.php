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
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Model\Node;
use Spipu\Html2Pdf\Parsing\HtmlLexer;
use Spipu\Html2Pdf\Parsing\HtmlParser;
use Spipu\Html2Pdf\Parsing\HtmlValidator;
use Spipu\Html2Pdf\Parsing\SpaceCleaner;
use Spipu\Html2Pdf\Parsing\TagParser;
use Spipu\Html2Pdf\Parsing\TextParser;

class HtmlParserTest extends TestCase
{
    /**
     * @param string[] $expected
     */
    #[DataProvider('htmlProvider')]
    public function testParse(string $html, array $expected): void
    {
        $this->assertSame($expected, $this->parse($this->createParser(), $html));
    }

    /**
     * @return array<string, array{string, string[]}>
     */
    public static function htmlProvider(): array
    {
        return [
            'empty'                       => ['', []],
            'text'                        => ["a \n b", ['"a b"']],
            'tag'                         => ['<p>a</p>', ['<p>', '"a"', '</p>']],
            'auto-closed tag'             => ['<div/>a', ['<div>', '</div>', '"a"']],
            'tag without closing tag'     => ['a<br/>b<br>c', ['"a"', '<br>', '"b"', '<br>', '"c"']],
            'lines of a pre tag'          => ["<pre>a  b\r\n\tc</pre>", ['<pre>', '"a__b"', '<br>', '"________c"', '</pre>']],
            'spaces after a pre tag'      => ['<pre>a</pre><b>b  c</b>', ['<pre>', '"a"', '</pre>', '<b>', '"b c"', '</b>']],
            'spaces after an empty code'  => ['<code/><b>b  c</b>', ['<code>', '</code>', '<b>', '"b c"', '</b>']],
        ];
    }

    public function testLinesOfTheTags(): void
    {
        $nodes = $this->createParser()->parse((new HtmlLexer())->tokenize("<p>\n<b/></p>"));

        $this->assertSame([1, 2, 2, 2], array_map(static fn (Node $node): ?int => $node->getLine(), $nodes));
    }

    public function testNothingIsKeptFromAContentInError(): void
    {
        $parser = $this->createParser();
        try {
            $this->parse($parser, '<div><pre>a</b>');
            $this->fail('The exception is not thrown');
        } catch (HtmlParsingException $exception) {
            $this->assertSame('b', $exception->getInvalidTag());
        }

        $this->assertSame(['<p>', '"a b"', '</p>'], $this->parse($parser, '<p>a  b</p>'));
    }

    /**
     * @return string[] <tag>, </tag> or "text", with the non breaking spaces replaced by _
     */
    private function parse(HtmlParser $parser, string $html): array
    {
        $result = [];
        foreach ($parser->parse((new HtmlLexer())->tokenize($html)) as $node) {
            if ($node->isText()) {
                $result[] = '"' . str_replace("\u{A0}", '_', $node->getParam('#txt')) . '"';
                continue;
            }
            $prefix = '<';
            if ($node->isClose()) {
                $prefix = '</';
            }
            $result[] = $prefix . $node->getName() . '>';
        }

        return $result;
    }

    private function createParser(): HtmlParser
    {
        $textParser = new TextParser();

        return new HtmlParser($textParser, new TagParser($textParser), new HtmlValidator(), new SpaceCleaner());
    }
}

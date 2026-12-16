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
use Spipu\Html2Pdf\Parsing\HtmlLexer;

class HtmlLexerTest extends TestCase
{
    /**
     * Test: tokenize
     *
     * $html html to test
     * $expectedTokens expected token
     */
    #[DataProvider('tokenizeProvider')]
    public function testTokenize(string $html, array $expectedTokens): void
    {
        $lexer = new HtmlLexer();
        $tokens = $lexer->tokenize($html);

        $this->assertEquals(count($expectedTokens), count($tokens));

        for ($i = 0; $i < count($tokens); $i++) {
            $this->assertEquals($expectedTokens[$i][0], $tokens[$i]->getType());
            $this->assertEquals($expectedTokens[$i][1], $tokens[$i]->getData());
            $this->assertEquals($expectedTokens[$i][2], $tokens[$i]->getLine());
        }
    }

    /**
     * provider: tokenize
     */
    public static function tokenizeProvider(): array
    {
        return [
            [
                '<p>test</p>',
                [
                    ['code', '<p>', 1],
                    ['txt', 'test', -1],
                    ['code', '</p>', 1],
                ]
            ],
            [
                "<a><!-- comment -->\n<b><c>test",
                [
                    ['code', '<a>', 1],
                    ['txt', "\n", -1],
                    ['code', '<b>', 2],
                    ['code', '<c>', 2],
                    ['txt', "test", -1],
                ]
            ]
        ];
    }
}

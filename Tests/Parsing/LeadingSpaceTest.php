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
 * The spaces at the start of a content are written only if they continue the line of the previous content
 */
class LeadingSpaceTest extends AbstractTest
{
    private const string STYLE = '<style>i { color: red; }</style>';

    /**
     * @param string[] $contents
     * @param string[] $expectedTexts
     */
    #[DataProvider('contentsProvider')]
    public function testLeadingSpace(array $contents, array $expectedTexts): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        foreach ($contents as $content) {
            $object->writeHTML($content);
        }
        $this->assertSame(1, $object->getNbPages());

        $result = $object->output('test.pdf', 'S');
        preg_match_all('/\[\((.*?)\)\] TJ/', $result, $matches);
        $this->assertSame($expectedTexts, $matches[1]);
    }

    /**
     * @return array<string, array{string[], string[]}>
     */
    public static function contentsProvider(): array
    {
        return [
            'line break'                     => [["\nHello"], ['Hello']],
            'style'                          => [[self::STYLE . "\nHello"], ['Hello']],
            'style and inline tag'           => [[self::STYLE . "\n<b>Hello</b>"], ['Hello']],
            'style and comment'              => [[self::STYLE . "\n<!-- comment -->\nHello"], ['Hello']],
            'style in a page'                => [['<page>' . self::STYLE . "\nHello</page>"], ['Hello']],
            'non breaking space'             => [['&nbsp;Hello'], [' Hello']],
            'style alone, then a text'       => [[self::STYLE . "\n", 'Hello'], ['Hello']],
            'style alone, then a page'       => [[self::STYLE . "\n", '<page>Hello</page>'], ['Hello']],
            'after a block'                  => [['<p>Hello</p>', "\nWorld"], ['Hello', 'World']],
            'after a line break tag'         => [['Hello<br>', "\nWorld"], ['Hello', 'World']],
            'after a text'                   => [['Hello', ' World'], ['Hello', ' World']],
            'after an inline tag'            => [['<b>Hello</b>', ' World'], ['Hello', ' World']],
            'after a text and a style alone' => [['Hello', self::STYLE, ' World'], ['Hello', ' World']],
        ];
    }
}

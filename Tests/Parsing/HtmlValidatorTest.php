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
use Spipu\Html2Pdf\Parsing\HtmlValidator;
use Spipu\Html2Pdf\Parsing\Node;

class HtmlValidatorTest extends TestCase
{
    /**
     * @param string[] $tags
     */
    #[DataProvider('invalidTagsProvider')]
    public function testInvalidStructure(array $tags, string $message, string $invalidTag, ?int $line): void
    {
        try {
            $this->validate(new HtmlValidator(), $tags);
            $this->fail('The exception is not thrown');
        } catch (HtmlParsingException $exception) {
            $this->assertSame($message, $exception->getMessage());
            $this->assertSame($invalidTag, $exception->getInvalidTag());
            $this->assertSame($line, $exception->getHtmlLine());
        }
    }

    /**
     * @return array<string, array{string[], string, string, int|null}>
     */
    public static function invalidTagsProvider(): array
    {
        return [
            'too many closures'  => [['b', '/b', '/i'], 'Too many tag closures found for [i]', 'i', 3],
            'wrong order'        => [['b', 'i', '/b'], 'Tags are closed in a wrong order for [b]', 'b', 3],
            'one tag not closed' => [['b', 'i', '/i'], 'The following tag has not been closed: b', 'b', null],
            'tags not closed'    => [['b', 'i'], 'The following tags have not been closed: b, i', 'b', null],
            'full page'          => [
                ['body'],
                'The tag [body] is not allowed: give only the content of the body, in page tags',
                'body',
                1,
            ],
            'wrong parent'       => [['div', 'li'], 'The tag [li] must be in a [ol] or [ul] tag', 'li', 2],
            'without parent'     => [['td'], 'The tag [td] must be in a [tr] tag', 'td', 1],
            'empty thead'        => [
                ['table', 'thead', '/thead', '/table'],
                'The tag [thead] must contain at least one tag [tr]',
                'thead',
                3,
            ],
            'empty tfoot'        => [
                ['table', 'thead', 'tr', '/tr', '/thead', 'tfoot', '/tfoot', '/table'],
                'The tag [tfoot] must contain at least one tag [tr]',
                'tfoot',
                7,
            ],
        ];
    }

    public function testValidStructure(): void
    {
        $validator = new HtmlValidator();
        $this->validate($validator, ['br', 'table', 'thead', 'tr', 'td', 'img', '/img', '/td', '/tr', '/thead', '/table']);

        $this->assertTrue($validator->mustBeClosed(new Node('table', [], false)));
        $this->assertFalse($validator->mustBeClosed(new Node('br', [], false)));
    }

    public function testStartForgetsTheOpenedTags(): void
    {
        $validator = new HtmlValidator();
        $validator->openTag(new Node('div', [], false));

        $this->validate($validator, ['b', '/b']);
        $this->expectException(HtmlParsingException::class);
        $validator->closeTag(new Node('div', [], true));
    }

    /**
     * @param HtmlValidator $validator
     * @param string[] $tags one tag on each line
     */
    private function validate(HtmlValidator $validator, array $tags): void
    {
        $validator->start();
        $nodes = [];
        foreach ($tags as $index => $tag) {
            $node = new Node(ltrim($tag, '/'), [], str_starts_with($tag, '/'));
            $node->setLine($index + 1);
            $nodes[] = $node;
            if ($node->isClose()) {
                $validator->closeTag($node);
                continue;
            }
            $validator->openTag($node);
        }
        $validator->finish($nodes);
    }
}

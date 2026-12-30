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
use Spipu\Html2Pdf\Parsing\HtmlContent;
use Spipu\Html2Pdf\Parsing\Node;

class HtmlContentTest extends TestCase
{
    public function testGetLevel(): void
    {
        $nodes = $this->getNodes();
        $content = new HtmlContent();
        $content->nodes = $nodes;

        $this->assertSame([$nodes[1], $nodes[2], $nodes[3]], $content->getLevel(0));
        $this->assertSame([$nodes[2]], $content->getLevel(1));
        $this->assertSame([$nodes[2]], $content->getLevel(2));
        $this->assertSame([], $content->getLevel(6));
    }

    public function testMoveToClosingTag(): void
    {
        $content = new HtmlContent();
        $content->nodes = $this->getNodes();

        $content->moveToClosingTag();

        $this->assertSame(4, $content->position);
    }

    /**
     * @param string[] $nodes
     * @param string[] $expected
     */
    #[DataProvider('gluedCodesProvider')]
    public function testGetGluedNodes(array $nodes, array $expected): void
    {
        $content = new HtmlContent();
        $content->nodes = array_map([$this, 'createNode'], ['C', ...$nodes]);

        $result = $content->getGluedNodes(0);

        $this->assertSame(
            $expected,
            array_map(static fn (Node $node): string => $node->getParam('#txt') ?? '<'.$node->getName().'>', $result)
        );
        foreach ($result as $node) {
            $this->assertSame($node->isText(), $node->getParam('#glued', false));
        }
        foreach ($content->nodes as $node) {
            $this->assertNull($node->getParam('#glued'));
        }
    }

    /**
     * @return array<string, array{string[], string[]}>
     */
    public static function gluedCodesProvider(): array
    {
        return [
            'nothing'                => [[], []],
            'text in a tag'          => [['<sub>', '2', '<sub>'], ['<sub>', '2', '<sub>']],
            'texts in several tags'  => [['<sub>', '2', '<sub>', 'SO', '<sub>', '4'], ['<sub>', '2', '<sub>', 'SO', '<sub>', '4']],
            'text cut on its space'  => [['<b>', 'a b', '<b>', 'c'], ['<b>', 'a']],
            'space before the text'  => [['<b>', ' a'], []],
            'space after a text'     => [['<b>', 'a', '<b>', ' b'], ['<b>', 'a', '<b>']],
            'tag without text'       => [['<b>', '<b>'], []],
            'block tag'              => [['<div>', 'a'], []],
            'block tag after a text' => [['<b>', 'a', '<br>', 'b'], ['<b>', 'a']],
        ];
    }

    /**
     * @return Node[] <div><div>text</div></div><br>
     */
    private function getNodes(): array
    {
        return [
            new Node('div', [], false),
            new Node('div', [], false),
            new Node(Node::TEXT, ['#txt' => 'text'], false),
            new Node('div', [], true),
            new Node('div', [], true),
            new Node('br', [], false),
        ];
    }

    private function createNode(string $value): Node
    {
        if (str_starts_with($value, '<')) {
            return new Node(trim($value, '<>'), [], false);
        }

        return new Node(Node::TEXT, ['#txt' => $value], false);
    }
}

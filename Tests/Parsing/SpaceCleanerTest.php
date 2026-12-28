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
use Spipu\Html2Pdf\Parsing\Node;
use Spipu\Html2Pdf\Parsing\SpaceCleaner;

class SpaceCleanerTest extends TestCase
{
    /**
     * @param string[] $nodes
     * @param string[] $expected
     */
    #[DataProvider('nodesProvider')]
    public function testClean(array $nodes, array $expected): void
    {
        $result = (new SpaceCleaner())->clean(array_map([$this, 'createNode'], $nodes));

        $this->assertSame(
            $expected,
            array_map([$this, 'getValue'], $result)
        );
    }

    /**
     * @return array<string, array{string[], string[]}>
     */
    public static function nodesProvider(): array
    {
        return [
            'nothing'                       => [[], []],
            'start of the content'          => [[' a '], ['a ']],
            'after a line break'            => [['<br>', ' a '], ['<br>', 'a ']],
            'after an inline tag'           => [['a', '<b>', ' b '], ['a', '<b>', ' b ']],
            'inline tag at the start'       => [['<b>', ' a '], ['<b>', 'a ']],
            'inline tags after a br'        => [['a', '<br>', ' ', '<i>', ' ', '<b>', ' b'], ['a', '<br>', '<i>', '<b>', 'b']],
            'link after a br'               => [['<br>', ' ', '<a>', ' a', '</a>', ' b'], ['<br>', '<a>', 'a', '</a>', ' b']],
            'image after an inline tag'     => [['<br>', '<b>', ' ', '<img>', ' a'], ['<br>', '<b>', '<img>', ' a']],
            'around a blockquote and a pre' => [
                ['a ', '<blockquote>', ' b ', '<pre>', ' c'],
                ['a', '<blockquote>', 'b', '<pre>', 'c'],
            ],
            'around a block'                => [['a ', '<div>', ' b ', '<div>', ' c'], ['a', '<div>', 'b', '<div>', 'c']],
            'around an image'               => [['a ', '<img>', ' b'], ['a ', '<img>', ' b']],
            'space before an inline tag'    => [['a ', '<b>', 'b', '</b>'], ['a ', '<b>', 'b', '</b>']],
            'spaces around an inline tag'   => [['a ', '<b>', ' b ', '</b>', ' c'], ['a ', '<b>', 'b ', '</b>', 'c']],
            'spaces between inline tags'    => [['a ', '<b>', ' ', '<i>', ' b'], ['a ', '<b>', '<i>', 'b']],
            'space alone before a tag'      => [['<img>', ' ', '<b>', 'b'], ['<img>', ' ', '<b>', 'b']],
            'inline tags before a br'       => [['a', '<b>', ' b ', '</b>', ' ', '<br>'], ['a', '<b>', ' b', '</b>', '<br>']],
            'only a space before a br'      => [['<img>', '<b>', ' ', '</b>', '<br>'], ['<img>', '<b>', '</b>', '<br>']],
            'image between two spaces'      => [['a ', '<b>', '<img>', ' b ', '<div>'], ['a ', '<b>', '<img>', ' b', '<div>']],
            'spaces around a bookmark'      => [['a ', '<bookmark>', '</bookmark>', ' b'], ['a ', '<bookmark>', '</bookmark>', 'b']],
            'bookmark after a br'           => [['<br>', '<bookmark>', '</bookmark>', ' a'], ['<br>', '<bookmark>', '</bookmark>', 'a']],
            'spaces around a nobreak'       => [['a ', '<nobreak>', ' b ', '</nobreak>', ' c'], ['a ', '<nobreak>', 'b ', '</nobreak>', 'c']],
            'text with only spaces'         => [['<div>', ' ', '<div>'], ['<div>', '<div>']],
        ];
    }

    private function getValue(Node $node): string
    {
        if ($node->isText()) {
            return $node->getParam('#txt');
        }

        return ($node->isClose() ? '</' : '<') . $node->getName() . '>';
    }

    private function createNode(string $value): Node
    {
        if (str_starts_with($value, '<')) {
            return new Node(trim($value, '</>'), [], str_starts_with($value, '</'));
        }

        return new Node(Node::TEXT, ['#txt' => $value], false);
    }
}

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
     * @param string|null $previous
     * @param string[] $expected
     */
    #[DataProvider('nodesProvider')]
    public function testClean(array $nodes, ?string $previous, array $expected): void
    {
        $previousNode = null;
        if ($previous !== null) {
            $previousNode = $this->createNode($previous);
        }

        $result = (new SpaceCleaner())->clean(array_map([$this, 'createNode'], $nodes), $previousNode);

        $this->assertSame(
            $expected,
            array_map(static fn (Node $node): string => $node->getParam('#txt') ?? '<'.$node->getName().'>', $result)
        );
    }

    /**
     * @return array<string, array{string[], string|null, string[]}>
     */
    public static function nodesProvider(): array
    {
        return [
            'nothing'                       => [[], null, []],
            'start of the document'         => [[' a '], null, ['a ']],
            'after a text'                  => [[' a '], 'text', [' a ']],
            'after a line break'            => [[' a '], '<br>', ['a ']],
            'after an inline tag'           => [[' a '], '<b>', [' a ']],
            'around a block'                => [['a ', '<div>', ' b ', '<div>', ' c'], null, ['a', '<div>', 'b', '<div>', 'c']],
            'around an image'               => [['a ', '<img>', ' b'], null, ['a ', '<img>', ' b']],
            'space moved in an inline tag'  => [['a ', '<b>', 'b', '<b>'], null, ['a', '<b>', ' b', '<b>']],
            'space moved to the next text'  => [['a ', '<b>', '<i>', ' b'], null, ['a', '<b>', '<i>', ' b']],
            'space moved without next text' => [['a ', '<b>', '<b>'], null, ['a', '<b>', '<b>']],
            'space alone before a tag'      => [[' ', '<b>', 'b'], 'text', ['<b>', ' b']],
            'text with only spaces'         => [['<div>', ' ', '<div>'], null, ['<div>', '<div>']],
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

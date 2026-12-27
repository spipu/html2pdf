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

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\Html;
use Spipu\Html2Pdf\Parsing\Node;

class HtmlTest extends TestCase
{
    public function testLastNodeIsKeptAfterAnEmptyContent(): void
    {
        $html = new Html();
        $this->assertNull($html->getLastNode());

        $nodes = $this->getNodes();
        $html->setContent($nodes);
        $this->assertSame($nodes, $html->code);
        $this->assertSame($nodes[5], $html->getLastNode());

        $html->setContent([]);
        $this->assertSame([], $html->code);
        $this->assertSame($nodes[5], $html->getLastNode());
    }

    public function testGetLevel(): void
    {
        $nodes = $this->getNodes();
        $html = new Html();
        $html->setContent($nodes);

        $this->assertSame([$nodes[1], $nodes[2], $nodes[3]], $html->getLevel(0));
        $this->assertSame([$nodes[2]], $html->getLevel(1));
        $this->assertSame([$nodes[2]], $html->getLevel(2));
        $this->assertSame([], $html->getLevel(6));
    }

    public function testMoveToClosingTag(): void
    {
        $html = new Html();
        $html->setContent($this->getNodes());

        $html->moveToClosingTag();

        $this->assertSame(4, $html->position);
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
}

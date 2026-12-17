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

namespace Spipu\Html2Pdf\Tests\Tag;

use Spipu\Html2Pdf\Tests\AbstractTest;

class LinkTest extends AbstractTest
{
    public function testUrl(): void
    {
        $result = $this->getPdf('<a href="http://html2pdf.test/?a=1&amp;b=2">link</a> text');

        $this->assertSame(1, substr_count($result, '/URI (http://html2pdf.test/?a=1&b=2)'));
    }

    /**
     * The link is before its anchor, and they are in contents that are measured
     */
    public function testAnchor(): void
    {
        $result = $this->getPdf(
            '<page><table><tr><td><a href="#target">link</a></td></tr></table></page><page><div><a name="target">a</a></div></page>'
        );

        // the pages are the objects given to /Kids
        $this->assertSame(1, preg_match('/\/Kids \[ (\d+) 0 R (\d+) 0 R \]/', $result, $pages));
        $this->assertSame(1, substr_count($result, '/Dest ['.$pages[2].' 0 R'));
    }

    public function testAnchorInInternalLink(): void
    {
        $result = $this->getPdf('<a href="#target">one<a name="other">two</a></a><br><a name="target">target</a>');

        // a link on each word
        $this->assertSame(2, substr_count($result, '/Dest ['));
    }

    /**
     * An internal link is a destination in the document, whatever the characters of the anchor are.
     * Given to TCPDF as a name, a # would give a PDF with a syntax error
     */
    public function testAnchorWithAHash(): void
    {
        $result = $this->getPdf('<a href="#a#b">link</a> <a name="a#b">anchor</a>');

        $this->assertSame(1, substr_count($result, '/Dest ['));
        $this->assertStringNotContainsString('/GoTo', $result);
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $object->output('test.pdf', 'S');
    }
}

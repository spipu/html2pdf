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

namespace Spipu\Html2Pdf\Tests\Document;

use LogicException;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Tag\AbstractRendererTag;
use Spipu\Html2Pdf\Tests\AbstractTest;

class TagProcessorTest extends AbstractTest
{
    /**
     * A custom tag can use the renderers, also when its content is measured
     */
    public function testCustomTag(): void
    {
        $tag = new class extends AbstractRendererTag {
            public function getName(): string
            {
                return 'section';
            }

            public function open(array $properties): bool
            {
                return $this->renderers->getBlock()->open($properties);
            }

            public function close(array $properties): bool
            {
                return $this->renderers->getBlock()->close();
            }
        };

        $html = '<table><tr><td><%1$s style="width:50mm">a<%1$s style="border:solid 1mm #FF0000">b</%1$s></%1$s></td></tr></table>';

        $object = $this->startDocument(null, null, [$this->getExtension([$tag])]);
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML(sprintf($html, 'section'));
        $result = $object->output('test.pdf', 'S');

        $this->setUp();
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML(sprintf($html, 'div'));

        $this->assertSame($this->getContent($object->output('test.pdf', 'S')), $this->getContent($result));
    }

    /**
     * The content of the block is measured by a sub document, with the same tag in it
     */
    public function testTagThatContainsItself(): void
    {
        $tag = new class extends AbstractRendererTag {
            public function getName(): string
            {
                return 'section';
            }

            public function open(array $properties): bool
            {
                $pdf = $this->pdf;
                $renderers = $this->renderers;
                $parsingCss = $this->parsingCss;
                $result = $this->renderers->getBlock()->open($properties);

                if (($pdf !== $this->pdf) || ($renderers !== $this->renderers) || ($parsingCss !== $this->parsingCss)) {
                    throw new LogicException('The tag is now on another document');
                }

                return $result;
            }

            public function close(array $properties): bool
            {
                return $this->renderers->getBlock()->close();
            }
        };

        $object = $this->startDocument(null, null, [$this->getExtension([$tag])]);
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><section>one<section>two<section>three</section></section></section></page>');

        $this->assertStringContainsString('[(three)]', $object->output('test.pdf', 'S'));
    }

    public function testInvalidTag(): void
    {
        $object = $this->startDocument(null, null, [$this->getExtension(['section'])]);

        $this->expectException(Html2PdfException::class);
        $object->writeHTML('<div>a</div>');
    }

    private function getExtension(array $tags): ExtensionInterface
    {
        $extension = $this->createStub(ExtensionInterface::class);
        $extension->method('getName')->willReturn('test');
        $extension->method('getTags')->willReturn($tags);

        return $extension;
    }

    /**
     * Get the drawing commands of the page, without the random ids of the document
     */
    private function getContent(string $pdf): string
    {
        $this->assertSame(1, preg_match('/stream\n(.*?)\nendstream/s', $pdf, $match));

        return $match[1];
    }
}

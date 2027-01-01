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

namespace Spipu\Html2Pdf\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\SecurityException;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Html2PdfInterface;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Tag\AbstractTag;
use WeakReference;

/**
 * A factory can be shared by several documents
 */
class Html2PdfFactoryTest extends TestCase
{
    public function testDefaultConfig(): void
    {
        $pdf = (new Html2PdfFactory())->create()->getTcpdf();

        $this->assertEqualsWithDelta([210., 297.], [$pdf->getW(), $pdf->getH()], 0.01);
        $this->assertSame([5., 5., 5., 8.], [$pdf->getlMargin(), $pdf->gettMargin(), $pdf->getrMargin(), $pdf->getbMargin()]);
    }

    public function testConfigIsCopied(): void
    {
        $config = (new Config())->setImageRequired(false);
        $document = (new Html2PdfFactory())->create($config);
        $config->setImageRequired(true);

        $document->writeHTML('<page><img src="/missing.png"></page>');

        $this->assertStringStartsWith('%PDF-', $document->output('test.pdf', 'S'));
    }

    public function testDocumentsDoNotShareTheirContent(): void
    {
        $factory = new Html2PdfFactory();
        $first = $factory->create();
        $second = $factory->create();

        $first->getMarker()->addMarker('name', 'one');
        $first->writeHTML('<style>p {font-size: 30mm}</style><page><p>[[name]]</p></page><page>next</page>');
        $second->writeHTML('<page><p>[[name]]</p></page>');

        $this->assertSame([2, 1], [$first->getNbPages(), $second->getNbPages()]);

        $content = $this->getContent($second);
        $this->assertStringContainsString('[[name]]', $content);
        $this->assertStringNotContainsString('/F1 85.', $content);
    }

    public function testSecurityIsUsedByAllTheDocuments(): void
    {
        $security = new Security();
        $security->disableLocalFiles();
        $factory = new Html2PdfFactory($security);
        $factory->create();

        $this->expectException(SecurityException::class);
        $factory->create()->writeHTML('<page><img src="/image.png"></page>');
    }

    public function testExtensionsAreUsedByAllTheDocuments(): void
    {
        // an iterable, like the tagged services of Symfony
        $extensions = (function (): iterable {
            yield $this->createExtension(new class extends AbstractTag {
                public function getName(): string
                {
                    return 'nothing';
                }

                public function open(array $properties): bool
                {
                    return true;
                }

                public function close(array $properties): bool
                {
                    return true;
                }
            });
        })();

        $factory = new Html2PdfFactory(null, $extensions);
        foreach ([1, 2] as $number) {
            $document = $factory->create();
            $document->writeHTML('<page><nothing>text'.$number.'</nothing></page>');
            $this->assertStringContainsString('text'.$number, $this->getContent($document));
        }
    }

    public function testAddExtension(): void
    {
        $tag = new class extends AbstractTag {
            public function getName(): string
            {
                return 'nothing';
            }

            public function open(array $properties): bool
            {
                return true;
            }

            public function close(array $properties): bool
            {
                return true;
            }
        };

        $factory = new Html2PdfFactory();
        $before = $factory->create();
        $this->assertSame($factory, $factory->addExtension($this->createExtension($tag)));

        $document = $factory->create();
        $document->writeHTML('<page><nothing>text</nothing></page>');
        $this->assertStringContainsString('[(text)]', $this->getContent($document));

        $this->expectException(HtmlParsingException::class);
        $before->writeHTML('<page><nothing>text</nothing></page>');
    }

    public function testGetSecurityService(): void
    {
        $security = new Security();
        $this->assertSame($security, (new Html2PdfFactory($security))->getSecurityService());

        $factory = new Html2PdfFactory();
        $defaultSecurity = $factory->getSecurityService();
        $this->assertInstanceOf(Security::class, $defaultSecurity);
        $defaultSecurity->disableLocalFiles();

        $this->expectException(SecurityException::class);
        $factory->create()->writeHTML('<page><img src="/image.png"></page>');
    }

    public function testDebug(): void
    {
        $debug = $this->createMock(DebugInterface::class);
        $debug->expects($this->exactly(2))->method('start');
        $debug->expects($this->exactly(2))->method('stop');

        $factory = new Html2PdfFactory(null, [], $debug);
        foreach ([1, 2] as $number) {
            $document = $factory->create();
            $document->writeHTML('<page>text'.$number.'</page>');
            $this->assertSame('', $document->output('test.pdf', 'S'));
        }
    }

    /**
     * The factory can live as long as an application: it must not keep the PDF of a document that is not used any more
     */
    #[DataProvider('releaseProvider')]
    public function testDocumentIsReleased(string $html, bool $isKept): void
    {
        $factory = new Html2PdfFactory();
        $document = $factory->create();
        $pdf = WeakReference::create($document->getTcpdf());

        try {
            $document->writeHTML('<page><table><tr><td>text</td></tr></table>'.$html.'</page>');
            $document->output('test.pdf', 'S');
        } catch (HtmlParsingException $exception) {
            unset($exception);
        }
        if (!$isKept) {
            unset($document);
        }

        $this->assertNull($pdf->get());
    }

    public static function releaseProvider(): array
    {
        return [
            'output, document kept'  => ['', true],
            'output, document unset' => ['', false],
            'error, document unset'  => ['<unknown></unknown>', false],
        ];
    }

    #[DataProvider('closedProvider')]
    public function testDocumentIsClosedByItsOutput(string $method, array $parameters): void
    {
        $document = (new Html2PdfFactory())->create();
        $document->writeHTML('<page>text</page>');
        $document->output('test.pdf', 'S');

        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('The document is closed');
        $document->$method(...$parameters);
    }

    public static function closedProvider(): array
    {
        return [
            ['getMarker', []],
            ['addFont', ['courier']],
            ['getTcpdf', []],
            ['writeHTML', ['<page>text</page>']],
            ['createIndex', []],
            ['getNbPages', []],
            ['output', ['test.pdf', 'S']],
        ];
    }

    /**
     * TCPDF empties the document before throwing its own errors: the document must still be usable
     */
    #[DataProvider('tcpdfErrorProvider')]
    public function testDocumentIsUsableAfterATcpdfError(string $method, array $parameters, string $message): void
    {
        $document = (new Html2PdfFactory())->create();
        $document->getTcpdf()->setCompression(false);
        $document->writeHTML('<page>first</page>');
        try {
            @$document->$method(...$parameters);
            $this->fail('An exception must be thrown');
        } catch (Html2PdfException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
        }

        $this->assertStringContainsString('[(first)]', $document->output('test.pdf', 'S'));
    }

    public static function tcpdfErrorProvider(): array
    {
        return [
            'file that can not be saved' => ['output', ['/missing_folder/test.pdf', 'F'], 'TCPDF ERROR: Unable to create output file'],
            'unknown font in the HTML'   => ['writeHTML', ['<page><p style="font-family: nofont">a</p></page>'], 'font definition file: nofont'],
            'unknown added font'         => ['addFont', ['nofont', '', '/missing_folder/nofont.php'], 'font definition file: nofont'],
        ];
    }

    /**
     * After a refused output, the document can still be sent
     */
    public function testDocumentIsNotClosedByAWrongOutput(): void
    {
        $document = (new Html2PdfFactory())->create();
        $document->writeHTML('<page>text</page>');
        try {
            $document->output('test.txt');
            $this->fail('The name must be refused');
        } catch (Html2PdfException $exception) {
            $this->assertStringContainsString('is not a PDF name', $exception->getMessage());
        }

        $this->assertStringStartsWith('%PDF-', $document->output('test.pdf', 'S'));
    }

    private function createExtension(AbstractTag $tag): ExtensionInterface
    {
        $extension = $this->createStub(ExtensionInterface::class);
        $extension->method('getName')->willReturn('test');
        $extension->method('getTags')->willReturn([$tag]);

        return $extension;
    }

    private function getContent(Html2PdfInterface $document): string
    {
        $document->getTcpdf()->setCompression(false);

        return $document->output('test.pdf', 'S');
    }
}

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

namespace Spipu\Html2Pdf\Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Remote images and stylesheets: loaded by html2pdf itself, redirections refused, ports checked
 */
class RemoteResourceTest extends AbstractTest
{
    private static LocalHttpServer $server;

    public static function setUpBeforeClass(): void
    {
        self::$server = new LocalHttpServer();
        self::$server->start();
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
    }

    protected function setUp(): void
    {
        $this->startDocument(null, $this->createSecurity());
    }

    private function createSecurity(): Security
    {
        $security = new Security();
        $security->addAllowedHost(self::$server->getHost(), [self::$server->getPort()]);

        return $security;
    }

    public function testRemoteImage(): void
    {
        $html = '<img src="' . self::$server->getUrl('/logo.png') . '">';
        $this->html2pdf->writeHTML($html . $html);
        $result = $this->html2pdf->output('test.pdf', 'S');

        $this->assertStringContainsString('/Subtype /Image', $result);
    }

    public function testRemoteImageEmbeddedOnce(): void
    {
        $url = self::$server->getUrl('/logo.png');

        $this->html2pdf->writeHTML('<img src="' . $url . '">');
        $once = substr_count($this->html2pdf->output('test.pdf', 'S'), '/Subtype /Image');

        $this->setUp();
        $this->html2pdf->writeHTML('<img src="' . $url . '"><img src="' . $url . '">');
        $twice = substr_count($this->html2pdf->output('test.pdf', 'S'), '/Subtype /Image');

        $this->assertSame($once, $twice);
    }

    public function testRemoteImageLoadedOnceWithTheSubObjects(): void
    {
        $url = self::$server->getUrl('/logo.png');
        self::$server->resetRequests();

        // a table is measured by sub documents before being drawn by the main document
        $this->html2pdf->writeHTML(
            '<table><tr><td><img src="' . $url . '"></td><td><img src="' . $url . '"></td></tr></table>'
            . '<div style="background-image: url(' . $url . ')">Hello</div>'
        );
        $this->html2pdf->output('test.pdf', 'S');

        $this->assertSame(1, self::$server->countRequests('/logo.png'));
    }

    public function testFailedDocumentDoesNotGiveItsSecurityToTheNextOne(): void
    {
        // first document: allows the test server, then fails after a table
        try {
            $this->html2pdf->writeHTML(
                '<table><tr><td><img src="' . self::$server->getUrl('/logo.png') . '"></td></tr></table>'
                . '<img src="' . __DIR__ . '/res/missing.png">'
            );
            $this->fail('The first document must fail');
        } catch (ImageException $e) {
            $this->assertStringContainsString('missing.png', $e->getMessage());
        }

        // next document: allows no host, its tables must not be measured with the previous security service
        self::$server->resetRequests();
        $next = (new Html2PdfFactory())->create();
        try {
            $next->writeHTML('<table><tr><td><img src="' . self::$server->getUrl('/logo.png?next') . '"></td></tr></table>');
            $this->fail('The image of the next document must be refused');
        } catch (HtmlParsingException $e) {
            $this->assertStringContainsString('Unauthorized path host', $e->getMessage());
        }

        $this->assertSame(0, self::$server->countRequests('/logo.png'));
    }

    public function testImageRedirectionIsRefused(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized redirection');

        $this->html2pdf->writeHTML('<img src="' . self::$server->getUrl('/redirect') . '">');
    }

    public function testBackgroundRedirectionIsRefused(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized redirection');

        $this->html2pdf->writeHTML(
            '<div style="background-image: url(' . self::$server->getUrl('/redirect') . ')">Hello</div>'
        );
    }

    public function testStylesheetRedirectionIsRefused(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized redirection');

        $this->html2pdf->writeHTML(
            '<link type="text/css" rel="stylesheet" href="' . self::$server->getUrl('/redirect') . '"><div>Hello</div>'
        );
    }

    public function testRemoteStylesheet(): void
    {
        $this->html2pdf->getTcpdf()->setCompression(false);
        $this->html2pdf->writeHTML(
            '<link type="text/css" rel="stylesheet" href="' . self::$server->getUrl('/style.css') . '"><div>Hello</div>'
        );
        $result = $this->html2pdf->output('test.pdf', 'S');

        // the red color of the stylesheet is used for the text
        $this->assertStringContainsString('1.000000 0.000000 0.000000 rg', $result);
    }

    /**
     * The address of the image is relative to the stylesheet
     */
    public function testImageOfARemoteStylesheet(): void
    {
        self::$server->resetRequests();
        $this->html2pdf->writeHTML(
            '<link rel="stylesheet" href="' . self::$server->getUrl('/css/images.css') . '"><div style="width: 20mm; height: 20mm">Hello</div>'
        );

        $this->assertStringContainsString('/Subtype /Image', $this->html2pdf->output('test.pdf', 'S'));
        $this->assertSame(1, self::$server->countRequests('/logo.png'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function missingRemoteFileProvider(): array
    {
        return [
            'image'            => ['<img src="%s">'],
            'background image' => ['<div style="background-image: url(%s)">Hello</div>'],
            'page background'  => ['<page backimg="%s">Hello</page>'],
            'stylesheet'       => ['<link type="text/css" rel="stylesheet" href="%s"><div>Hello</div>'],
        ];
    }

    #[DataProvider('missingRemoteFileProvider')]
    public function testMissingRemoteFile(string $html): void
    {
        $url = self::$server->getUrl('/missing.png');

        try {
            $this->html2pdf->writeHTML(sprintf($html, $url));
            $this->fail('A missing remote file must raise an exception');
        } catch (RemoteFileException $exception) {
            $this->assertSame('Unable to load the remote file [' . $url . ']: HTTP status 404', $exception->getMessage());
            $this->assertSame($url, $exception->getUrl());
        }
    }

    /**
     * The images that can not be loaded are tolerated: gray area for an image, nothing for a background image,
     * also for the background image of a page
     */
    public function testMissingRemoteImageNotTested(): void
    {
        $url = self::$server->getUrl('/missing.png');
        self::$server->resetRequests();

        $this->startDocument($this->createConfig()->setImageRequired(false), $this->createSecurity());
        $this->html2pdf->getTcpdf()->setCompression(false);
        $this->html2pdf->writeHTML(
            '<page backimg="' . $url . '">'
            . '<table><tr><td><img src="' . $url . '"></td></tr></table>'
            . '<div style="background-image: url(' . $url . ')">Hello</div>'
            . '</page>'
        );
        $result = $this->html2pdf->output('test.pdf', 'S');

        $this->assertStringContainsString('0.941176 0.862745 0.862745 rg', $result);
        $this->assertStringNotContainsString('/Subtype /Image', $result);
        $this->assertSame(1, self::$server->countRequests('/missing.png'));
    }

    public function testMissingRemoteImageReplacedByTheFallbackImage(): void
    {
        $config = $this->createConfig()->setImageRequired(false)->setFallbackImage(dirname(__DIR__) . '/Image/res/logo.png');
        $this->startDocument($config, $this->createSecurity());
        $this->html2pdf->writeHTML('<img src="' . self::$server->getUrl('/missing.png') . '">');
        $result = $this->html2pdf->output('test.pdf', 'S');

        $this->assertStringContainsString('/Subtype /Image', $result);
    }

    public function testMissingRemoteFallbackImage(): void
    {
        $this->expectException(RemoteFileException::class);
        $this->expectExceptionMessage('Unable to load the remote file [' . self::$server->getUrl('/missing.png') . ']');

        $config = $this->createConfig()->setImageRequired(false)->setFallbackImage(self::$server->getUrl('/missing.png'));
        $this->startDocument($config, $this->createSecurity());
        $this->html2pdf->writeHTML('<img src="' . __DIR__ . '/res/missing.png">');
    }

    /**
     * The security checks are never tolerated, even if the existence of the images is not tested
     */
    public function testRedirectionIsRefusedWhenTheImagesAreNotTested(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized redirection');

        $this->startDocument($this->createConfig()->setImageRequired(false), $this->createSecurity());
        $this->html2pdf->writeHTML('<img src="' . self::$server->getUrl('/redirect') . '">');
    }

    public function testPortNotAllowed(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path port');

        $security = new Security();
        $security->addAllowedHost(self::$server->getHost());
        $this->startDocument(null, $security);
        $this->html2pdf->writeHTML('<img src="' . self::$server->getUrl('/logo.png') . '">');
    }
}

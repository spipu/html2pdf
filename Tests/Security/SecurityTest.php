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

namespace Spipu\Html2Pdf\Tests\Security;

use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Security service test
 */
class SecurityTest extends AbstractTest
{
    public function testOk(): void
    {
        $security = new Security();
        $security->addAllowedHost('www.html2pdf.fr');
        $security->checkValidPath('https://www.html2pdf.fr/img/_langue/en/logo.gif');
        $this->assertTrue(true);
    }

    public function testBadScheme(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path scheme');

        $security = new Security();
        $security->checkValidPath('phar://test.com/php.phar');
    }

    public function testBadHost(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path host');

        $security = new Security();
        $security->checkValidPath('https://www.html2pdf.fr/img/_langue/en/logo.gif');
    }

    public function testDefaultPorts(): void
    {
        $security = new Security();
        $security->addAllowedHost('www.html2pdf.fr');
        $security->checkValidPath('http://www.html2pdf.fr/logo.gif');
        $security->checkValidPath('https://www.html2pdf.fr/logo.gif');
        $security->checkValidPath('http://www.html2pdf.fr:443/logo.gif');
        $security->checkValidPath('HTTPS://WWW.HTML2PDF.FR:80/logo.gif');
        $this->assertTrue(true);
    }

    public function testPortNotAllowedByDefault(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path port on https://www.html2pdf.fr:8443/logo.gif');

        $security = new Security();
        $security->addAllowedHost('www.html2pdf.fr');
        $security->checkValidPath('https://www.html2pdf.fr:8443/logo.gif');
    }

    public function testSpecificPorts(): void
    {
        $security = new Security();
        $security->addAllowedHost('intranet', [8080]);
        $security->checkValidPath('http://intranet:8080/logo.gif');

        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path port');
        $security->checkValidPath('http://intranet/logo.gif');
    }

    public function testPortsReplaced(): void
    {
        $security = new Security();
        $security->addAllowedHost('intranet', [8080]);
        $security->addAllowedHost('intranet', [8081]);
        $security->checkValidPath('http://intranet:8081/logo.gif');

        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path port');
        $security->checkValidPath('http://intranet:8080/logo.gif');
    }

    public function testInvalidPort(): void
    {
        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('Invalid port for the allowed host intranet');

        $security = new Security();
        $security->addAllowedHost('intranet', [0]);
    }

    public function testPortGivenAsString(): void
    {
        $this->expectException(Html2PdfException::class);

        $security = new Security();
        $security->addAllowedHost('intranet', ['8080']);
    }

    public function testLocalFileHasNoPort(): void
    {
        $security = new Security();
        $security->checkValidPath('/var/www/logo.gif');
        $security->checkValidPath('file:///var/www/logo.gif');
        $this->assertTrue(true);
    }

    public function testDisableCheckAllowedHosts(): void
    {
        $security = new Security();
        $security->disableCheckAllowedHosts();
        $security->checkValidPath('http://intranet:6379/');
        $this->assertTrue(true);
    }
}

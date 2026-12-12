<?php

namespace Spipu\Html2Pdf\Tests;

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Tag\AbstractTag;

/**
 * Class Html2PdfTest
 */
class Html2PdfTest extends AbstractTest
{
    public function testExtensionTag(): void
    {
        $tag = new testTag();

        $extension = $this->createStub('Spipu\Html2Pdf\Extension\ExtensionInterface');
        $extension->method('getName')->willReturn('test');
        $extension->method('getTags')->willReturn(array($tag));

        $object = $this->getObject();

        $object->addExtension($extension);
        $object->writeHTML('<div><test_tag>Hello</test_tag></div>');

        $this->assertTrue(true);
    }

    public function testSecurityGoodImg(): void
    {
        $object = $this->getObject();
        $object->getSecurityService()->addAllowedHost('www.spipu.net');
        $object->setTestIsImage(false);
        $object->writeHTML('<div><img src="https://www.spipu.net/res/logo_spipu.gif" alt="" /></div>');
        $object->writeHTML('<div><img src="/temp/test.jpg" alt="" /></div>');
        $object->writeHTML('<div><img src="c:/temp/test.jpg" alt="" /></div>');

        // Ensures we assert something
        $this->assertTrue(true);
    }

    public function testSecurityGoodBackground(): void
    {
        $object = $this->getObject();
        $object->getSecurityService()->addAllowedHost('www.spipu.net');
        $object->setTestIsImage(false);
        $object->writeHTML('<div><div style="background-image: url(https://www.spipu.net/res/logo_spipu.gif)" /></div>');
        $object->writeHTML('<div><div style="background-image: url(/temp/test.jpg)" /></div>');
        $object->writeHTML('<div><div style="background-image: url(c:/temp/test.jpg)" /></div>');

        // Ensures we assert something
        $this->assertTrue(true);
    }

    public function testSecurityKoImg(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path scheme');
        $object = $this->getObject();
        $object->writeHTML('<div><img src="phar://test.com/php.phar" alt="" /></div>');
    }

    public function testSecurityKoBackground(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path scheme');
        $object = $this->getObject();
        $object->writeHTML('<div><div style="background-image: url(phar://test.com/php.phar)" /></div>');
    }

    public function testCertificateWithNullByteIsIgnored(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<cert src="/tmp/test' . "\0" . '.crt" privkey="/tmp/test' . "\0" . '.key">Hello</cert>');

        $this->assertStringStartsWith('%PDF', $object->output('test.pdf', 'S'));
    }

    public function testCustomMarker(): void
    {
        $object = $this->getObject();
        $object->pdf->setCompression(false);
        $object->getMarker()->addMarker('client', 'Dupont');
        $object->writeHTML('<page>Client: [[client]]</page>');

        $this->assertStringContainsString('Client: Dupont', $object->output('test.pdf', 'S'));
    }
}

class testTag extends AbstractTag
{
    public function getName()
    {
        return 'test_tag';
    }

    public function open($properties)
    {
    }

    public function close($properties)
    {
    }
}

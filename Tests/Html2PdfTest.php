<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests;

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Tag\AbstractTag;

class Html2PdfTest extends AbstractTest
{
    public function testExtensionTag(): void
    {
        $tag = new testTag();

        $extension = $this->createStub('Spipu\Html2Pdf\Extension\ExtensionInterface');
        $extension->method('getName')->willReturn('test');
        $extension->method('getTags')->willReturn([$tag]);

        $object = $this->startDocument(null, null, [$extension]);
        $object->writeHTML('<div><test_tag>Hello</test_tag></div>');

        $this->assertTrue(true);
    }

    public function testSecurityGoodImg(): void
    {
        $security = new Security();
        $security->addAllowedHost('www.spipu.net');
        $object = $this->startDocument($this->createConfig()->setImageRequired(false), $security);
        $object->writeHTML('<div><img src="https://www.spipu.net/res/logo_spipu.gif" alt="" /></div>');
        $object->writeHTML('<div><img src="/temp/test.jpg" alt="" /></div>');
        $object->writeHTML('<div><img src="c:/temp/test.jpg" alt="" /></div>');

        // Ensures we assert something
        $this->assertTrue(true);
    }

    public function testSecurityGoodBackground(): void
    {
        $security = new Security();
        $security->addAllowedHost('www.spipu.net');
        $object = $this->startDocument($this->createConfig()->setImageRequired(false), $security);
        $object->writeHTML('<div><div style="background-image: url(https://www.spipu.net/res/logo_spipu.gif)" /></div>');
        $object->writeHTML('<div><div style="background-image: url(/temp/test.jpg)" /></div>');
        $object->writeHTML('<div><div style="background-image: url(c:/temp/test.jpg)" /></div>');

        // Ensures we assert something
        $this->assertTrue(true);
    }

    public function testSpecialLocalFilesAreNotRead(): void
    {
        if (!file_exists('/dev/zero')) {
            $this->markTestSkipped('No /dev/zero on this system');
        }

        $object = $this->startDocument($this->createConfig()->setImageRequired(false));
        $object->writeHTML('<link type="text/css" rel="stylesheet" href="/dev/zero"><div><img src="/dev/zero" alt="" /></div>');
        $result = $object->output('test.pdf', 'S');

        $this->assertStringStartsWith('%PDF-', $result);
    }

    public function testLocalImageOutsideAllowedDirectory(): void
    {
        $security = new Security();
        $security->addAllowedDirectory(__DIR__ . '/Image/res');
        $object = $this->startDocument(null, $security);
        $object->writeHTML('<img src="' . __DIR__ . '/Image/res/logo.png" alt="" />');

        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized local path');
        $object->writeHTML('<img src="' . __DIR__ . '/Image/res/../../../examples/res/logo.png" alt="" />');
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

    /**
     * @return array<string, array{0: string}>
     */
    public static function providerPathWithNullByte(): array
    {
        return [
            'certificate' => ['<cert src="/tmp/test' . "\0" . '.crt" privkey="/tmp/test.key">Hello</cert>'],
            'image'       => ['<img src="/tmp/test' . "\0" . '.png" alt="" />'],
            'background'  => ['<div style="background-image: url(/tmp/test' . "\0" . '.png)">Hello</div>'],
            'stylesheet'  => ['<link type="text/css" rel="stylesheet" href="/tmp/test' . "\0" . '.css"><div>Hello</div>'],
        ];
    }

    public function testTcpdfExternalStreamPrefixIsRefused(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized local path');

        $object = $this->startDocument($this->createConfig()->setImageRequired(false));
        $object->writeHTML('<img src="*http://127.0.0.1:9/logo.png" alt="" />');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerPathWithNullByte')]
    public function testPathWithNullByteIsRefused(string $html): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path with a null byte');

        $object = $this->startDocument($this->createConfig()->setImageRequired(false));
        $object->writeHTML($html);
    }

    public function testCustomMarker(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->getMarker()->addMarker('client', 'Dupont');
        $object->writeHTML('<page>Client: [[client]]</page>');

        $this->assertStringContainsString('Client: Dupont', $object->output('test.pdf', 'S'));
    }
}

class testTag extends AbstractTag
{
    public function getName(): string
    {
        return 'test_tag';
    }

    public function open(array $properties): bool
    {
        return true;
    }

    public function close(array $properties): bool
    {
        return true;
    }
}

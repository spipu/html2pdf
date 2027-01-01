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

use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\SecurityException;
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
        $this->expectException(SecurityException::class);
        $this->expectExceptionMessage('Unauthorized path scheme');

        $security = new Security();
        $security->checkValidPath('phar://test.com/php.phar');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function providerInvalidUrl(): array
    {
        return [
            'no host'         => ['http:///logo.gif'],
            'port too big'    => ['http://www.html2pdf.fr:99999999/logo.gif'],
            'port not number' => ['http://www.html2pdf.fr:abc/logo.gif'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerInvalidUrl')]
    public function testInvalidUrl(string $url): void
    {
        $this->expectException(SecurityException::class);
        $this->expectExceptionMessage('Unauthorized path scheme');

        $security = new Security();
        $security->addAllowedHost('www.html2pdf.fr');
        $security->checkValidPath($url);
    }

    public function testBadHost(): void
    {
        $this->expectException(SecurityException::class);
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
        $this->expectException(SecurityException::class);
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

        $this->expectException(SecurityException::class);
        $this->expectExceptionMessage('Unauthorized path port');
        $security->checkValidPath('http://intranet/logo.gif');
    }

    public function testPortsReplaced(): void
    {
        $security = new Security();
        $security->addAllowedHost('intranet', [8080]);
        $security->addAllowedHost('intranet', [8081]);
        $security->checkValidPath('http://intranet:8081/logo.gif');

        $this->expectException(SecurityException::class);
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

    /**
     * Temporary tree: allowed/inside.png, outside.png, allowed/link.png -> outside.png
     */
    private function createLocalTree(): string
    {
        $root = sys_get_temp_dir() . '/html2pdf_security_' . bin2hex(random_bytes(4));
        mkdir($root . '/allowed', 0700, true);
        touch($root . '/allowed/inside.png');
        touch($root . '/outside.png');
        symlink($root . '/outside.png', $root . '/allowed/link.png');

        return $root;
    }

    private function removeLocalTree(string $root): void
    {
        unlink($root . '/allowed/link.png');
        unlink($root . '/allowed/inside.png');
        unlink($root . '/outside.png');
        rmdir($root . '/allowed');
        rmdir($root);
    }

    public function testAllLocalFilesAllowedByDefault(): void
    {
        $root = $this->createLocalTree();
        try {
            $security = new Security();
            $security->checkValidPath($root . '/outside.png');
            $this->assertTrue(true);
        } finally {
            $this->removeLocalTree($root);
        }
    }

    public function testAllowedDirectory(): void
    {
        $root = $this->createLocalTree();
        try {
            $security = new Security();
            $security->addAllowedDirectory($root . '/allowed');
            $security->checkValidPath($root . '/allowed/inside.png');
            $security->checkValidPath('file://' . $root . '/allowed/inside.png');
            $security->checkValidPath($root . '/allowed/missing.png');
            $this->assertTrue(true);
        } finally {
            $this->removeLocalTree($root);
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function providerPathOutsideAllowedDirectory(): array
    {
        return [
            'outside'        => ['/outside.png'],
            'parent'         => ['/allowed/../outside.png'],
            'symbolic link'  => ['/allowed/link.png'],
            'missing folder' => ['/missing/inside.png'],
            'same prefix'    => ['/allowed-not/inside.png'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerPathOutsideAllowedDirectory')]
    public function testPathOutsideAllowedDirectory(string $path): void
    {
        $root = $this->createLocalTree();
        try {
            $security = new Security();
            $security->addAllowedDirectory($root . '/allowed');

            $this->expectException(SecurityException::class);
            $this->expectExceptionMessage('Unauthorized local path');
            $security->checkValidPath($root . $path);
        } finally {
            $this->removeLocalTree($root);
        }
    }

    public function testResetAllowedDirectories(): void
    {
        $root = $this->createLocalTree();
        try {
            $security = new Security();
            $security->addAllowedDirectory($root . '/allowed');
            $security->resetAllowedDirectories();
            $security->checkValidPath($root . '/outside.png');
            $this->assertTrue(true);
        } finally {
            $this->removeLocalTree($root);
        }
    }

    public function testUnknownAllowedDirectory(): void
    {
        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('Unknown allowed directory');

        $security = new Security();
        $security->addAllowedDirectory(__DIR__ . '/missing');
    }

    public function testLocalFilesDisabled(): void
    {
        $this->expectException(SecurityException::class);
        $this->expectExceptionMessage('Unauthorized local file');

        $security = new Security();
        $security->disableLocalFiles();
        $security->checkValidPath(__FILE__);
    }

    public function testLocalFilesDisabledKeepRemoteFiles(): void
    {
        $security = new Security();
        $security->disableLocalFiles();
        $security->addAllowedHost('www.html2pdf.fr');
        $security->checkValidPath('https://www.html2pdf.fr/logo.gif');
        $this->assertTrue(true);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function providerTcpdfPrefix(): array
    {
        return [
            'image data'      => ['@GIF89a'],
            'external stream' => ['*http://evil.example/logo.png'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerTcpdfPrefix')]
    public function testTcpdfPrefixIsRefused(string $path): void
    {
        $this->expectException(SecurityException::class);
        $this->expectExceptionMessage('Unauthorized local path on ' . $path);

        $security = new Security();
        $security->checkValidPath($path);
    }

    public function testNullByte(): void
    {
        $this->expectException(SecurityException::class);
        $this->expectExceptionMessage('Unauthorized path with a null byte');

        $security = new Security();
        $security->disableCheckAllowedHosts();
        $security->checkValidPath('/tmp/logo' . "\0" . '.png');
    }

    public function testDisableCheckAllowedHosts(): void
    {
        $security = new Security();
        $security->disableCheckAllowedHosts();
        $security->checkValidPath('http://intranet:6379/');
        $this->assertTrue(true);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('refusedPathProvider')]
    public function testRefusedPathIsGiven(string $path, string $message): void
    {
        $security = new Security();
        $security->addAllowedHost('www.html2pdf.fr');
        $security->disableLocalFiles();

        try {
            $security->checkValidPath($path);
            $this->fail('An exception must be thrown');
        } catch (SecurityException $exception) {
            $this->assertSame($message, $exception->getMessage());
            $this->assertSame($path, $exception->getPath());
        }
    }

    public function testRefusedPathIsShortened(): void
    {
        $security = new Security();

        foreach (['data:text/plain,', 'https://other.example/'] as $start) {
            try {
                $security->checkValidPath($start . str_repeat('a', 10000));
                $this->fail('An exception must be thrown');
            } catch (SecurityException $exception) {
                $this->assertSame($start . str_repeat('a', 197 - strlen($start)) . '...', $exception->getPath());
                $this->assertLessThan(300, strlen($exception->getMessage()));
            }
        }
    }

    public static function refusedPathProvider(): array
    {
        return [
            'null byte' => ["/Folder/Logo\0.gif", 'Unauthorized path with a null byte'],
            'scheme' => ['phar://Folder/Logo.gif', 'Unauthorized path scheme'],
            'host' => ['https://Other.example/Logo.gif', 'Unauthorized path host on https://Other.example/Logo.gif'],
            'port' => ['https://www.html2pdf.fr:81/Logo.gif', 'Unauthorized path port on https://www.html2pdf.fr:81/Logo.gif'],
            'local file' => ['/Folder/Logo.gif', 'Unauthorized local file'],
        ];
    }
}

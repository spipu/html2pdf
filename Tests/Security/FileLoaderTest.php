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

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Security\Security;

/**
 * File loader: local files, data URIs, remote files loaded once, redirections refused, temporary files
 */
class FileLoaderTest extends TestCase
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

    private function getLoader(): FileLoader
    {
        $security = new Security();
        $security->addAllowedHost(self::$server->getHost(), [self::$server->getPort()]);

        return new FileLoader($security);
    }

    private function getLocalImage(): string
    {
        return dirname(__DIR__) . '/Image/res/logo.png';
    }

    public function testIsRemote(): void
    {
        $loader = $this->getLoader();

        $this->assertTrue($loader->isRemote('http://www.html2pdf.fr/logo.png'));
        $this->assertTrue($loader->isRemote('https://www.html2pdf.fr/logo.png'));
        $this->assertTrue($loader->isRemote(' HTTPS://www.html2pdf.fr/logo.png'));
        $this->assertFalse($loader->isRemote('/var/www/logo.png'));
        $this->assertFalse($loader->isRemote('file:///var/www/logo.png'));
        $this->assertFalse($loader->isRemote('c:/www/logo.png'));
    }

    public function testRemoteContent(): void
    {
        $loader = $this->getLoader();

        $this->assertSame('div { color: #FF0000; }', $loader->getContent(self::$server->getUrl('/style.css')));
    }

    public function testLocalContent(): void
    {
        $loader = $this->getLoader();

        $this->assertSame(file_get_contents($this->getLocalImage()), $loader->getContent($this->getLocalImage()));
        $this->assertNull($loader->getContent(__DIR__ . '/res/missing.css'));
    }

    public function testSpecialLocalFileIsNotRead(): void
    {
        if (!file_exists('/dev/zero')) {
            $this->markTestSkipped('No /dev/zero on this system');
        }

        $loader = $this->getLoader();

        $this->assertNull($loader->getContent('/dev/zero'));
        $this->assertNull($loader->getImageSize('/dev/zero'));
        $this->assertNull($loader->getImageFile('/dev/zero'));
        $this->assertNull($loader->getContent(__DIR__));
        $this->assertNull($loader->getImageSize(__DIR__));
    }

    public function testRemoteFileLoadedOnce(): void
    {
        self::$server->resetRequests();
        $loader = $this->getLoader();
        $loader->getContent(self::$server->getUrl('/logo.png'));
        $loader->getImageSize(self::$server->getUrl('/logo.png'));
        $loader->getImageFile(self::$server->getUrl('/logo.png'));

        $this->assertSame(1, self::$server->countRequests('/logo.png'));
    }

    /**
     * Each method raises the error of the remote file, which is requested only once
     */
    public function testMissingRemoteFile(): void
    {
        self::$server->resetRequests();
        $loader = $this->getLoader();
        $url = self::$server->getUrl('/missing.png');
        $calls = [
            fn () => $loader->getContent($url),
            fn () => $loader->getImageSize($url),
            fn () => $loader->getImageFile($url),
        ];

        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('A missing remote file must raise an exception');
            } catch (RemoteFileException $exception) {
                $this->assertSame('Unable to load the remote file [' . $url . ']: HTTP status 404', $exception->getMessage());
                $this->assertSame($url, $exception->getUrl());
            }
        }

        $this->assertSame(1, self::$server->countRequests('/missing.png'));
    }

    public function testMissingRemoteFileRequestedAgainAfterClean(): void
    {
        self::$server->resetRequests();
        $loader = $this->getLoader();
        $url = self::$server->getUrl('/missing.png');

        foreach ([1, 2] as $attempt) {
            try {
                $loader->getContent($url);
                $this->fail('A missing remote file must raise an exception');
            } catch (RemoteFileException $exception) {
                $this->assertSame($attempt, self::$server->countRequests('/missing.png'));
            }
            $loader->clean();
        }
    }

    public function testUnreachableServer(): void
    {
        $port = LocalHttpServer::findFreePort();
        $security = new Security();
        $security->addAllowedHost('127.0.0.1', [$port]);
        $loader = new FileLoader($security);
        $url = 'http://127.0.0.1:' . $port . '/logo.png';

        try {
            $loader->getContent($url);
            $this->fail('An unreachable server must raise an exception');
        } catch (RemoteFileException $exception) {
            // the reason given by PHP, without the name of the PHP function
            $this->assertStringStartsWith('Unable to load the remote file [' . $url . ']: Failed to open stream', $exception->getMessage());
            $this->assertStringNotContainsString('fopen(', $exception->getMessage());
        }
    }

    /**
     * The cause of an SSL error is given by the first warnings of PHP, not by the last one
     */
    public function testSslError(): void
    {
        $url = 'https://' . self::$server->getHost() . ':' . self::$server->getPort() . '/logo.png';

        try {
            $this->getLoader()->getContent($url);
            $this->fail('An SSL error must raise an exception');
        } catch (RemoteFileException $exception) {
            $this->assertSame(
                'Unable to load the remote file [' . $url . ']: Failed to enable crypto; Failed to open stream: operation failed',
                $exception->getMessage()
            );
        }
    }

    public function testUnknownHost(): void
    {
        $security = new Security();
        $security->addAllowedHost('unknown-host.invalid');
        $loader = new FileLoader($security);

        $this->expectException(RemoteFileException::class);
        $this->expectExceptionMessage('getaddrinfo for unknown-host.invalid failed');

        $loader->getImageSize('http://unknown-host.invalid/logo.png');
    }

    public function testRedirectionIsRefused(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized redirection on ' . self::$server->getUrl('/redirect'));

        $this->getLoader()->getContent(self::$server->getUrl('/redirect'));
    }

    public function testPathIsChecked(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('Unauthorized path host');

        $this->getLoader()->getImageSize('http://not-allowed.example/logo.png');
    }

    public function testImageSize(): void
    {
        $loader = $this->getLoader();
        $expected = array_slice((array) getimagesize($this->getLocalImage()), 0, 2);
        $dataUri = 'data:image/png;base64,' . base64_encode((string) file_get_contents($this->getLocalImage()));

        $this->assertSame($expected, $loader->getImageSize($this->getLocalImage()));
        $this->assertSame($expected, $loader->getImageSize(self::$server->getUrl('/logo.png')));
        $this->assertSame($expected, $loader->getImageSize($dataUri));
        $this->assertNull($loader->getImageSize(self::$server->getUrl('/style.css')));
    }

    public function testImageFile(): void
    {
        $loader = $this->getLoader();
        $content = (string) file_get_contents($this->getLocalImage());

        $this->assertSame($this->getLocalImage(), $loader->getImageFile($this->getLocalImage()));
        $this->assertSame('@' . $content, $loader->getImageFile('data:image/png;base64,' . base64_encode($content)));
    }

    public function testRemoteImageTemporaryFile(): void
    {
        $loader = $this->getLoader();
        $file = (string) $loader->getImageFile(self::$server->getUrl('/logo.png'));

        $this->assertFileExists($file);
        $this->assertStringStartsWith(sys_get_temp_dir(), $file);
        $this->assertSame(file_get_contents($this->getLocalImage()), file_get_contents($file));
        $this->assertSame($file, $loader->getImageFile(self::$server->getUrl('/logo.png')));

        $loader->clean();
        $this->assertFileDoesNotExist($file);
    }

    public function testTemporaryFileDeletedWithTheLoader(): void
    {
        $loader = $this->getLoader();
        $file = (string) $loader->getImageFile(self::$server->getUrl('/logo.png'));
        $this->assertFileExists($file);

        unset($loader);
        $this->assertFileDoesNotExist($file);
    }
}

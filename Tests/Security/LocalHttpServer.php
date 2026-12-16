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

use RuntimeException;

/**
 * PHP built-in server on 127.0.0.1, serving the routes of res/router.php
 */
class LocalHttpServer
{
    private const string HOST = '127.0.0.1';
    private const float START_TIMEOUT = 5.0;

    /**
     * @var resource|null
     */
    private $process = null;

    private int $port;

    private string $requestLog;

    public function __construct()
    {
        $this->port = self::findFreePort();
        $this->requestLog = (string) tempnam(sys_get_temp_dir(), 'html2pdf_requests_');
    }

    /**
     * A port with no server listening on it
     */
    public static function findFreePort(): int
    {
        $socket = stream_socket_server('tcp://' . self::HOST . ':0', $errorCode, $errorMessage);
        if ($socket === false) {
            throw new RuntimeException('Unable to find a free port: ' . $errorMessage);
        }

        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    public function start(): void
    {
        $nullDevice = '/dev/null';
        if (DIRECTORY_SEPARATOR === '\\') {
            $nullDevice = 'NUL';
        }
        $process = proc_open(
            [PHP_BINARY, '-S', self::HOST . ':' . $this->port, __DIR__ . '/res/router.php'],
            [['file', $nullDevice, 'r'], ['file', $nullDevice, 'w'], ['file', $nullDevice, 'w']],
            $pipes,
            null,
            getenv() + ['HTML2PDF_TEST_REQUEST_LOG' => $this->requestLog]
        );
        if ($process === false) {
            throw new RuntimeException('Unable to start the PHP built-in server');
        }
        $this->process = $process;

        $limit = microtime(true) + self::START_TIMEOUT;
        while (microtime(true) < $limit) {
            $connection = @fsockopen(self::HOST, $this->port, $errorCode, $errorMessage, 0.2);
            if ($connection !== false) {
                fclose($connection);
                return;
            }
            usleep(50000);
        }

        $this->stop();
        throw new RuntimeException('The PHP built-in server is not listening on port ' . $this->port);
    }

    public function stop(): void
    {
        if ($this->process !== null) {
            proc_terminate($this->process);
            proc_close($this->process);
            $this->process = null;
        }

        if (is_file($this->requestLog)) {
            unlink($this->requestLog);
        }
    }

    /**
     * Forget the requests received until now
     */
    public function resetRequests(): void
    {
        file_put_contents($this->requestLog, '');
    }

    /**
     * Number of requests received on a path since the last reset
     */
    public function countRequests(string $path): int
    {
        $lines = file($this->requestLog, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return 0;
        }

        return count(array_keys($lines, $path, true));
    }

    public function getHost(): string
    {
        return self::HOST;
    }

    public function getPort(): int
    {
        return $this->port;
    }

    public function getUrl(string $path): string
    {
        return 'http://' . self::HOST . ':' . $this->port . $path;
    }
}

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

/**
 * A file outside open_basedir is ignored without any warning that is not silenced
 */
class OpenBasedirTest extends TestCase
{
    public function testFileOutsideOpenBasedir(): void
    {
        $outsidePath = '/etc/hosts';
        if (DIRECTORY_SEPARATOR === '\\' || !is_file($outsidePath)) {
            $this->markTestSkipped('No ' . $outsidePath . ' on this system');
        }

        // open_basedir can not be relaxed once set: the check runs in its own PHP process
        $openBasedir = dirname(__DIR__, 2) . PATH_SEPARATOR . sys_get_temp_dir();
        $command = [
            PHP_BINARY,
            '-d', 'open_basedir=' . $openBasedir,
            '-d', 'error_reporting=-1',
            __DIR__ . '/res/open_basedir.php',
            $outsidePath,
        ];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        $this->assertSame('', $errors);
        $this->assertStringNotContainsString('warning:', $output);
        $this->assertStringContainsString('default: done', $output);
        $this->assertStringContainsString('allowed directory: Unauthorized local path on ' . $outsidePath, $output);
    }
}

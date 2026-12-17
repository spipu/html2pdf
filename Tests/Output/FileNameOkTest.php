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

namespace Spipu\Html2Pdf\Tests\Output;

use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Tests\AbstractTest;

class FileNameOkTest extends AbstractTest
{
    /**
     * test: the file extension must be PDF - OK
     */
    public function testOk(): void
    {
        $object = $this->getObject();
        $object->writeHTML('Hello World');

        ob_start();
        $object->output('test.pdf');
        $result = ob_get_clean();

        $this->assertStringContainsString('PhpUnit Test', $result);
    }

    /**
     * test: the file extension is ignored if output string
     */
    public function testIgnore(): void
    {
        $object = $this->getObject();
        $object->writeHTML('Hello World');
        $result = $object->output('test.bad', 'S');

        $this->assertStringContainsString('PhpUnit Test', $result);
    }

    /**
     * test: a relative name is saved in the current folder
     */
    public function testRelativeName(): void
    {
        $currentFolder = (string) getcwd();
        $folder = sys_get_temp_dir().'/html2pdf_test_'.bin2hex(random_bytes(4));
        mkdir($folder);
        chdir($folder);

        try {
            $object = $this->getObject();
            $object->writeHTML('Hello World');
            $object->output('test.pdf', 'F');

            $this->assertFileExists($folder.'/test.pdf');
        } finally {
            chdir($currentFolder);
            array_map('unlink', (array) glob($folder.'/*.pdf'));
            rmdir($folder);
        }
    }

    /**
     * test: the stream wrappers of PHP can not be used to save the file
     */
    public function testScheme(): void
    {
        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('The output document name [phar:///tmp/test.phar/test.pdf] must not contain a scheme');
        $object = $this->getObject();
        $object->writeHTML('<p>Hello World</p>');
        $object->output('phar:///tmp/test.phar/test.pdf', 'F');
    }

    /**
     * test: the file extension must be PDF - Error
     */
    public function testError(): void
    {
        $this->expectException(Html2PdfException::class);
        $object = $this->getObject();
        $object->writeHTML('<p>Hello World</p>');
        $object->output('test.bad');
    }
}

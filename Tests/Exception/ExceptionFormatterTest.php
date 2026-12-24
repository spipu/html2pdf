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

namespace Spipu\Html2Pdf\Tests\Exception;

use Spipu\Html2Pdf\Exception\ExceptionFormatter;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Exception\LongSentenceException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Tests\TestCase\ExceptionFormatterTestCase;

class ExceptionFormatterTest extends ExceptionFormatterTestCase
{
    /**
     * Test the formatter / generic exception
     */
    public function testGeneric(): void
    {
        $exception = new Html2PdfException('My Message');
        $formatter = new ExceptionFormatter($exception);

        $messages = [
            $formatter->getMessage(),
            $formatter->getHtmlMessage()
        ];

        foreach ($messages as $message) {
            $this->assertStringContainsString('Html2Pdf Error ['.Html2PdfException::ERROR_CODE.']', $message);
            $this->assertStringContainsString('My Message', $message);
        }
    }

    /**
     * Test the formatter / parsing exception
     */
    public function testParsing(): void
    {
        $exception = new HtmlParsingException('My Message');
        $exception->setInvalidTag('my_tag');
        $exception->setHtmlLine(42);

        $formatter = new ExceptionFormatter($exception);

        $messages = [
            $formatter->getMessage(),
            $formatter->getHtmlMessage()
        ];

        foreach ($messages as $message) {
            $this->assertStringContainsString('Html2Pdf Error ['.HtmlParsingException::ERROR_CODE.']', $message);
            $this->assertStringContainsString('My Message', $message);
            $this->assertStringContainsString('my_tag', $message);
            $this->assertStringContainsString('42', $message);
        }
    }

    /**
     * Test the formatter / image exception
     */
    public function testImage(): void
    {
        $exception = new ImageException('My Message');
        $exception->setImage('my_image.png');

        $formatter = new ExceptionFormatter($exception);

        $messages = [
            $formatter->getMessage(),
            $formatter->getHtmlMessage()
        ];

        foreach ($messages as $message) {
            $this->assertStringContainsString('Html2Pdf Error ['.ImageException::ERROR_CODE.']', $message);
            $this->assertStringContainsString('My Message', $message);
            $this->assertStringContainsString('my_image.png', $message);
        }
    }

    public function testRemoteFile(): void
    {
        $exception = new RemoteFileException('My Message');
        $exception->setUrl('https://my-host.example/my_image.png');

        $formatter = new ExceptionFormatter($exception);

        $messages = [
            $formatter->getMessage(),
            $formatter->getHtmlMessage()
        ];

        foreach ($messages as $message) {
            $this->assertStringContainsString('Html2Pdf Error ['.RemoteFileException::ERROR_CODE.']', $message);
            $this->assertStringContainsString('My Message', $message);
            $this->assertStringContainsString('Url: https://my-host.example/my_image.png', $message);
        }
    }

    /**
     * Test the formatter / long sentence exception
     */
    public function testLongSentence(): void
    {
        $exception = new LongSentenceException('My Message');
        $exception->setSentence('my sentence');
        $exception->setLength(142);
        $exception->setWidthBox(242);

        $formatter = new ExceptionFormatter($exception);

        $messages = [
            $formatter->getMessage(),
            $formatter->getHtmlMessage()
        ];

        foreach ($messages as $message) {
            $this->assertStringContainsString('Html2Pdf Error ['.LongSentenceException::ERROR_CODE.']', $message);
            $this->assertStringContainsString('My Message', $message);
            $this->assertStringContainsString('my sentence', $message);
            $this->assertStringContainsString('142', $message);
            $this->assertStringContainsString('242', $message);
        }
    }
}

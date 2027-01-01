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

namespace Spipu\Html2Pdf\Tests;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Tests\TestCase\AbstractTestCase;

class ExamplesTest extends TestCase
{
    /**
     * Launch a example
     *
     * @throws \Exception
     */
    protected function launchExample(string $example): void
    {
        $filename = dirname(dirname(__FILE__)).'/examples/'.$example.'.php';
        if (!is_file($filename)) {
            throw new \Exception('The filename of the example ['.$example.'] does not exist!');
        }
        $folder = dirname($filename);

        // get the content of the file
        $content = file_get_contents($filename);

        // keep only the example: its code starts after the last class to use
        $content = preg_replace('/^.*\nuse [^\n]+;\n/s', '', $content, 1, $count);
        $this->assertSame(1, $count, 'The code of the example is not found');

        // replace the good path
        $content = str_replace('dirname(__FILE__)', "'$folder'", $content);

        // add the classes to use
        $content = 'use Spipu\Html2Pdf\Html2PdfFactory; use Spipu\Html2Pdf\Model\Config; use Spipu\Html2Pdf\Security\Security; '.$content;

        // get the output
        $regexp = '/\$html2pdf->output\(([^\)]*)\);/';
        $replace = 'return $html2pdf->output(\'test.pdf\', \'S\');';
        $content = preg_replace($regexp, $replace, $content);

        // fixed generation date and time, given to the Config object
        $config = '(new Config())->setGenerationDateTime(new \DateTimeImmutable(\'' . AbstractTestCase::GENERATION_DATE_TIME . '\'))';
        $content = str_replace(['(new Config())', '->create()'], [$config, '->create(' . $config . ')'], $content, $count);
        $this->assertSame(1, $count, 'The example must create the document once');

        // TCPDF draws the QR code masks with rand(): a fixed seed gives the same PDF at each run
        mt_srand(42);

        // execute
        $currentDir = getcwd();
        chdir($folder);
        $result = eval($content);
        chdir($currentDir);

        // test
        $this->assertNotEmpty($result);
        $this->assertStringStartsWith('%PDF-1.7', $result);
    }

    /**
     * test: about
     */
    public function testAbout(): void
    {
        $this->launchExample('about');
    }

    /**
     * test: background
     */
    public function testBackground(): void
    {
        $this->launchExample('background');
    }

    /**
     * test: bookmark
     */
    public function testBookmark(): void
    {
        $this->launchExample('bookmark');
    }

    /**
     * test: bookmark
     */
    public function testBalloon(): void
    {
        $this->launchExample('balloon');
    }

    /**
     * test: example00
     */
    public function testExample00(): void
    {
        $this->launchExample('example00');
    }

    /**
     * test: example01
     */
    public function testExample01(): void
    {
        $this->launchExample('example01');
    }

    /**
     * test: example02
     */
    public function testExample02(): void
    {
        $this->launchExample('example02');
    }

    /**
     * test: example03
     */
    public function testExample03(): void
    {
        $this->launchExample('example03');
    }

    /**
     * test: example04
     */
    public function testExample04(): void
    {
        $this->launchExample('example04');
    }

    /**
     * test: example05
     */
    public function testExample05(): void
    {
        $this->launchExample('example05');
    }

    /**
     * test: example06
     */
    public function testExample06(): void
    {
        $this->launchExample('example06');
    }

    /**
     * test: example07
     */
    public function testExample07(): void
    {
        $this->launchExample('example07');
    }

    /**
     * test: example08
     */
    public function testExample08(): void
    {
        $this->launchExample('example08');
    }

    /**
     * test: example10
     */
    public function testExample10(): void
    {
        $this->launchExample('example10');
    }

    /**
     * test: example11
     */
    public function testExample11(): void
    {
        $this->launchExample('example11');
    }

    /**
     * test: example12
     */
    public function testExample12(): void
    {
        $this->launchExample('example12');
    }

    /**
     * test: example13
     */
    public function testExample13(): void
    {
        $this->launchExample('example13');
    }

    /**
     * test: example14
     */
    public function testExample14(): void
    {
        $this->launchExample('example14');
    }

    /**
     * test: example15
     */
    public function testExample15(): void
    {
        $this->launchExample('example15');
    }

    /**
     * test: forms
     */
    public function testForms(): void
    {
        $this->launchExample('forms');
    }

    /**
     * test: groups
     */
    public function testGroups(): void
    {
        $this->launchExample('groups');
    }

    /**
     * test: position
     */
    public function testPosition(): void
    {
        $this->launchExample('position');
    }

    /**
     * test: qrcode
     */
    public function testQrcode(): void
    {
        $this->launchExample('qrcode');
    }

    /**
     * test: radius
     */
    public function testRadius(): void
    {
        $this->launchExample('radius');
    }

    /**
     * test: measure
     */
    public function testMeasure(): void
    {
        $this->launchExample('measure');
    }

    /**
     * test: svg
     */
    public function testSvg(): void
    {
        $this->launchExample('svg');
    }

    /**
     * test: svg_tiger
     */
    public function testSvgTiger(): void
    {
        $this->launchExample('svg_tiger');
    }

    /**
     * test: svg_tree
     */
    public function testSvgTree(): void
    {
        $this->launchExample('svg_tree');
    }

    /**
     * test: ticket
     */
    public function testTicket(): void
    {
        $this->launchExample('ticket');
    }

    /**
     * test: utf8
     */
    public function testUtf8(): void
    {
        $this->launchExample('utf8');
    }

    /**
     * test: watermark
     */
    public function testWatermark(): void
    {
        $this->launchExample('watermark');
    }
}

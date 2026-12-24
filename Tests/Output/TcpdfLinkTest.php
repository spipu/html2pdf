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

use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * TCPDF adds by default a "Powered by TCPDF" link at the bottom of the last page: html2pdf disables it
 */
class TcpdfLinkTest extends AbstractTest
{
    public function testNoTcpdfLink(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>Hello</page><page>World</page>');
        $result = $object->output('test.pdf', 'S');

        $this->assertStringContainsString('Hello', $result);
        $this->assertStringNotContainsString('Powered by TCPDF', $result);
        $this->assertStringNotContainsString('/Subtype /Link', $result);
    }
}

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

use DateTimeImmutable;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Tests\AbstractTest;

class GenerationDateTimeTest extends AbstractTest
{
    private const string MARKERS = '[[date_d]]/[[date_m]]/[[date_y]] [[date_h]]:[[date_i]]:[[date_s]]';

    public function testDefaultIsTheCurrentDateTime(): void
    {
        $config = new Config();
        $dateTime = $config->getGenerationDateTime();
        $this->assertEqualsWithDelta(time(), $dateTime->getTimestamp(), 5);

        $object = $this->startDocument($config);
        $this->assertSame($dateTime->getTimestamp(), $object->getTcpdf()->getDocCreationTimestamp());
        $this->assertSame($dateTime->format('d/m/Y H:i:s'), $object->getMarker()->replace(self::MARKERS));
    }

    public function testHtmlMarkersDisplayTheFixedDateTime(): void
    {
        $object = $this->startDocument((new Config())->setGenerationDateTime(new DateTimeImmutable('2027-07-14 12:45:30')));
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><page_footer>'.self::MARKERS.'</page_footer></page>');

        $this->assertStringContainsString('14/07/2027 12:45:30', $object->output('test.pdf', 'S'));
    }

    public function testPdfMetadataUseTheFixedDateTime(): void
    {
        $dateTime = new DateTimeImmutable('2027-07-14 12:45:30');
        $object = $this->startDocument((new Config())->setGenerationDateTime($dateTime));

        $this->assertSame($dateTime->getTimestamp(), $object->getTcpdf()->getDocCreationTimestamp());
        $this->assertSame($dateTime->getTimestamp(), $object->getTcpdf()->getDocModificationTimestamp());
    }
}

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
use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Class GenerationDateTimeTest
 */
class GenerationDateTimeTest extends AbstractTest
{
    public function testDefaultIsTheCreationDateTime(): void
    {
        $object = new Html2Pdf();
        $dateTime = $object->getGenerationDateTime();

        $this->assertEqualsWithDelta(time(), $dateTime->getTimestamp(), 5);
        $this->assertSame($dateTime->getTimestamp(), $object->getTcpdf()->getDocCreationTimestamp());
        $this->assertSame(
            $dateTime->format('d/m/Y H:i:s'),
            $object->getMarker()->replace('[[date_d]]/[[date_m]]/[[date_y]] [[date_h]]:[[date_i]]:[[date_s]]')
        );
    }

    public function testSet(): void
    {
        $object = $this->getObject();
        $dateTime = new DateTimeImmutable('2027-07-14 12:45:30');

        $this->assertSame($object, $object->setGenerationDateTime($dateTime));
        $this->assertSame($dateTime, $object->getGenerationDateTime());
    }

    public function testFooterDisplaysTheFixedDateTime(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->setGenerationDateTime(new DateTimeImmutable('2027-07-14 12:45:30'));
        $object->writeHTML('<page footer="date;time">Hello</page>');

        $result = $object->output('test.pdf', 'S');

        $this->assertStringContainsString('14/07/2027', $result);
        $this->assertStringContainsString('12:45', $result);
    }

    public function testHtmlMarkersDisplayTheFixedDateTime(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->setGenerationDateTime(new DateTimeImmutable('2027-07-14 12:45:30'));
        $object->writeHTML('<page>[[date_d]]/[[date_m]]/[[date_y]] [[date_h]]:[[date_i]]:[[date_s]]</page>');

        $result = $object->output('test.pdf', 'S');

        $this->assertStringContainsString('14/07/2027 12:45:30', $result);
    }

    public function testPdfMetadataUseTheFixedDateTime(): void
    {
        $object = $this->getObject();
        $dateTime = new DateTimeImmutable('2027-07-14 12:45:30');
        $object->setGenerationDateTime($dateTime);

        $this->assertSame($dateTime->getTimestamp(), $object->getTcpdf()->getDocCreationTimestamp());
        $this->assertSame($dateTime->getTimestamp(), $object->getTcpdf()->getDocModificationTimestamp());
    }

    public function testPreviewHtmlMarkersDisplayTheFixedDateTime(): void
    {
        $object = $this->getObject();
        $object->setGenerationDateTime(new DateTimeImmutable('2027-07-14 12:45:30'));

        ob_start();
        $object->previewHTML('<page>[[date_d]]/[[date_m]]/[[date_y]] [[date_h]]:[[date_i]]:[[date_s]]</page>');
        $result = ob_get_clean();

        $this->assertStringContainsString('14/07/2027 12:45:30', $result);
    }
}

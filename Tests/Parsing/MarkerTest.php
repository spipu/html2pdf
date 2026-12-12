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

namespace Spipu\Html2Pdf\Tests\Parsing;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\Marker;

/**
 * Class MarkerTest
 */
class MarkerTest extends TestCase
{
    public function testDateMarkersUseTheCurrentDateByDefault(): void
    {
        $marker = new Marker();

        $this->assertSame(date('Y'), $marker->replace('[[date_y]]'));
    }

    public function testDateMarkersUseTheGivenDate(): void
    {
        $marker = new Marker();

        $this->assertSame($marker, $marker->setCurrentDate(new DateTimeImmutable('2027-07-14 12:45:30')));
        $this->assertSame(
            '14/07/2027 12:45:30',
            $marker->replace('[[date_d]]/[[date_m]]/[[date_y]] [[date_h]]:[[date_i]]:[[date_s]]')
        );
    }

    public function testAddMarker(): void
    {
        $marker = new Marker();

        $this->assertSame($marker, $marker->addMarker('client', 'Dupont'));
        $this->assertSame('Client: Dupont', $marker->replace('Client: [[client]]'));

        $marker->addMarker('client', 'Durand');
        $this->assertSame('Client: Durand', $marker->replace('Client: [[client]]'));
    }

    public function testUnknownMarkerIsKept(): void
    {
        $marker = new Marker();

        $this->assertSame('Page [[page_cu]] [[unknown]]', $marker->replace('Page [[page_cu]] [[unknown]]'));
    }
}

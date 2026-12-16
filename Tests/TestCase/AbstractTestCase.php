<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\TestCase;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Html2Pdf;

abstract class AbstractTestCase extends TestCase
{
    /**
     * Fixed generation date and time of the documents built by the tests: the same PDF at each run
     */
    public const string GENERATION_DATE_TIME = '2027-07-14 12:45:30';

    protected Html2Pdf $html2pdf;

    /**
     * Executed before each test
     */
    protected function setUp(): void
    {
        $this->html2pdf = new Html2Pdf('P', 'A4', 'fr', true, 'UTF-8', [0, 0, 0, 0]);
        $this->html2pdf->getTcpdf()->SetTitle('PhpUnit Test');
        $this->html2pdf->setGenerationDateTime(new DateTimeImmutable(self::GENERATION_DATE_TIME));
    }

    /**
     * Executed after each test
     */
    protected function tearDown(): void
    {
        $this->html2pdf->clean();
        unset($this->html2pdf);
    }
}

<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests;

use Spipu\Html2Pdf\Html2PdfInterface;
use Spipu\Html2Pdf\Tests\TestCase\AbstractTestCase;

abstract class AbstractTest extends AbstractTestCase
{
    /**
     * Get the object to test
     */
    protected function getObject(): Html2PdfInterface
    {
        return $this->html2pdf;
    }
}

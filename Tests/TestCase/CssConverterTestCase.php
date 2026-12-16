<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\TestCase;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\CssConverter;

abstract class CssConverterTestCase extends TestCase
{
    protected CssConverter $cssConverter;

    public function setUp(): void
    {
        $this->cssConverter = new CssConverter();
    }
}

<?php

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\TestCase;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Html2PdfInterface;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Security\SecurityInterface;

abstract class AbstractTestCase extends TestCase
{
    /**
     * Fixed generation date and time of the documents built by the tests: the same PDF at each run
     */
    public const string GENERATION_DATE_TIME = '2027-07-14 12:45:30';

    protected Html2PdfInterface $html2pdf;

    /**
     * Executed before each test
     */
    protected function setUp(): void
    {
        $this->startDocument();
    }

    /**
     * Executed after each test
     */
    protected function tearDown(): void
    {
        unset($this->html2pdf);
    }

    /**
     * Settings of the documents built by the tests
     */
    protected function createConfig(): Config
    {
        return (new Config())
            ->setGenerationDateTime(new DateTimeImmutable(self::GENERATION_DATE_TIME))
            ->setMargins([0, 0, 0, 0]);
    }

    /**
     * Use a new document in the test
     *
     * @param Config|null $config settings, the ones of createConfig() by default
     * @param SecurityInterface|null $security security rules, the default ones if null
     * @param ExtensionInterface[] $extensions extensions to add
     * @param DebugInterface|null $debug null for no debug
     */
    protected function startDocument(
        ?Config $config = null,
        ?SecurityInterface $security = null,
        array $extensions = [],
        ?DebugInterface $debug = null
    ): Html2PdfInterface {
        $this->html2pdf = (new Html2PdfFactory($security, $extensions, $debug))->create($config ?? $this->createConfig());
        $this->html2pdf->getTcpdf()->SetTitle('PhpUnit Test');

        return $this->html2pdf;
    }
}

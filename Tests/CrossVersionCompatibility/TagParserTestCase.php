<?php
/**
 * Html2Pdf Library - Tests
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2025 Laurent MINGUET
 */

namespace Spipu\Html2Pdf\Tests\CrossVersionCompatibility;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\TagParser;

abstract class TagParserTestCase extends TestCase
{
    /**
     * @var TagParser
     */
    protected $parser;

    protected function setUp(): void
    {
        $textParser = $this->createStub('Spipu\Html2Pdf\Parsing\TextParser');

        $textParser
            ->method('prepareTxt')
            ->willReturnCallback([$this, 'mockPrepareTxt']);

        $this->parser = new TagParser($textParser);
    }
}

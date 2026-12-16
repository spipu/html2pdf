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

namespace Spipu\Html2Pdf\Tests\Tag;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Tests\AbstractTest;

class TableTest extends AbstractTest
{
    /**
     * An invalid span is a span of one column
     */
    #[DataProvider('spanProvider')]
    public function testColSpan(string $span): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<table><col span="'.$span.'"><col style="color: #FF0000"><tr><td>a</td><td>b</td></tr></table>');

        $this->assertStringContainsString('1.000000 0.000000 0.000000 rg', $object->output('test.pdf', 'S'));
    }

    public static function spanProvider(): array
    {
        return [['1'], ['0'], ['-2'], ['abc'], ['']];
    }
}

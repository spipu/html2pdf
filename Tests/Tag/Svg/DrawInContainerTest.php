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

namespace Spipu\Html2Pdf\Tests\Tag\Svg;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * The content of these tags, or the next line, is measured by a sub Html2Pdf before being drawn
 */
class DrawInContainerTest extends AbstractTest
{
    #[DataProvider('containerProvider')]
    public function testCase(string $before, string $after): void
    {
        $draw = '<draw style="width:50mm;height:50mm"><rect x="1mm" y="1mm" w="10mm" h="10mm" style="fill:#FF0000"></rect></draw>';

        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($before.$draw.$after);
        $result = $object->output('test.pdf', 'S');

        $this->assertSame(1, substr_count($result, '1.000000 0.000000 0.000000 rg'));
    }

    public static function containerProvider(): array
    {
        return [
            'table'        => ['<table><tr><td>', '</td></tr></table>'],
            'nested table' => ['<table><tr><td><table><tr><td>', '</td></tr></table></td></tr></table>'],
            'div'          => ['<div>', '</div>'],
            'list'         => ['<ul><li>', '</li></ul>'],
            'nobreak'      => ['<nobreak>', '</nobreak>'],
            'new line'     => [str_repeat('word ', 21), ''],
            'new page'     => [str_repeat('line<br>', 66), ''],
        ];
    }
}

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
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * The internal tags must not be usable in the HTML
 */
class InternalTagTest extends AbstractTest
{
    #[DataProvider('tagProvider')]
    public function testUnknownTag(string $tagName): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->expectExceptionMessage('The html tag ['.$tagName.'] is not known by Html2Pdf');

        $this->getObject()->writeHTML('<div>a<'.$tagName.' txt="b">c</'.$tagName.'>d</div>');
    }

    public static function tagProvider(): array
    {
        return [
            ['write'],
            ['page_header_sub'],
            ['page_footer_sub'],
            ['thead_sub'],
            ['tfoot_sub'],
        ];
    }
}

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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\CssSelectorParser;

class CssSelectorTest extends TestCase
{
    /**
     * <table class="list big"><tr><td id="cell"><div><span class="a b"></span></div></td></tr></table>
     */
    private const array TAGS = [
        ['id_tag' => 'table', 'id_id' => null, 'id_class' => ['list', 'big']],
        ['id_tag' => 'tr', 'id_id' => null, 'id_class' => []],
        ['id_tag' => 'td', 'id_id' => 'cell', 'id_class' => []],
        ['id_tag' => 'div', 'id_id' => null, 'id_class' => []],
        ['id_tag' => 'span', 'id_id' => null, 'id_class' => ['a', 'b']],
    ];

    #[DataProvider('matchProvider')]
    public function testMatches(string $css, bool $expected): void
    {
        $this->assertSame($expected, (new CssSelectorParser())->parse($css)->matches(self::TAGS));
    }

    public static function matchProvider(): array
    {
        return [
            ['span', true],
            [' SPAN ', true],
            ['*', true],
            ['div', false],
            ['.a', true],
            ['*.a', true],
            ['span.b', true],
            ['div.a', false],
            ['.a.b', true],
            ['span.b.a', true],
            ['.a.c', false],
            ['#cell', false],
            ['#cell span', true],
            ['td#cell .a', true],
            ['table span', true],
            ['table  tr   span', true],
            ['tr table span', false],
            ['.list.big td .a.b', true],
            ['.list.small td .a.b', false],
            ['div > span', true],
            ['div>span', true],
            ['td > span', false],
            ['table > tr > td > div > span', true],
            ['table > td span', false],
            ['tr > td span', true],
            ['td * span', true],
            ['td > * > span', true],
            ['div * span', false],
        ];
    }

    #[DataProvider('notSupportedProvider')]
    public function testNotSupported(string $css): void
    {
        $this->assertNull((new CssSelectorParser())->parse($css));
    }

    public static function notSupportedProvider(): array
    {
        return [
            [''],
            ['a:hover'],
            ['a + b'],
            ['a ~ b'],
            ['a[href]'],
            ['> a'],
            ['a >'],
            ['a > > b'],
            ['.'],
            ['a..b'],
            ['@media print'],
        ];
    }

    #[DataProvider('priorityProvider')]
    public function testPriority(string $css, int $ids, int $classes, int $tags): void
    {
        $this->assertSame($ids * 1000000 + $classes * 1000 + $tags, (new CssSelectorParser())->parse($css)->getPriority());
    }

    public static function priorityProvider(): array
    {
        return [
            ['*', 0, 0, 0],
            ['span', 0, 0, 1],
            ['table > tr td', 0, 0, 3],
            ['.a.b', 0, 2, 0],
            ['div.a .b', 0, 2, 1],
            ['td#cell *.a', 1, 1, 1],
        ];
    }
}

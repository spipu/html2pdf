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
use Spipu\Html2Pdf\Parsing\TagParser;
use Spipu\Html2Pdf\Parsing\TextParser;
use Spipu\Html2Pdf\Tests\AbstractTest;

class CssTest extends AbstractTest
{
    private const string RED = '1.000000 0.000000 0.000000 rg';

    /**
     * PHP converts the numeric keys of an array into integers
     */
    public function testNumericSelector(): void
    {
        $result = $this->getPdf('<style>100 {color: #0000FF} p {color: #FF0000}</style><p>a</p>');

        $this->assertStringContainsString(self::RED, $result);
    }

    /**
     * ".5" and ".50" are equal numbers, but not the same selector
     */
    public function testNumericClasses(): void
    {
        $this->assertStringNotContainsString(self::RED, $this->getPdf('<style>.50 {color: #FF0000}</style><span class="5">a</span>'));
    }

    /**
     * Like in HTML, a color that is not valid is ignored: the text keeps the color of its parent
     */
    #[DataProvider('colorProvider')]
    public function testColor(string $style): void
    {
        $result = $this->getPdf('<style>.important {color: #FF0000 !important}</style><div style="color: #FF0000"><span '.$style.'>a</span></div>');

        $this->assertStringContainsString(self::RED.' BT', preg_replace('/\s+/', ' ', $result));
    }

    public static function colorProvider(): array
    {
        return [
            'inherit'                 => ['style="color: inherit"'],
            'not valid'               => ['style="color: rouge"'],
            'important'               => ['style="color: red !important"'],
            'important in a selector' => ['class="important"'],
        ];
    }

    public function testBorderColorWithSpaces(): void
    {
        $this->assertStringContainsString(self::RED, $this->getPdf('<div style="border: solid 1mm rgb(255, 0, 0)">a</div>'));
    }

    /**
     * Like in HTML, a value that is not valid is ignored: the tag keeps the style of its parent
     */
    #[DataProvider('inheritedStyleProvider')]
    public function testStyleOfTheParent(string $property, string $value, string $name, bool|string $expected): void
    {
        $parent = $property.': '.$value;

        $this->assertSame($expected, $this->analyseStyle($parent, $property.': inherit')[$name]);
        $this->assertSame($expected, $this->analyseStyle($parent, $property.': abc')[$name]);
    }

    public static function inheritedStyleProvider(): array
    {
        return [
            ['font-style', 'italic', 'font-italic', true],
            ['font-weight', 'bold', 'font-bold', true],
            ['text-align', 'center', 'text-align', 'center'],
            ['text-decoration', 'underline', 'font-underline', true],
            ['text-transform', 'uppercase', 'text-transform', 'uppercase'],
        ];
    }

    public function testLogicalAlignment(): void
    {
        $this->assertSame('left', $this->analyseStyle('text-align: center', 'text-align: start')['text-align']);
        $this->assertSame('right', $this->analyseStyle('text-align: end')['text-align']);
    }

    public function testUpperCaseKeywords(): void
    {
        $css = $this->analyseStyle('text-transform: Uppercase; text-decoration: Underline Line-Through');

        $this->assertSame('uppercase', $css['text-transform']);
        $this->assertTrue($css['font-underline']);
        $this->assertTrue($css['font-linethrough']);
        $this->assertFalse($css['font-overline']);
    }

    /**
     * Width of the top, right, bottom and left borders, in mm
     */
    #[DataProvider('borderProvider')]
    public function testBorderWidth(string $style, array $expected): void
    {
        $border = $this->analyseStyle('border: solid 1mm red; '.$style)['border'];

        $this->assertEqualsWithDelta(
            $expected,
            [$border['t']['width'], $border['r']['width'], $border['b']['width'], $border['l']['width']],
            0.001
        );
    }

    public static function borderProvider(): array
    {
        return [
            'no width'               => ['border-width: 0', [0, 0, 0, 0]],
            'no width on a side'     => ['border-top-width: 0', [0, 1, 1, 1]],
            'two widths'             => ['border-width: 2mm 0', [2, 0, 2, 0]],
            'three widths'           => ['border-width: 2mm  0  3mm', [2, 0, 3, 0]],
            'width not valid'        => ['border-width: abc', [1, 1, 1, 1]],
            'width in percent'       => ['border-width: 50%', [1, 1, 1, 1]],
            'negative width'         => ['border-width: -1mm', [1, 1, 1, 1]],
            'no style'               => ['border-style: none', [0, 0, 0, 0]],
            'hidden'                 => ['border-style: hidden', [0, 0, 0, 0]],
            'no style on a side'     => ['border-left-style: none', [1, 1, 1, 0]],
            'width after no style'   => ['border-style: none; border-width: 2mm', [0, 0, 0, 0]],
            'style after no style'   => ['border-style: none; border-top-style: solid', [1, 0, 0, 0]],
            'style not valid'        => ['border-style: abc', [1, 1, 1, 1]],
        ];
    }

    public function testBorderStyles(): void
    {
        $border = $this->analyseStyle('border: solid 1mm red; border-style: double dotted; border-left-style: dashed')['border'];

        $this->assertSame(
            ['double', 'dotted', 'double', 'dashed'],
            [$border['t']['type'], $border['r']['type'], $border['b']['type'], $border['l']['type']]
        );
    }

    /**
     * The ";" of an address does not end the declaration
     */
    #[DataProvider('imageProvider')]
    public function testImageInTheStyle(string $html): void
    {
        $data = base64_encode(file_get_contents(dirname(__DIR__) . '/Image/res/logo.png'));

        $this->assertStringContainsString('/Subtype /Image', $this->getPdf(sprintf($html, 'data:image/png;base64,'.$data)));
    }

    public static function imageProvider(): array
    {
        return [
            'attribute' => ['<div style="width: 20mm; background-image: url(%s); height: 20mm">a</div>'],
            'style tag' => ['<style>div {width: 20mm; background: url(\'%s\') no-repeat; height: 20mm}</style><div>a</div>'],
            'bullet'    => ['<ul style="list-style-image: url(%s)"><li>a</li></ul>'],
        ];
    }

    /**
     * Get the style of a tag, from the style attributes of its parents and of itself
     */
    private function analyseStyle(string ...$styles): array
    {
        $object = $this->getObject();
        $css = (new \ReflectionProperty($object, 'parsingCss'))->getValue($object);
        $tagParser = new TagParser(new TextParser());
        foreach ($styles as $style) {
            $properties = ['style' => $tagParser->parseStyle($style)];
            $css->save();
            $css->analyse('div', $properties);
        }

        return $css->value;
    }

    /**
     * The rules that start with "@" are ignored with their content, and the next rules are read
     *
     * @param string $style
     * @param string[] $expected
     */
    #[DataProvider('atRuleProvider')]
    public function testAtRule(string $style, array $expected): void
    {
        $object = $this->getObject();
        $css = (new \ReflectionProperty($object, 'parsingCss'))->getValue($object);
        $css->extractStyle('<style>'.$style.'</style>');

        $this->assertSame($expected, array_keys($css->css));
    }

    public static function atRuleProvider(): array
    {
        return [
            'charset'    => ['@charset "UTF-8"; .a {color: red} .b {color: red}', ['.a', '.b']],
            'two rules'  => ["@charset \"UTF-8\";\n@import url(x.css);\n.a {color: red}", ['.a']],
            'media'      => ['.a {color: red} @media print { .b {color: red} .c {color: red} } .d {color: red}', ['.a', '.d']],
            'empty'      => ['@media print {} .a {color: red}', ['.a']],
            'nested'     => ['@supports (x: y) { @media print { .a {color: red} } .b {color: red} } .c {color: red}', ['.c']],
            'font'       => ['@font-face { font-family: x; src: url(x.ttf) }.a{color: red}', ['.a']],
            'compact'    => ['.a{color:red}@media print{.b{color:red}}@page{margin:0}.c{color:red}', ['.a', '.c']],
            'in a value' => ['.a {background: url(http://me@example.com/a.png); color: red} .b {color: red}', ['.a', '.b']],
            'in a data'  => ['.a {font-family: "x"; background: url("@media.png")} .b {color: red}', ['.a', '.b']],
            'not closed' => ['.a {color: red} @media print { .b {color: red}', ['.a', '@media print']],
        ];
    }

    #[DataProvider('positionProvider')]
    public function testEmptyPosition(string $property): void
    {
        $result = $this->getPdf('<div style="position: absolute; '.$property.':; width: 20mm">content</div>');

        $this->assertStringContainsString('[(content)]', $result);
    }

    public static function positionProvider(): array
    {
        return [['top'], ['right'], ['bottom'], ['left']];
    }

    public function testLastBackground(): void
    {
        $object = $this->getObject();
        $css = (new \ReflectionProperty($object, 'parsingCss'))->getValue($object);
        $this->assertNull($css->getLastBackground());

        $css->value['background']['color'] = [255., 0., 0.];
        $css->save();
        $css->value['background']['color'] = [0., 0., 255.];

        $this->assertSame(
            ['color' => [255., 0., 0.], 'image' => null, 'position' => null, 'repeat' => null, 'size' => null],
            $css->getLastBackground()
        );
    }

    /**
     * The cells have the background of their row, except if they have their own one
     */
    #[DataProvider('rowBackgroundProvider')]
    public function testRowBackground(string $cellStyle, string $expected): void
    {
        $result = $this->getPdf('<table><tr style="background: #FF0000"><td style="'.$cellStyle.'">a</td></tr></table>');

        // the fill color used just before the clipping path and the rectangle of the cell
        $this->assertSame(1, preg_match_all('/([0-9. ]+) rg\nq [^\n]+\n[^\n]+ re f/', $result, $match));
        $this->assertSame($expected, $match[1][0]);
    }

    public static function rowBackgroundProvider(): array
    {
        return [
            'row'  => ['', '1.000000 0.000000 0.000000'],
            'cell' => ['background: #0000FF', '0.000000 0.000000 1.000000'],
        ];
    }

    /**
     * The expected value is the rotation matrix written in the PDF, null if there is no rotation
     */
    #[DataProvider('rotateProvider')]
    public function testRotate(string $angle, ?string $expected): void
    {
        $result = $this->getPdf('<div style="rotate: '.$angle.'; width: 20mm">a</div>');

        $this->assertSame((int) ($expected !== null), preg_match('/\nq\n(-?[01]\.000 -?[01]\.000 -?[01]\.000 -?[01]\.000) /', $result, $match));
        $this->assertSame($expected, $match[1] ?? null);
    }

    public static function rotateProvider(): array
    {
        return [
            ['90', '0.000 1.000 -1.000 0.000'],
            ['90.0', '0.000 1.000 -1.000 0.000'],
            ['-270', '0.000 1.000 -1.000 0.000'],
            ['180', '-1.000 0.000 -0.000 -1.000'],
            ['-180', '-1.000 0.000 -0.000 -1.000'],
            ['270', '-0.000 -1.000 1.000 -0.000'],
            ['-90', '-0.000 -1.000 1.000 -0.000'],
            ['0', null],
            ['45', null],
            ['abc', null],
            ['', null],
        ];
    }

    #[DataProvider('invalidNumberProvider')]
    public function testInvalidNumber(string $html): void
    {
        $this->assertStringContainsString(self::RED, $this->getPdf($html));
    }

    public static function invalidNumberProvider(): array
    {
        $draw = '<draw style="width: 20mm; height: 20mm">%s</draw>';

        return [
            'line-height'  => ['<p style="color: #FF0000; line-height: .">a</p>'],
            'fill-opacity' => [sprintf($draw, '<rect w="5mm" h="5mm" style="fill: #FF0000; fill-opacity: abc"></rect>')],
            'rotate'       => [sprintf($draw, '<g transform="rotate(abc)"><rect w="5mm" h="5mm" style="fill: #FF0000"></rect></g>')],
        ];
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $object->output('test.pdf', 'S');
    }
}

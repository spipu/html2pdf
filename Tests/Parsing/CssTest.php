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
use Spipu\Html2Pdf\Html2PdfInterface;
use Spipu\Html2Pdf\Parsing\Css;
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
     * The name of a property that is a number is ignored, like any unknown one
     */
    public function testNumericProperty(): void
    {
        $result = $this->getPdf('<style>p {100: red; color: #FF0000}</style><p style="7: a">a</p>');

        $this->assertStringContainsString(self::RED, $result);
    }

    #[DataProvider('displayProvider')]
    public function testDisplay(string $display, ?string $expected): void
    {
        $this->assertSame($expected, $this->analyseStyle('display: '.$display)['display']);
    }

    public static function displayProvider(): array
    {
        return [
            ['inline', 'inline'],
            ['block', 'block'],
            ['none', 'none'],
            ['unknown', null],
        ];
    }

    public function testFormStyle(): void
    {
        $css = $this->getCss($this->getObject());
        $css->save();
        $css->analyse('input', ['style' => ['color' => '#FF0000', 'border' => 'dashed 0.1mm #0000FF', 'font-size' => '5mm']]);

        $style = $css->getFormStyle();
        $this->assertSame([255., 0., 0.], $style['textColor']);
        $this->assertSame([0., 0., 255.], $style['strokeColor']);
        $this->assertSame('dashed', $style['borderStyle']);
        $this->assertSame(1, $style['lineWidth']);
        $this->assertSame(5., $style['textSize']);
    }

    public function testIdInUpperCase(): void
    {
        $this->assertStringContainsString(self::RED, $this->getPdf('<style>#Total {color: #FF0000}</style><p id="TOTAL">a</p>'));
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

    /**
     * Like in HTML, a border with a negative width is ignored: the previous one is kept
     */
    public function testNegativeBorder(): void
    {
        $border = $this->analyseStyle('border: solid 1mm red; border-top: dashed -1mm blue; border-left: dotted -2mm blue')['border'];
        foreach (['t', 'r', 'b', 'l'] as $side) {
            $this->assertSame(['type' => 'solid', 'width' => 1., 'color' => [255., 0., 0.]], $border[$side]);
        }

        $this->assertSame('none', $this->analyseStyle('border: solid -1mm red')['border']['t']['type']);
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
     * The keywords can be written in upper case
     */
    #[DataProvider('upperCaseProvider')]
    public function testUpperCase(string $style): void
    {
        $expected = $this->analyseStyle(strtolower($style));
        $this->setUp();

        $this->assertSame($expected, $this->analyseStyle($style));
    }

    public static function upperCaseProvider(): array
    {
        return [
            'border'            => ['BORDER: 1PX DASHED RED'],
            'border style'      => ['border: solid 1px red; border-left-style: DOTTED; border-top-style: NONE'],
            'border removed'    => ['border: solid 1px red; border-left: HIDDEN'],
            'background repeat' => ['background: RED NO-REPEAT'],
            'display'           => ['display: INLINE'],
            'float'             => ['float: RIGHT'],
            'font size'         => ['font-size: X-LARGE'],
            'margin'            => ['margin: AUTO'],
            'overflow'          => ['overflow: HIDDEN'],
            'position'          => ['position: RELATIVE; left: 10MM'],
            'vertical align'    => ['vertical-align: BOTTOM'],
        ];
    }

    public function testCaseIsKept(): void
    {
        $style = $this->analyseStyle('font-family: MyFont; background-image: url(Photo.PNG); list-style-image: url(Bullet.PNG)');

        $this->assertSame('MyFont', $style['font-family']);
        $this->assertSame('Photo.PNG', $style['background']['image']);
        $this->assertSame('url(Bullet.PNG)', $style['list-style-image']);
    }

    /**
     * A value that is not valid is ignored
     */
    public function testOpacity(): void
    {
        $opacities = ['0.5' => 0.5, '50%' => 0.5, '0' => 0., '-1' => 0., '150%' => 1., 'none' => 1., '1.2.3' => 1.];
        foreach ($opacities as $css => $expected) {
            $this->assertSame($expected, $this->analyseStyle('opacity: '.$css)['opacity']);
        }
    }

    private function getCss(Html2PdfInterface $object): Css
    {
        return (new \ReflectionProperty($object, 'document'))->getValue($object)->getParsingCss();
    }

    /**
     * Get the style of a tag, from the style attributes of its parents and of itself
     */
    private function analyseStyle(string ...$styles): array
    {
        $object = $this->getObject();
        $css = $this->getCss($object);
        $tagParser = new TagParser(new TextParser());
        foreach ($styles as $style) {
            $properties = ['style' => $tagParser->parseStyle($style)];
            $css->save();
            $css->analyse('div', $properties);
        }

        return $css->style;
    }

    /**
     * Position and size of a block in an absolute one of 100 mm x 50 mm: left, right, width, top, bottom, height
     */
    #[DataProvider('sidesProvider')]
    public function testOppositeSides(string $style, array $expected): void
    {
        $css = $this->analyseStyle('position: absolute; width: 100mm; height: 50mm', $style);

        $values = [];
        foreach (['left', 'right', 'width', 'top', 'bottom', 'height'] as $name) {
            $values[] = $css[$name];
        }
        $this->assertEqualsWithDelta($expected, $values, 0.05);
    }

    public static function sidesProvider(): array
    {
        $size = 'width: 40mm; height: 10mm; ';

        return [
            'left and right'        => ['position: absolute; '.$size.'left: 0; right: 0', [0, null, 40, null, null, 10]],
            'top and bottom'        => ['position: absolute; '.$size.'top: 0; bottom: 5mm', [null, null, 40, 0, null, 10]],
            'only right and bottom' => ['position: absolute; '.$size.'right: 0; bottom: 0', [null, 0, 40, null, 0, 10]],
            'relative'              => ['position: relative; '.$size.'left: 5mm; right: 5mm', [5, null, 40, null, null, 10]],
            'stretched width'       => ['position: absolute; left: 0; right: 10mm', [0, null, 90, null, null, 0]],
            'stretched height'      => ['position: absolute; width: 40mm; top: 5mm; bottom: 0', [null, null, 40, 5, null, 45]],
            'margins'               => ['position: absolute; left: 0; right: 0; margin: 0 10mm 0 5mm', [0, null, 85, null, null, 0]],
            'border and padding'    => ['position: absolute; left: 0; right: 0; border: solid 1mm; padding: 2mm', [0, null, 100, null, null, 0]],
            'no space'              => ['position: absolute; left: 60mm; right: 60mm', [60, null, 0, null, null, 0]],
            'turned'                => ['position: absolute; rotate: 90; left: 0; right: 0', [0, null, 0, null, null, 0]],
        ];
    }

    /**
     * The parent without position, between the two blocks, is not used
     */
    public function testSizeOfTheParentWithPosition(): void
    {
        $parents = ['position: relative; width: 100mm; height: 50mm', 'width: 30mm; height: 20mm'];

        $css = $this->analyseStyle(...$parents, ...['left: 0; right: 0; top: 0; bottom: 0; position: absolute']);
        $this->assertEqualsWithDelta([100, 50], [$css['width'], $css['height']], 0.05);

        // the position is written after the width that depends on it
        $css = $this->analyseStyle(...$parents, ...['width: 50%; height: 50%; position: absolute']);
        $this->assertEqualsWithDelta([50, 25], [$css['width'], $css['height']], 0.05);

        $css = $this->analyseStyle(...$parents, ...['width: 50%; height: 50%']);
        $this->assertEqualsWithDelta([15, 10], [$css['width'], $css['height']], 0.05);
    }

    /**
     * Some tags are opened in several steps, like li and th: they are only one tag for the selectors
     */
    #[DataProvider('selectorProvider')]
    public function testSelector(string $selector, string $html, bool $expected): void
    {
        $result = $this->getPdf('<style>'.$selector.' {color: #FF0000}</style><page>'.$html.'</page>');

        $isRed = str_contains(preg_replace('/\s+/', ' ', $result), self::RED.' BT');
        $this->assertSame($expected, $isRed);
    }

    public static function selectorProvider(): array
    {
        return [
            ['ol > li > b', '<ol><li><b>a</b></li></ol>', true],
            ['ul > li > ul > li', '<ul><li>a<ul><li>b</li></ul></li></ul>', true],
            ['li li', '<ul><li>a</li></ul>', false],
            ['table > tr > th', '<table><tr><th>a</th></tr></table>', true],
            ['table > td', '<table><tr><td>a</td></tr></table>', false],
            ['thead > tr > th', '<table><thead><tr><th>a</th></tr></thead><tr><td>b</td></tr></table>', true],
            ['.list > tr > td.a.b', '<table class="list"><tr><td class="b c a">a</td></tr></table>', true],
            ['.list > tr > td.a.b', '<table class="list"><tr><td class="a">a</td></tr></table>', false],
            ['div > div > pre', '<div><pre>a</pre></div>', false],
            ['page_header b', '<page_header><b>a</b></page_header>', true],
            ['page_footer > b', '<page_footer><b>a</b></page_footer>', true],
        ];
    }

    /**
     * Like in HTML, the priority of a rule depends on its selector, then on its position
     */
    #[DataProvider('priorityProvider')]
    public function testPriority(string $style): void
    {
        $result = $this->getPdf(
            '<style>'.$style.'</style><div class="p"><span id="i" class="a b">text</span></div>'
        );

        $this->assertStringContainsString(self::RED.' BT', preg_replace('/\s+/', ' ', $result));
    }

    public static function priorityProvider(): array
    {
        return [
            'last rule'              => ['.a {color: blue} .b {color: #FF0000}'],
            'repeated rule'          => ['.a {color: blue} .b {color: blue} .a {color: #FF0000}'],
            'id before a class'      => ['#i {color: #FF0000} .a {color: blue}'],
            'class before a tag'     => ['.a {color: #FF0000} span {color: blue}'],
            'two classes before one' => ['.a.b {color: #FF0000} .a {color: blue}'],
            'parent'                 => ['.p .a {color: #FF0000} .a {color: blue}'],
            'tag before *'           => ['span {color: #FF0000} * {color: blue}'],
            'direct parent'          => ['div > span {color: #FF0000} span {color: blue}'],
        ];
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
        $object->writeHTML('<style>'.$style.'</style>');
        $css = $this->getCss($object);

        $read = [];
        foreach (['.a', '.b', '.c', '.d'] as $selector) {
            $properties = ['class' => substr($selector, 1), 'style' => []];
            $css->save();
            $css->analyse('span', $properties);
            if ($css->style['color'] === [255., 0., 0.]) {
                $read[] = $selector;
            }
            $css->load();
        }

        $this->assertSame($expected, $read);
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
            'in a data'  => ['.a {font-family: "x"; background: url("@media.png"); color: red} .b {color: red}', ['.a', '.b']],
            'not closed' => ['.a {color: red} @media print { .b {color: red}', ['.a']],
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
        $css = $this->getCss($object);
        $this->assertNull($css->getLastBackground());

        $css->style['background']['color'] = [255., 0., 0.];
        $css->save();
        $css->style['background']['color'] = [0., 0., 255.];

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

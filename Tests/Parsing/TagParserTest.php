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
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Parsing\Node;
use Spipu\Html2Pdf\Tests\TestCase\TagParserTestCase;

class TagParserTest extends TagParserTestCase
{
    /**
     * mock of prepareTxt method
     */
    public function mockPrepareTxt(string $txt, bool $spaces = true): string
    {
        return $txt;
    }

    #[DataProvider('tagAttributesProvider')]
    public function testExtractTagAttributes(string $code, array $expected): void
    {
        $result = $this->parser->extractTagAttributes($code);

        $this->assertEquals($expected, $result);
    }

    public static function tagAttributesProvider(): array
    {
        return [
            ['attr=value', ['attr' => 'value']],
            ['attr="value"', ['attr' => 'value']],
            ['attr=\'value\'', ['attr' => 'value']],
            ['attr="value with spaces"', ['attr' => 'value with spaces']],
            ['attr="value with \'quotes"', ['attr' => 'value with \'quotes']],
            ['my attr="value"', ['attr' => 'value']],
            ['attr1=val1 attr2="value2"', ['attr1' => 'val1', 'attr2' => 'value2']],
            ['href="page.php?width=300&id=5"', ['href' => 'page.php?width=300&id=5']],
            ["alt='a=b' title=\"c='d'\"", ['alt' => 'a=b', 'title' => "c='d'"]],
            ['data-height="40" title="a"', ['data-height' => '40', 'title' => 'a']],
            ['src="data:image/png;base64,AA=="', ['src' => 'data:image/png;base64,AA==']],
            ['width="20" width="10"', ['width' => '20']],
            ['width=10 width="20"', ['width' => '10']],
            ["width='10' width=20", ['width' => '10']],
        ];
    }

    #[DataProvider('booleanAttributesProvider')]
    public function testBooleanAttributes(string $code, array $expected): void
    {
        $this->assertSame($expected, $this->parser->extractTagAttributes($code));
    }

    public static function booleanAttributesProvider(): array
    {
        return [
            'checked'            => ['<input checked>', ['checked' => 'checked']],
            'multiple'           => ['<select multiple>', ['multiple' => 'multiple']],
            'readonly'           => ['<input readonly>', ['readonly' => 'readonly']],
            'upper case'         => ['<INPUT READONLY>', ['readonly' => 'readonly']],
            'auto closed'        => ['<input checked/>', ['checked' => 'checked']],
            'auto closed, space' => ['<input checked />', ['checked' => 'checked']],
            'new line'           => ["<input\nchecked\n>", ['checked' => 'checked']],
            'two attributes'     => ['<input checked readonly>', ['checked' => 'checked', 'readonly' => 'readonly']],
            'before a value'     => ['<input checked name="a">', ['name' => 'a', 'checked' => 'checked']],
            'after a value'      => ['<input name="a" checked>', ['name' => 'a', 'checked' => 'checked']],
            'after single quote' => ["<input name='a' checked>", ['name' => 'a', 'checked' => 'checked']],
            'after no quote'     => ['<input name=a checked>', ['name' => 'a', 'checked' => 'checked']],
            'without space'      => ['<input name="a"checked>', ['name' => 'a', 'checked' => 'checked']],
            'with a value'       => ['<input readonly="false">', ['readonly' => 'false']],
            'value and alone'    => ['<input readonly="false" readonly>', ['readonly' => 'false']],
            'in a value'         => ['<input value="not readonly or checked">', ['value' => 'not readonly or checked']],
            'in a single quote'  => ["<input value='a \"readonly b'>", ['value' => 'a "readonly b']],
            'is the value'       => ['<input name=checked>', ['name' => 'checked']],
            'spaces around ='    => ['<input value = "a readonly b">', []],
            'in another name'    => ['<input data-checked checkeds>', []],
            'tag name'           => ['<checked>', []],
            'other attribute'    => ['<a href>', []],
        ];
    }

    /**
     * Test if a bad tag is detected
     */
    public function testAnalyzeTagBadTag(): void
    {
        $this->expectException(HtmlParsingException::class);
        $this->parser->analyzeTag('test');
    }

    /**
     * Test basic open, close, autoclose tags
     */
    public function testBasicTags(): void
    {
        $result = $this->parser->analyzeTag('<my_tag/>');

        $this->assertTrue($result instanceof Node);
        $this->assertSame('my_tag', $result->getName());
        $this->assertSame(true, $result->isAutoClose());
        $this->assertSame(false, $result->isClose());

        $result->setLine(10);
        $this->assertSame(10, $result->getLine());

        $result->setParam('attr', 'value');
        $this->assertSame('value', $result->getParam('attr'));

        $result = $this->parser->analyzeTag('<my_tag>');

        $this->assertSame('my_tag', $result->getName());
        $this->assertSame(false, $result->isAutoClose());
        $this->assertSame(false, $result->isClose());
        $this->assertSame(['style' => [], '#num' => 0], $result->getParams());
        $this->assertSame('default', $result->getParam('attr', 'default'));

        $result = $this->parser->analyzeTag('</my_tag>');

        $this->assertSame('my_tag', $result->getName());
        $this->assertSame(false, $result->isAutoClose());
        $this->assertSame(true, $result->isClose());

    }

    /**
     * Test styles
     */
    public function testAnalyzeAttributes(): void
    {
        $result = $this->parser->analyzeTag('<img src="my_src" alt="my alt"/>');
        $this->assertSame('my_src', $result->getParam('src'));
        $this->assertSame('my alt', $result->getParam('alt'));

        $result = $this->parser->analyzeTag('<a href="my_src" title="my title"/>');
        $this->assertSame('my_src', $result->getParam('href'));
        $this->assertSame('my title', $result->getParam('title'));

        $result = $this->parser->analyzeTag('<a href="page.php?width=300">');
        $this->assertSame('page.php?width=300', $result->getParam('href'));
        $this->assertNull($result->getStyle('width'));

        $result = $this->parser->analyzeTag('<div title="width=300" data-height="40">');
        $this->assertNull($result->getStyle('width'));
        $this->assertNull($result->getStyle('height'));

        $result = $this->parser->analyzeTag('<td width="20" width="80">');
        $this->assertSame('20px', $result->getStyle('width'));

        $result = $this->parser->analyzeTag('<input type="text" value="my value" class="my_class" />');
        $this->assertSame('text', $result->getParam('type'));
        $this->assertSame('my value', $result->getParam('value'));
        $this->assertSame('my_class', $result->getParam('class'));

        $result = $this->parser->analyzeTag('<my_tag width="10" height="20" align="center" valign="bottom" bgcolor="red">');
        $this->assertSame('10px', $result->getStyle('width'));
        $this->assertSame('20px', $result->getStyle('height'));
        $this->assertSame('center', $result->getStyle('text-align'));
        $this->assertSame('bottom', $result->getStyle('vertical-align'));
        $this->assertSame('red', $result->getStyle('background'));

        $result = $this->parser->analyzeTag('<img align="right">');
        $this->assertSame('right', $result->getStyle('float'));

        $result = $this->parser->analyzeTag('<table cellpadding="1" cellspacing="2">');
        $this->assertSame('1px', $result->getParam('cellpadding'));
        $this->assertSame('2px', $result->getParam('cellspacing'));

        $result = $this->parser->analyzeTag('<td rowspan="0" colspan="2px">');
        $this->assertSame(1, $result->getParam('rowspan'));
        $this->assertSame(2, $result->getParam('colspan'));

        $result = $this->parser->analyzeTag('<td rowspan="5000000" colspan="99999999999999999999">');
        $this->assertSame(1000, $result->getParam('rowspan'));
        $this->assertSame(1000, $result->getParam('colspan'));

        $result = $this->parser->analyzeTag('<my_tag color="red">');
        $this->assertSame('red', $result->getParam('color'));
        $this->assertNull($result->getStyle('color'));

        $result = $this->parser->analyzeTag('<font color="red">');
        $this->assertNull($result->getParam('color'));
        $this->assertSame('red', $result->getStyle('color'));
    }

    /**
     * Test borders
     */
    public function testBorders(): void
    {
        $result = $this->parser->analyzeTag('<div border="1" bordercolor="red" />');

        $this->assertSame('div', $result->getName());
        $this->assertSame('solid 1px red', $result->getParam('border'));
        $this->assertSame('solid 1px red', $result->getStyle('border'));

        $result = $this->parser->analyzeTag('<div border="0" bordercolor="red" />');

        $this->assertSame('div', $result->getName());
        $this->assertSame('none', $result->getParam('border'));
        $this->assertSame('none', $result->getStyle('border'));
    }

    /**
     * Test levels
     */
    public function testLevels(): void
    {
        $result = $this->parser->analyzeTag('<basic_tag>');
        $this->assertSame(0, $result->getParam('#num'));

        $result = $this->parser->analyzeTag('<table>');
        $this->assertSame(1, $result->getParam('#num'));

        $result = $this->parser->analyzeTag('<ol>');
        $this->assertSame(2, $result->getParam('#num'));

        $result = $this->parser->analyzeTag('<ul>');
        $this->assertSame(3, $result->getParam('#num'));

        $result = $this->parser->analyzeTag('</ul>');
        $this->assertSame('ul', $result->getName());
        $this->assertSame(3, $result->getParam('#num'));

        $result = $this->parser->analyzeTag('</ol>');
        $this->assertSame(2, $result->getParam('#num'));

        $result = $this->parser->analyzeTag('</table>');
        $this->assertSame(1, $result->getParam('#num'));

        $result = $this->parser->analyzeTag('<basic_tag>');
        $this->assertSame(0, $result->getParam('#num'));
    }
}

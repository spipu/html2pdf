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

class FormTest extends AbstractTest
{
    public function testEmptyTextarea(): void
    {
        $this->assertStringContainsString('/T (comment)', $this->getPdf('<textarea name="comment"></textarea>'));
    }

    public function testEmptyOption(): void
    {
        $this->assertStringContainsString('/T (age)', $this->getPdf('<select name="age"><option value="1"></option></select>'));
    }

    public function testOptionsWithoutValue(): void
    {
        $result = $this->getPdf('<select name="age"><option>one</option><option>two</option></select>');

        $this->assertStringContainsString('/Opt [ (one) (two)]', $result);
    }

    /**
     * The default size is used
     */
    public function testInvalidSizes(): void
    {
        $result = $this->getPdf(
            '<textarea name="comment" cols="abc" rows=""></textarea><select name="age" size="abc"><option value="1">one</option></select>'
        );

        $this->assertStringContainsString('/T (comment)', $result);
        $this->assertStringContainsString('/T (age)', $result);
    }

    /**
     * The first bit of the field flags (Ff) is the read only one
     */
    #[DataProvider('readOnlyProvider')]
    public function testReadOnly(string $html, bool $expected): void
    {
        $this->assertSame(1, preg_match('/\/Ff (\d+)/', $this->getPdf($html), $match));
        $this->assertSame($expected, ((int) $match[1] & 1) === 1);
    }

    public static function readOnlyProvider(): array
    {
        $values = [
            'none'     => ['', false],
            'alone'    => ['readonly', true],
            'readonly' => ['readonly="readonly"', true],
            'true'     => ['readonly="true"', true],
            'TRUE'     => ['readonly="TRUE"', true],
            '1'        => ['readonly="1"', true],
            'empty'    => ['readonly=""', true],
            'false'    => ['readonly="false"', false],
            'FALSE'    => ['readonly="FALSE"', false],
            '0'        => ['readonly="0"', false],
        ];

        $cases = [];
        foreach ($values as $name => [$attribute, $expected]) {
            $cases['input '.$name] = ['<input type="text" name="field" '.$attribute.'>', $expected];
            $cases['textarea '.$name] = ['<textarea name="field" '.$attribute.'>text</textarea>', $expected];
        }

        return $cases;
    }

    #[DataProvider('booleanAttributeProvider')]
    public function testBooleanAttribute(string $html, string $attribute, string $expected): void
    {
        $this->assertStringNotContainsString($expected, $this->getPdf(sprintf($html, '')));

        $this->setUp();
        $this->assertStringContainsString($expected, $this->getPdf(sprintf($html, $attribute)));

        $this->setUp();
        $this->assertStringContainsString($expected, $this->getPdf(sprintf($html, $attribute.'="'.$attribute.'"')));
    }

    public static function booleanAttributeProvider(): array
    {
        return [
            'checkbox' => ['<input type="checkbox" name="field" value="val" %s>', 'checked', '/AS /Yes'],
            'radio'    => ['<input type="radio" name="field" value="val" %s>', 'checked', '/AS /val'],
            'select'   => ['<select name="field" %s><option value="1">one</option></select>', 'multiple', '/Ff 2097152'],
        ];
    }

    /**
     * The measure of the table must not count the fields
     */
    public function testAutomaticNamesInTable(): void
    {
        $result = $this->getPdf('<table><tr><td><input type="text"></td><td><input type="text"></td></tr></table>');

        $this->assertStringContainsString('/T (champs_pdf_1)', $result);
        $this->assertStringContainsString('/T (champs_pdf_2)', $result);
        $this->assertStringNotContainsString('/T (champs_pdf_3)', $result);
    }

    /**
     * The fields of a form have no border in the CSS: their size must not raise a PHP warning
     */
    #[DataProvider('fieldSizeProvider')]
    public function testFieldSize(string $html): void
    {
        set_error_handler(static function (int $level, string $message): bool {
            throw new \ErrorException($message, 0, $level);
        });
        try {
            $result = $this->getPdf($html);
        } finally {
            restore_error_handler();
        }

        $this->assertStringContainsString('/T (field)', $result);
    }

    public static function fieldSizeProvider(): array
    {
        return [
            'input width'     => ['<input type="text" name="field" style="width: 60mm">'],
            'input height'    => ['<input type="text" name="field" style="height: 10mm">'],
            'textarea width'  => ['<textarea name="field" style="width: 60mm; height: 20mm"></textarea>'],
            'select width'    => ['<select name="field" style="width: 40mm"><option value="1">one</option></select>'],
        ];
    }

    /**
     * Like in HTML, a drop-down list selects its first option, or the selected one, and keeps the values of its options
     */
    #[DataProvider('selectionProvider')]
    public function testSelection(string $html, string $expected): void
    {
        $result = $this->getPdf($html);

        $this->assertStringContainsString('/Opt [ [(v1) (one)] [(v2) (two)] [(v3) (three)]]', $result);
        $this->assertStringContainsString($expected, $result);
    }

    public static function selectionProvider(): array
    {
        $options = '<option value="v1">one</option><option value="v2"%s>two</option><option value="v3"%s>three</option>';

        return [
            'first option'     => ['<select name="s">' . sprintf($options, '', '') . '</select>', '/V (v1) /DV (v1)'],
            'selected option'  => ['<select name="s">' . sprintf($options, ' selected', '') . '</select>', '/V (v2) /DV (v2)'],
            'selected="true"'  => ['<select name="s">' . sprintf($options, ' selected="true"', '') . '</select>', '/V (v2) /DV (v2)'],
            'list'             => ['<select name="s" size="3">' . sprintf($options, ' selected', '') . '</select>', '/I [1 ]'],
            'multiple list'    => ['<select name="s" multiple>' . sprintf($options, ' selected', ' selected') . '</select>', '/I [1 2 ]'],
        ];
    }

    /**
     * A list without selected option has no value, and TCPDF can not write the value of a multiple list
     */
    public function testSelectionWithoutValue(): void
    {
        $result = $this->getPdf('<select name="a" size="2"><option>one</option></select><select name="b" multiple><option selected>one</option></select>');

        $this->assertStringNotContainsString('/V (', $result);
        $this->assertStringNotContainsString('/V [', $result);
    }

    /**
     * A drop-down list displays only its selected option
     */
    public function testDropDownAppearance(): void
    {
        $result = $this->getPdf('<select name="s"><option>one</option><option selected>two</option><option>three</option></select>');

        // the options are only in the list of the options, and the selected one is drawn
        $this->assertSame(1, substr_count($result, '(three)'));
        $this->assertStringContainsString('[(two)] TJ', $result);
        $this->assertStringNotContainsString('[(one)] TJ', $result);
    }

    #[DataProvider('checkedProvider')]
    public function testChecked(string $checked, string $expected): void
    {
        $this->assertStringContainsString($expected, $this->getPdf('<input type="checkbox" name="c" ' . $checked . '>'));
    }

    public static function checkedProvider(): array
    {
        return [
            'without value' => ['checked', '/V /Yes'],
            'checked'       => ['checked="checked"', '/V /Yes'],
            'true'          => ['checked="true"', '/V /Yes'],
            'false'         => ['checked="false"', '/V /Off'],
            'absent'        => ['', '/V /Off'],
        ];
    }

    /**
     * A thin CSS border is kept: TCPDF wants a whole number of points
     */
    public function testBorder(): void
    {
        $result = $this->getPdf('<select name="s" style="border: solid 1px #000"><option>one</option></select>');

        $this->assertStringContainsString('/BS << /Type /Border /W 1 /S /S >>', $result);
    }

    /**
     * The CSS size of a textarea has priority over its cols and rows attributes
     */
    public function testTextareaSize(): void
    {
        $result = $this->getPdf('<textarea name="t" cols="10" rows="2" style="width: 100mm; height: 30mm"></textarea>');

        $this->assertSame(1, preg_match('/\/Rect \[([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+)\]/', $result, $match));
        $this->assertEqualsWithDelta(100., ((float) $match[3] - (float) $match[1]) * 25.4 / 72., 0.01);
        $this->assertEqualsWithDelta(30., ((float) $match[4] - (float) $match[2]) * 25.4 / 72., 0.01);
    }

    /**
     * Like in HTML, a list and a textarea have their bottom on the baseline of the text
     */
    public function testBaselineAlignment(): void
    {
        $rects = $this->getRects('text <select name="l" size="5"><option>one</option></select> <textarea name="t" rows="2"></textarea>');

        $this->assertEqualsWithDelta($rects['l'][1], $rects['t'][1], 0.01);
    }

    /**
     * The vertical-align of a field moves it on the baseline of its line, that is the bottom of the list.
     * The line height of the text is 10.8 pt: the text is 8.64 pt above the baseline, and 2.16 pt below it
     *
     * $edge 1 for the bottom of the field, 3 for its top
     * $expected position of this edge from the baseline, in pt
     */
    #[DataProvider('verticalAlignProvider')]
    public function testVerticalAlign(string $align, int $edge, float $expected): void
    {
        $html = 'text <select name="l" size="5"><option>one</option></select> '
            . '<input type="text" name="t" style="height: 8mm; vertical-align: ' . $align . '">';
        $rects = $this->getRects($html);

        $this->assertEqualsWithDelta($expected, $rects['t'][$edge] - $rects['l'][1], 0.01);
    }

    public static function verticalAlignProvider(): array
    {
        $height = 8. * 72. / 25.4;

        return [
            'baseline: the text of the field on the baseline' => ['baseline', 1, 3.24 - $height / 2.],
            'middle'                                         => ['middle', 1, 3.24 - $height / 2.],
            'top: on the top of the text'                    => ['top', 3, 8.64],
            'text-top'                                       => ['text-top', 3, 8.64],
            'bottom: on the bottom of the text'              => ['bottom', 1, -2.16],
            'text-bottom'                                    => ['text-bottom', 1, -2.16],
        ];
    }

    /**
     * @return array<string, float[]> the rectangle of each field (x1, y1, x2, y2, from the bottom of the page), by name
     */
    private function getRects(string $html): array
    {
        preg_match_all('/\/Rect \[([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+)\].*?\/T \(([^)]*)\)/s', $this->getPdf($html), $matches, PREG_SET_ORDER);

        $rects = [];
        foreach ($matches as $match) {
            $rects[$match[5]] = array_map('floatval', array_slice($match, 1, 4));
        }

        return $rects;
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $this->removeNullBytes($object->output('test.pdf', 'S'));
    }

    /**
     * The texts of the PDF are in UTF-16
     */
    private function removeNullBytes(string $text): string
    {
        return str_replace(["\xFE\xFF", "\0"], '', $text);
    }
}

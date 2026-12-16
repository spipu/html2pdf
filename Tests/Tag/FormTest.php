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

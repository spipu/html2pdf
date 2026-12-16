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

namespace Spipu\Html2Pdf\Tests\Tag;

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

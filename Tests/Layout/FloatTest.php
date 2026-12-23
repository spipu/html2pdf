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

namespace Spipu\Html2Pdf\Tests\Layout;

use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Margins of the text next to a floating image: 30 mm wide, on a page with a left margin of 5 mm
 */
class FloatTest extends AbstractTest
{
    private const float NEXT_TO_FLOAT = 35.;
    private const float NO_FLOAT = 5.;

    /**
     * The position of the paragraph is not exactly the one of the image: the float must be found anyway
     */
    public function testParagraphAfterLineBreak(): void
    {
        $positions = $this->getTextPositions('<page>intro<br>' . $this->getImage() . '<p>first</p></page>');

        $this->assertEqualsWithDelta(self::NEXT_TO_FLOAT, $positions['first'], 0.01);
    }

    /**
     * A paragraph that ends on the next page does not bring the float of the previous page
     */
    public function testNoFloatOnTheNextPage(): void
    {
        $paragraphs = '';
        for ($number = 1; $number <= 80; $number++) {
            $paragraphs .= '<p>text' . $number . '</p>';
        }
        $positions = $this->getTextPositions('<page>' . $this->getImage() . $paragraphs . '</page>');

        $this->assertEqualsWithDelta(self::NEXT_TO_FLOAT, $positions['text1'], 0.01);
        for ($number = 10; $number <= 80; $number++) {
            $this->assertEqualsWithDelta(self::NO_FLOAT, $positions['text' . $number], 0.01, 'text' . $number);
        }
    }

    private function getImage(): string
    {
        return '<img src="' . dirname(__DIR__, 2) . '/examples/res/off.png" style="float: left; width: 30mm">';
    }

    /**
     * Position X in mm of each text
     *
     * @return array<string, float>
     */
    private function getTextPositions(string $html): array
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);
        preg_match_all('/BT ([\d.]+) [\d.]+ Td \[\((?!Powered by TCPDF)(.*)\)\] TJ/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        $positions = [];
        foreach ($matches as $match) {
            $positions[$match[2]] = (float) $match[1] * 25.4 / 72;
        }

        return $positions;
    }
}

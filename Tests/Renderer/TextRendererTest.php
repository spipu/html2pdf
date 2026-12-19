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

namespace Spipu\Html2Pdf\Tests\Renderer;

use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Parsing\Node;
use Spipu\Html2Pdf\Tests\AbstractTest;

class TextRendererTest extends AbstractTest
{
    /**
     * The lines written before a page break are used to calculate the width of the text
     */
    public function testWidthOfTextOnSeveralPages(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text</page>');
        $layout = (new \ReflectionProperty($object, 'layout'))->getValue($object);

        // one word by line: with one of these numbers of lines, the last word is alone on the second page
        $word = str_repeat('w', 75);
        $nbPages = [];
        for ($nbLines = 50; $nbLines < 80; $nbLines++) {
            $text = str_repeat($word.' ', $nbLines).'end of the text';
            $size = $layout->measure([new Node(Node::TEXT, ['#txt' => $text], false)]);

            $nbPages[] = $size->nbPages;
            $this->assertGreaterThan(180., $size->width, $nbLines.' lines');
        }

        $this->assertSame([1, 2], array_values(array_unique($nbPages)));
    }

    /**
     * Like in HTML, a line is not cut between two tags, only on a space: the formula stays on one line.
     * With these lengths, the end of the line was after "C2SO", after "C2", and after "C"
     */
    #[DataProvider('gluedWordProvider')]
    public function testGluedWord(int $length): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML(
            '<page><p style="width: 150mm">' . str_repeat('x', $length) . ' yyyyyyyy C<sub>2</sub>SO<sub>4</sub> is strong</p></page>'
        );
        $result = $object->output('test.pdf', 'S');

        // the text that ends with "C", and the "SO" between the two sub tags, are on the same line
        $this->assertSame(1, preg_match('/ ([\d.]+) Td \[\([^)]*C\)\] TJ/', $result, $start));
        $this->assertSame(1, preg_match('/ ([\d.]+) Td \[\(SO\)\] TJ/', $result, $middle));
        $this->assertSame($start[1], $middle[1]);

        // and the two sub tags too
        $this->assertSame(1, preg_match('/ ([\d.]+) Td \[\(2\)\] TJ/', $result, $firstSub));
        $this->assertSame(1, preg_match('/ ([\d.]+) Td \[\(4\)\] TJ/', $result, $lastSub));
        $this->assertSame($firstSub[1], $lastSub[1]);
    }

    public static function gluedWordProvider(): array
    {
        return [
            'cut after C2SO' => [70],
            'cut after C2'   => [72],
            'cut after C'    => [74],
        ];
    }
}

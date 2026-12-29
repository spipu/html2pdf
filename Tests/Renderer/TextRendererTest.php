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
        $layout = (new \ReflectionProperty($object, 'document'))->getValue($object)->getLayout();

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

    /**
     * Like in HTML, the space before a tag stays out of it, and the space at the end of a line is not drawn
     *
     * @param string[] $expected
     */
    #[DataProvider('spacesProvider')]
    public function testSpacesAroundInlineTags(string $html, array $expected): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>' . $html . '</page>');
        preg_match_all('/ Td \[\((.*?)\)\] TJ/', $object->output('test.pdf', 'S'), $matches);

        $this->assertSame($expected, $matches[1]);
    }

    public static function spacesProvider(): array
    {
        return [
            'before a tag'          => ['a <u>b</u> c', ['a ', 'b', ' c']],
            'before and in a tag'   => ['a <u> b </u> c', ['a ', 'b ', 'c']],
            'end of a line'         => ['<div style="width: 30mm">aaaa <u>bbbb </u>cccccccccccc</div>', ['aaaa ', 'bbbb', 'cccccccccccc']],
            'after an inline block' => [
                '<div style="width: 40mm"><u>aa <div style="display: inline; width: 8mm">x</div> bbbb </u>cccccccccccccc</div>',
                ['aa', 'x', 'bbbb', 'cccccccccccccc'],
            ],
            'only a space'          => ['<div style="width: 30mm"><b>aaaa</b> <u>bbbbbbbbbbbbbb</u></div>', ['aaaa', 'bbbbbbbbbbbbbb']],
            'too large word'        => ['<div style="width: 30mm">aa <u>bbbbbbbbbbbbbbbbbbbbbbbb</u></div>', ['aa', 'bbbbbbbbbbbbbbbbbbbbbbbb']],
        ];
    }

    /**
     * Like a word in only one tag, it goes over the margin, but the block keeps its width
     */
    public function testBlockWithTooLargeGluedWord(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text</page>');
        $layout = (new \ReflectionProperty($object, 'document'))->getValue($object)->getLayout();

        $codes = [];
        for ($index = 0; $index < 4; $index++) {
            $codes[] = new Node(Node::TEXT, ['#txt' => str_repeat('w', 40)], false);
        }

        $this->assertEqualsWithDelta(210., $layout->measure($codes)->width, 0.01);
    }

    /**
     * The width of the cell is the one of its content: the text is not cut
     */
    #[DataProvider('blockStyleProvider')]
    public function testTextOfBlockInCellWithoutWidth(string $style): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><table><tr><td><div style="' . $style . '">some words</div>text</td></tr></table></page>');

        $this->assertStringContainsString('[(some words)] TJ', $object->output('test.pdf', 'S'));
    }

    public static function blockStyleProvider(): array
    {
        return [
            'without border' => [''],
            'with a border'  => ['border: solid 2mm red; padding: 1mm'],
        ];
    }

    /**
     * Every text stays inside the page, or inside its block
     *
     * @param array<int, array{0: float, 1: string}> $expected position X in mm, and text
     */
    #[DataProvider('lineCutProvider')]
    public function testLineCut(string $html, array $expected): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page backleft="5mm" backright="5mm">' . $html . '</page>');
        preg_match_all('/BT ([\d.]+) [\d.]+ Td \[\((.*?)\)\] TJ/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        $texts = array_map(static fn (array $match): array => [round((float) $match[1] * 25.4 / 72), $match[2]], $matches);
        $this->assertSame($expected, $texts);
    }

    public static function lineCutProvider(): array
    {
        $words = trim(str_repeat('some words ', 12));
        $tenTimes = trim(str_repeat('some words ', 10));
        $image = '<img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif" style="float: %s; height: 10mm; width: %dmm">';
        $word = str_repeat('x', 15);

        return [
            'cell without width'     => ["<table><tr><td>$words</td></tr></table>", [[6., $tenTimes], [6., 'some words some words']]],
            'div in this cell'       => ["<table><tr><td><div>$words</div></td></tr></table>", [[6., "$tenTimes some"], [6., 'words some words']]],
            'under a wide float'     => ['<div style="width: 40mm">' . sprintf($image, 'left', 40) . 'some words</div>', [[5., 'some words']]],
            'word under a float'     => ['<div style="width: 40mm">' . sprintf($image, 'left', 20) . "a $word</div>", [[25., 'a'], [5., $word]]],
            'word glued to bookmark' => [
                '<div style="width: 40mm">aaaa bbbb cccc<bookmark title="a" level="0"></bookmark>dddddddd</div>',
                [[5., 'aaaa bbbb'], [5., 'cccc'], [12., 'dddddddd']],
            ],
            'cut before a nobreak'   => ['<div style="width: 40mm">aaaa bbbb cccc<nobreak>dddddddd</nobreak></div>', [[5., 'aaaa bbbb cccc'], [5., 'dddddddd']]],
            'space after large word' => ['<div style="width: 40mm">' . $word . '<b>' . $word . '</b> <i>a</i></div>END', [[5., $word], [31., $word], [5., 'a'], [5., 'END']]],
            'large word with indent' => ['<p style="width: 40mm; text-indent: 10mm">' . $word . $word . ' a</p>', [[15., $word . $word], [5., 'a']]],
        ];
    }

    /**
     * A small text at the end of a justified line does not go over the margin: it goes to the next line
     */
    #[DataProvider('nobreakProvider')]
    public function testBlockNextToNobreakStartsNewLine(string $html): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);
        preg_match_all('/BT [\d.]+ ([\d.]+) Td \[\((first|second)\)\] TJ/', $object->output('test.pdf', 'S'), $matches);

        $this->assertSame(['first', 'second'], $matches[2]);
        // the font size is 10pt
        $this->assertGreaterThan(10., (float) $matches[1][0] - (float) $matches[1][1]);
    }

    public static function nobreakProvider(): array
    {
        return [
            'block in the nobreak'    => ['first<nobreak><div>second</div></nobreak>'],
            'block after the nobreak' => ['<nobreak>first</nobreak><div>second</div>'],
        ];
    }

    public function testJustifiedLineBeforeSmallText(): void
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML(
            '<page><p style="text-align: justify; width: 40mm">quvmlr nhmdbd c no <sub>thxvaku word</sub> dywtr skmb o</p></page>'
        );
        preg_match_all('/([\d.]+) [\d.]+ Td \[\((.*?)\)\] TJ/', $object->output('test.pdf', 'S'), $matches);

        $positions = array_combine($matches[2], $matches[1]);
        $this->assertSame($positions['quvmlr nhmdbd c no'], $positions['thxvaku word']);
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

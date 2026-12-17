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
use Spipu\Html2Pdf\Html2Pdf;
use Spipu\Html2Pdf\Tests\AbstractTest;

/**
 * Div Tag test
 */
class DivTest extends AbstractTest
{
    /**
     * test No Break
     */
    public function testNoBreak(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div>Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(1, $object->getNbPages());
    }

    /**
     * test Break Before
     */
    public function testBreakBefore(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div style="page-break-before:always">Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(2, $object->getNbPages());
    }

    /**
     * test Break After
     */
    public function testBreakAfter(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div style="page-break-after:always">Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(2, $object->getNbPages());
    }


    /**
     * test Break before and After
     */
    public function testBreakBeforeAndAfter(): void
    {
        $html = '<p>First Tag</p>';
        $html.= '<div style="page-break-before:always; page-break-after:always">Second Tag</div>';
        $html.= '<p>Third Tag</p>';

        $object = $this->getObject();
        $object->writeHTML($html);
        $result = $object->output('test.pdf', 'S');

        $this->assertNotEmpty($result);
        $this->assertSame(3, $object->getNbPages());
    }

    /**
     * The block is compared with the same one at a known place: at the start of a line, and not aligned by its parent
     */
    #[DataProvider('blockPositionProvider')]
    public function testBlockPosition(string $html, string $expectedHtml): void
    {
        $this->assertSame($this->getPositions($expectedHtml), $this->getPositions($html));
    }

    public static function blockPositionProvider(): array
    {
        return [
            'after a text' => [
                'text<div style="text-align:right">block</div>',
                'text<br><div style="text-align:right">block</div>',
            ],
            'with a big font, after a text' => [
                'text<div style="font-size:30pt">block</div>',
                'text<br><div style="font-size:30pt">block</div>',
            ],
            'pre with a big line height, after a text' => [
                'text<pre style="line-height:20mm">block</pre>',
                'text<br><pre style="line-height:20mm">block</pre>',
            ],
            'pre with a relative font size' => [
                '<pre style="font-size:200%">block</pre>',
                '<pre style="font-size:20pt">block</pre>',
            ],
            'pre with margins' => [
                '<pre style="margin:10mm">block</pre>',
                '<div style="margin:10mm;font-family:courier;vertical-align:middle">block</div>',
            ],
            'after a bold text and a space' => [
                '<b>text</b> <div>block</div>',
                '<b>text</b><br><div>block</div>',
            ],
            'relative, after a text' => [
                'text<div style="position:relative;left:5mm">block</div>',
                'text<br><div style="position:relative;left:5mm">block</div>',
            ],
            'in a cell aligned on the right' => [
                '<table><tr><td style="width:60mm;text-align:right"><div>block</div></td></tr></table>',
                '<table><tr><td style="width:60mm"><div style="text-align:right">block</div></td></tr></table>',
            ],
            'in a centered block' => [
                '<div style="width:60mm;text-align:center"><div>block</div></div>',
                '<div style="width:60mm"><div style="text-align:center">block</div></div>',
            ],
            'smaller than its parent aligned on the right' => [
                '<div style="width:60mm;text-align:right"><div style="width:20mm">block</div></div>',
                '<div style="width:60mm"><div style="width:20mm;text-align:right">block</div></div>',
            ],
            'fieldset after a text' => [
                'text<fieldset><legend>legend</legend>block</fieldset>',
                'text<br><fieldset><legend>legend</legend>block</fieldset>',
            ],
        ];
    }

    public function testInlineBlockStaysOnTheLine(): void
    {
        $positions = $this->getPositions('text<div style="display:inline;width:20mm">block</div>');

        $this->assertCount(2, $positions);
        // a block has an inner margin of 0.03 mm
        $this->assertEqualsWithDelta((float) $positions[0][1], (float) $positions[1][1], 0.1);
        $this->assertGreaterThan((float) $positions[0][0], (float) $positions[1][0]);
    }

    /**
     * The inline tags are 10 mm wide (28.35 in the PDF unit): the text before them is moved to keep the line aligned
     */
    #[DataProvider('inlineTagProvider')]
    public function testInlineTagInAnAlignedText(string $tag): void
    {
        $format = '<div style="text-align:%s">abc%sdef</div>';

        foreach (['left' => 0., 'center' => 14.17, 'right' => 28.35] as $align => $expectedMove) {
            $positions = $this->getPositions(sprintf($format, $align, $tag));
            $positionsWithoutTag = $this->getPositions(sprintf($format, $align, ''));

            $this->assertEqualsWithDelta($expectedMove, (float) $positionsWithoutTag[0][0] - (float) $positions[0][0], 0.1);
            $this->assertEqualsWithDelta((float) $positions[0][1], (float) $positions[1][1], 0.1);
        }
    }

    #[DataProvider('inlineTagProvider')]
    public function testInlineTagThatStartsALine(string $tag): void
    {
        $format = '<div style="text-align:right;width:30mm">abcdefgh abc%sdef ghi jkl mno</div>';

        $this->assertSame(
            $this->getPositions(sprintf($format, '<br>' . $tag)),
            $this->getPositions(sprintf($format, $tag))
        );
    }

    /**
     * The space at the end of a line is not used to align it: before an image that starts a new line, or a closing tag
     */
    public function testSpaceAtTheEndOfALine(): void
    {
        $image = '<img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif" style="width:30mm;height:5mm">';

        foreach (['left', 'center', 'right', 'justify'] as $align) {
            $format = '<div style="width:50mm;text-align:' . $align . '">a text with words%s' . $image . ' after</div>';

            $this->assertSame($this->getPositions(sprintf($format, '')), $this->getPositions(sprintf($format, ' ')));

            $format = '<div style="width:50mm;text-align:' . $align . '"><a href="#a">link%s</a><br>text</div>';

            $this->assertSame($this->getPositions(sprintf($format, '')), $this->getPositions(sprintf($format, ' ')));
        }
    }

    /**
     * The lines next to a floating image have the same words: they must have the same position and the same spacing,
     * with or without a space between the image and the text
     */
    #[DataProvider('floatProvider')]
    public function testLinesNextToAFloatingImage(string $align, string $float): void
    {
        $format = '<div style="width:100mm;text-align:' . $align . '"><img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif"'
            . ' style="width:30mm;height:20mm;float:' . $float . '">%s' . str_repeat('word ', 60) . '</div>';

        $positions = $this->getPositions(sprintf($format, ''));
        $this->assertSame($positions, $this->getPositions(sprintf($format, "\n        ")));

        // the first lines are next to the image, the next ones are under it
        $this->assertSame($positions[1][0], $positions[0][0]);
        $this->assertSame($positions[1][0], $positions[2][0]);

        $spacing = $this->getSpacing(sprintf($format, "\n        "));
        $this->assertSame($spacing[1], $spacing[0]);
        $this->assertSame($spacing[1], $spacing[2]);
    }

    /**
     * A line that is cut just before or just after an inline tag is aligned like the same text without tag
     */
    #[DataProvider('inlineTextTagProvider')]
    public function testLineCutNextToAnInlineTag(string $align, string $tag): void
    {
        [$name] = explode(' ', $tag);
        $format = '<div style="width:70mm;text-align:' . $align . '">%s</div>';
        $start = 'some words to write on the first line';
        $end = str_repeat('w', 20) . ' some other words on the last line';

        $expected = $this->getPositions(sprintf($format, $start . ' ' . $end));
        $this->assertCount(3, $expected);

        $before = $this->getPositions(sprintf($format, $start . ' <' . $tag . '>' . $end . '</' . $name . '>'));
        $this->assertSame($expected, $before);

        $after = $this->getPositions(sprintf($format, '<' . $tag . '>' . $start . '</' . $name . '> ' . $end));
        $this->assertSame($expected, $after);

        if ($align === 'justify') {
            $expectedSpacing = $this->getSpacing(sprintf($format, $start . ' ' . $end));
            $this->assertNotSame('0.000', $expectedSpacing[0]);
            $this->assertSame($expectedSpacing, $this->getSpacing(sprintf($format, $start . ' <' . $tag . '>' . $end . '</' . $name . '>')));
            $this->assertSame($expectedSpacing, $this->getSpacing(sprintf($format, '<' . $tag . '>' . $start . '</' . $name . '> ' . $end)));
        }
    }

    /**
     * The spaces of a justified line have the same width with or without inline tags
     */
    #[DataProvider('spacesAroundTagsProvider')]
    public function testSpacesAroundTagsInAJustifiedLine(string $line): void
    {
        $format = '<div style="width:70mm;text-align:justify">%s ' . str_repeat('w', 25) . '</div>';

        $expected = max(array_map('floatval', $this->getSpacing(sprintf($format, 'some words on the line'))));
        $this->assertGreaterThan(0., $expected);

        // the spacing is not used for the texts without space
        $spacing = array_map('floatval', $this->getSpacing(sprintf($format, $line)));
        $this->assertEqualsWithDelta($expected, max($spacing), 0.001);
    }

    /**
     * The spaces are stretched with a Unicode font too, and the underline has the width of the text
     */
    #[DataProvider('justifiedFontProvider')]
    public function testFontOfAJustifiedLine(string $font, string $line): void
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML(
            '<page><div style="width:70mm;text-align:justify;font-family:' . $font . '"><u>' . $line . ' ' . str_repeat('w', 20) . '</u></div></page>'
        );
        $result = $object->output('test.pdf', 'S');

        // the underline of the first line: the block is between 5 mm and 75 mm
        $this->assertSame(1, preg_match('/ ([\d.]+) [\d.]+ ([\d.]+) -[\d.]+ re f/', $result, $match));
        $this->assertEqualsWithDelta(5., (float) $match[1] * 25.4 / 72, 0.1);
        $this->assertEqualsWithDelta(70., (float) $match[2] * 25.4 / 72, 0.1);

        // width of the spaces of the first line, in mm
        $line = html_entity_decode($line);
        $words = preg_split('/[ \x{A0}]/u', $line);
        $pdf = new \TCPDF();
        $pdf->setFont($font, '', 10);
        $space = (70. - $pdf->GetStringWidth(implode('', $words))) / (count($words) - 1);

        if ($font === 'helvetica') {
            $this->assertSame(1, preg_match('/BT ([\d.]+) Tw ET/', $result, $match));
            $this->assertEqualsWithDelta($space, (float) $match[1] * 25.4 / 72 + $pdf->GetStringWidth(' '), 0.1);
            return;
        }

        // no word spacing with the Unicode fonts: each space is a move between two words, in thousandths of the size of the font
        $this->assertSame(1, preg_match('/\[\((.*)\)\] TJ/', $result, $match));
        $this->assertSame(count($words) - 1, preg_match_all('/\) -([\d.]+) \(/', $match[1], $moves));
        $this->assertEqualsWithDelta($space, (float) $moves[1][0] * 10 / 1000 * 25.4 / 72, 0.1);
    }

    public static function justifiedFontProvider(): array
    {
        $values = [];
        foreach (['helvetica', 'dejavusans', 'freesans'] as $font) {
            $values[$font] = [$font, 'some words on the line'];
            $values[$font . ', non breaking space'] = [$font, 'some&nbsp;words on&nbsp;the line'];
        }

        return $values;
    }

    public static function spacesAroundTagsProvider(): array
    {
        return [
            'one tag'             => ['some words <i>on</i> the line'],
            'three tags'          => ['some <i>words</i> <span>on</span> the <u>line</u>'],
            'links'               => ['some <a href="#a">words</a> on <a href="#b">the</a> line'],
            'tag at the start'    => ['<i>some</i> words on the line'],
            'spaces in the tags'  => ['some<i> words </i>on<u> the </u>line'],
            'tag in a word'       => ['some wo<i>rd</i>s on the line'],
            'non breaking spaces' => ['some&nbsp;words <i>on&nbsp;the</i> line'],
        ];
    }

    /**
     * The last word of a justified line ends exactly on the margin: it must stay on this line, for any width of the block
     */
    public function testTagAtTheEndOfAJustifiedLine(): void
    {
        for ($width = 50; $width < 90; $width++) {
            $format = '<div style="width:' . $width . 'mm;text-align:justify">some words on the line %s other words and the end of the text</div>';

            $expected = $this->getLines(sprintf($format, 'a b c d e'));
            $result = $this->getLines(sprintf($format, '<a href="#a">a</a> <a href="#b">b</a> <a href="#c">c</a> <a href="#d">d</a> <a href="#e">e</a>'));

            $this->assertSame($expected, $result, 'width: ' . $width . ' mm');
        }
    }

    /**
     * The same tag, at the end of a justified line: it must be on the same line when the line is measured and when it is drawn,
     * for an image, a draw or an inline div, and for any width of the block
     */
    public function testInlineBlocksInAJustifiedLine(): void
    {
        $size = 'width:10mm;height:3mm';
        $tags = [
            '<img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif" style="' . $size . '">',
            '<draw style="display:inline;' . $size . '"></draw>',
            '<div style="display:inline;' . $size . '"></div>',
        ];

        for ($width = 45; $width < 75; $width++) {
            $results = [];
            foreach ($tags as $tag) {
                $text = 'some words on the line' . $tag . $tag . 'other words and' . $tag . 'the end of the text';
                $positions = $this->getPositions('<div style="width:' . $width . 'mm;text-align:justify">' . $text . '</div>');

                // the vertical position depends on the tag
                $results[] = array_map(static fn (array $position): int => (int) round((float) $position[0]), $positions);
            }

            $this->assertSame($results[0], $results[1], 'draw, width: ' . $width . ' mm');
            $this->assertSame($results[0], $results[2], 'div, width: ' . $width . ' mm');
        }
    }

    /**
     * Text of each line of the document
     *
     * @return string[]
     */
    private function getLines(string $html): array
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>' . $html . '</page>');

        preg_match_all('/BT [\d.]+ ([\d.]+) Td \[\((?!Powered by TCPDF)(.*)\)\] TJ/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        $lines = [];
        foreach ($matches as $match) {
            $lines[$match[1]] = ($lines[$match[1]] ?? '') . $match[2];
        }

        return array_map('trim', array_values($lines));
    }

    public static function inlineTextTagProvider(): array
    {
        // the tags that do not change the width of the letters
        $tags = ['a href="#a"', 'address', 'cite', 'del', 'em', 'font', 'i', 'ins', 'label', 's', 'samp', 'span', 'u'];

        $values = [];
        foreach (['left', 'right', 'center', 'justify'] as $align) {
            foreach ($tags as $tag) {
                $values[$align . ', ' . $tag] = [$align, $tag];
            }
        }

        return $values;
    }

    /**
     * A floating image is on the side of its parent, whatever the alignment of the text is
     */
    #[DataProvider('floatProvider')]
    public function testPositionOfAFloatingImage(string $align, string $float): void
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML(
            '<page><div style="width:100mm;text-align:' . $align . '"><img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif"'
            . ' style="width:30mm;height:20mm;float:' . $float . '">text</div></page>'
        );

        // the block is between 5 mm and 105 mm
        $this->assertSame(1, preg_match('/q [\d.]+ 0 0 [\d.]+ ([\d.]+) [\d.]+ cm \/I/', $object->output('test.pdf', 'S'), $match));
        $this->assertEqualsWithDelta((($float === 'left') ? 5. : 75.), (float) $match[1] * 25.4 / 72, 0.1);
    }

    public static function floatProvider(): array
    {
        $values = [];
        foreach (['left', 'right', 'center', 'justify'] as $align) {
            foreach (['left', 'right'] as $float) {
                $values[$align . ', float ' . $float] = [$align, $float];
            }
        }

        return $values;
    }

    /**
     * A justified line ends on the margin, wherever the images are and whatever the next tag is. The last line is not justified
     */
    #[DataProvider('justifiedLineProvider')]
    public function testEndOfAJustifiedLine(string $html): void
    {
        $image = '<img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif" style="width:%dmm;height:5mm">';
        $html = str_replace(['SMALL', 'BIG'], [sprintf($image, 8), sprintf($image, 40)], $html);

        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><div style="width:70mm;text-align:justify">' . $html . ' last line</div></page>');

        // the first line ends with the word END
        $pattern = '/([\d.]+) Tw(?:(?! Tw).)*?BT ([\d.]+) [\d.]+ Td \[\(([^)]*END) ?\)\] TJ/s';
        $this->assertSame(1, preg_match($pattern, $object->output('test.pdf', 'S'), $match));

        $pdf = new \TCPDF();
        $pdf->setFont('helvetica', '', 10);
        $width = $pdf->GetStringWidth($match[3]) + (float) $match[1] * substr_count($match[3], ' ') * 25.4 / 72;

        // the block is between 5 mm and 75 mm
        $this->assertEqualsWithDelta(75., (float) $match[2] * 25.4 / 72 + $width, 0.1);

        $spacing = $this->getSpacing('<div style="width:70mm;text-align:justify">' . $html . ' last line</div>');
        $this->assertSame('0.000', end($spacing));
    }

    public static function justifiedLineProvider(): array
    {
        $word = str_repeat('w', 25);

        return [
            'text'                     => ['some words on the line END ' . $word],
            'image on the next line'   => ['some words on the line END BIG'],
            'glued image'              => ['some words on the line ENDBIG'],
            'draw on the next line'    => ['some words on the line END <draw style="display:inline;width:40mm;height:5mm"></draw>'],
            'div on the next line'     => ['some words on the line END <div style="display:inline;width:40mm">div</div>'],
            'image at the start'       => ['SMALL some words END ' . $word],
            'image in the line'        => ['some SMALL words END ' . $word],
            'two images'               => ['some SMALL SMALL words END ' . $word],
            'images in and after'      => ['some SMALL words END BIG'],
            'div at the start'         => ['<div style="display:inline;width:10mm">div</div> some words END ' . $word],
            'div in the line'          => ['some <div style="display:inline;width:10mm">div</div> words on END ' . $word],
            'text after a moved div'   => ['some words before <div style="display:inline;width:40mm">div</div> on END ' . $word],
            'code on the next line'    => ['some words on the line END <code>' . $word . '</code>'],
            'link at the end'          => ['some words on the line <a href="#a">END</a> ' . $word],
            'span at the end'          => ['some words on the line <span>END</span> ' . $word],
            'tag without space'        => ['some words on the line <i>and</i><del>END</del> ' . $word],
            'space between two tags'   => ['some words on the line <i>END</i> <code>' . $word . '</code>'],
            'non breaking spaces'      => ['some&nbsp;words on&nbsp;the line END ' . $word],
            'absolute div in the line' => ['some <div style="position:absolute;top:50mm">div</div> words on the line END ' . $word],
        ];
    }

    /**
     * The content of a block does not enlarge it: its width in percent does not include the padding and the borders of the block
     */
    #[DataProvider('blockWidthProvider')]
    public function testWidthOfABlock(float $expectedBlock, float $expectedContent, string $style, string $content): void
    {
        $content = str_replace('LOGO', dirname(__DIR__, 2) . '/examples/res/logo.gif', $content);

        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page><div style="background:#FF0000;' . $style . '">' . $content . '</div></page>');
        $result = $object->output('test.pdf', 'S');

        // the first rectangle is the block, the next rectangle or image is its content
        preg_match_all('/([\d.]+) -?[\d.]+ re|q ([\d.]+) 0 0 [\d.]+ [\d.]+ [\d.]+ cm \/I/', $result, $matches, PREG_SET_ORDER);
        $this->assertGreaterThan(1, count($matches));
        $this->assertEqualsWithDelta($expectedBlock, (float) end($matches[0]) * 25.4 / 72, 0.1);
        $this->assertEqualsWithDelta($expectedContent, (float) end($matches[1]) * 25.4 / 72, 0.1);
    }

    public static function blockWidthProvider(): array
    {
        $table = '<table cellspacing="0" style="width:100%;background:#00FF00"><tr><td style="width:100%">a</td></tr></table>';
        $padding = 'padding:5mm;';

        return [
            'table'              => [80., 70., 'width:70mm;' . $padding, $table],
            'list'               => [80., 70., 'width:70mm;' . $padding, '<ul style="background:#00FF00"><li>a</li></ul>'],
            'block'              => [80., 70., 'width:70mm;' . $padding, '<div style="background:#00FF00">a</div>'],
            'block of 50%'       => [80., 35., 'width:70mm;' . $padding, '<div style="width:50%;background:#00FF00">a</div>'],
            'image'              => [80., 70., 'width:70mm;' . $padding, '<img src="LOGO" style="width:100%">'],
            'border'             => [72., 70., 'width:70mm;border-left:solid 2mm #FF0000;', $table],
            'without width'      => [200., 190., $padding, $table],
            'block with a table' => [80., 70., 'width:70mm;' . $padding, '<div style="background:#00FF00;' . $padding . '">' . $table . '</div>'],
            'larger content'     => [100., 90., 'width:70mm;' . $padding, '<div style="width:90mm;background:#00FF00">a</div>'],
        ];
    }

    /**
     * The height of a line does not depend on the images of the previous one
     */
    public function testHeightOfALineAfterAnImage(): void
    {
        $format = '<div style="width:50mm"><img src="%1$s" style="width:30mm;height:30mm">%2$s'
            . '<img src="%1$s" style="width:30mm;height:5mm"><br>text</div>';
        $image = dirname(__DIR__, 2) . '/examples/res/logo.gif';

        $this->assertSame(
            $this->getPositions(sprintf($format, $image, '<br>')),
            $this->getPositions(sprintf($format, $image, ''))
        );
    }

    public static function inlineTagProvider(): array
    {
        return [
            'div' => [
                '<div style="display:inline;width:10mm">i</div>',
            ],
            'draw' => [
                '<draw style="display:inline;width:10mm;height:3mm"><rect x="1mm" y="1mm" w="1mm" h="1mm"></rect></draw>',
            ],
            'img' => [
                '<img src="' . dirname(__DIR__, 2) . '/examples/res/logo.gif" style="width:10mm;height:3mm">',
            ],
        ];
    }

    public function testBlockAtTheEndOfTheLastPage(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text<end_last_page end_height="30mm"><div style="height:29mm">block</div></end_last_page></page>');

        $this->assertSame(1, $object->getNbPages());
    }

    /**
     * The automatic margins have no effect on an absolute tag, nor on what follows it
     */
    #[DataProvider('absoluteTagProvider')]
    public function testAutomaticMarginsOfAnAbsoluteTag(string $format): void
    {
        $this->assertSame(
            $this->getPositions(sprintf($format, '')),
            $this->getPositions(sprintf($format, 'margin:auto'))
        );
    }

    public static function absoluteTagProvider(): array
    {
        return [
            'div' => ['before <div style="position:absolute;width:50mm;top:50mm;%s">absolute</div>after'],
            'div without text before' => ['<div style="position:absolute;width:50mm;top:50mm;%s">absolute</div>after'],
            'draw' => ['<draw style="position:absolute;width:50mm;height:5mm;top:50mm;%s"></draw>after'],
        ];
    }

    /**
     * The content of a block is written before its rotation: its position in the PDF is the same as without rotation
     */
    #[DataProvider('rotatedStyleProvider')]
    public function testContentOfARotatedBlock(string $style): void
    {
        $format = '<div style="width:50mm;height:14mm;%s">' . str_repeat('text in a block ', 8) . '</div>';
        $expected = $this->getPositions(sprintf($format, $style));

        foreach ([90, 180, 270] as $angle) {
            $this->assertSame($expected, $this->getPositions(sprintf($format, $style . ';rotate:' . $angle)));
        }
    }

    public static function rotatedStyleProvider(): array
    {
        return [
            'default' => ['color:red'],
            'hidden overflow' => ['overflow:hidden'],
            'hidden overflow on the right' => ['overflow:hidden;text-align:right'],
            'middle' => ['vertical-align:middle'],
            'bottom' => ['vertical-align:bottom'],
            'hidden overflow at the bottom' => ['overflow:hidden;vertical-align:bottom'],
        ];
    }

    /**
     * Spacing of the words of each text of the document, in the PDF unit
     *
     * @return string[]
     */
    private function getSpacing(string $html): array
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>' . $html . '</page>');

        preg_match_all('/([\d.]+) Tw|BT [\d.]+ [\d.]+ Td/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        $spacing = '0.000';
        $result = [];
        foreach ($matches as $match) {
            if (isset($match[1])) {
                $spacing = $match[1];
                continue;
            }
            $result[] = $spacing;
        }

        return $result;
    }

    /**
     * Positions x and y of the texts of the document, in the PDF unit, without the one added by TCPDF
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function getPositions(string $html): array
    {
        $object = new Html2Pdf();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML('<page>' . $html . '</page>');

        preg_match_all('/BT ([\d.]+) ([\d.]+) Td \[\((?!Powered by TCPDF)/', $object->output('test.pdf', 'S'), $matches, PREG_SET_ORDER);

        return array_map(static fn (array $match): array => [$match[1], $match[2]], $matches);
    }
}

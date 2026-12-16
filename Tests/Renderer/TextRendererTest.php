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
}

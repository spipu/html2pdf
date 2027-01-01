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

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\CssSelectorParser;
use Spipu\Html2Pdf\Parsing\Stylesheet;
use Spipu\Html2Pdf\Parsing\StylesheetLoader;
use Spipu\Html2Pdf\Parsing\TagParser;
use Spipu\Html2Pdf\Parsing\TextParser;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Security\Security;

class StylesheetTest extends TestCase
{
    private Stylesheet $stylesheet;

    protected function setUp(): void
    {
        $loader = new StylesheetLoader(new FileLoader(new Security()));
        $this->stylesheet = new Stylesheet(new CssSelectorParser(), $loader, new TagParser(new TextParser()));
    }

    /**
     * The line breaks are kept: the errors give the number of the line
     */
    public function testStyleTagsAreRemoved(): void
    {
        $this->assertSame("\n\n<p>a</p>", $this->stylesheet->extract("<style>\np {color: red}\n</style><p>a</p>"));
    }

    public function testProperties(): void
    {
        $this->stylesheet->extract('<style>.a {color: red; width: 1mm} p {color: blue; height: 2mm}</style>');
        $this->stylesheet->extract('<style>p {height: 3mm}</style>');

        $properties = $this->stylesheet->getProperties([$this->createTag('p', ['a'])]);
        ksort($properties);
        $this->assertSame(['color' => 'red', 'height' => '3mm', 'width' => '1mm'], $properties);

        $this->assertSame([], $this->stylesheet->getProperties([$this->createTag('div', [])]));
    }

    /**
     * @param string[] $classes
     */
    private function createTag(string $name, array $classes): array
    {
        return ['id_tag' => $name, 'id_id' => null, 'id_class' => $classes];
    }
}

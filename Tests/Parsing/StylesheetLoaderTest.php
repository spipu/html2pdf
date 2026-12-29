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
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\StylesheetLoader;
use Spipu\Html2Pdf\Security\FileLoader;

class StylesheetLoaderTest extends TestCase
{
    /**
     * @param array<string, string> $attributes
     * @param bool $expected
     */
    #[DataProvider('linkProvider')]
    public function testLink(array $attributes, bool $expected): void
    {
        $this->assertSame(($expected ? 'p {}' : ''), $this->load('p {}', $attributes));
    }

    public static function linkProvider(): array
    {
        return [
            'rel and type' => [['rel' => 'stylesheet', 'type' => 'text/css', 'href' => 'a.css'], true],
            'only the rel' => [['rel' => 'StyleSheet', 'href' => 'a.css'], true],
            'only the type' => [['type' => 'TEXT/CSS', 'href' => 'a.css'], true],
            'other type'   => [['rel' => 'stylesheet', 'type' => 'text/less', 'href' => 'a.less'], false],
            'other rel'    => [['rel' => 'icon', 'href' => 'a.png'], false],
            'no href'      => [['rel' => 'stylesheet'], false],
            'nothing'      => [[], false],
        ];
    }

    #[DataProvider('addressProvider')]
    public function testAddress(string $stylesheet, string $address, string $expected): void
    {
        $css = $this->load('p {background: red url('.$address.') no-repeat}', ['rel' => 'stylesheet', 'href' => $stylesheet]);

        $this->assertSame('p {background: red url('.$expected.') no-repeat}', $css);
    }

    public static function addressProvider(): array
    {
        $url = 'https://www.example.com/css/v1/main.css';

        return [
            'relative'         => [$url, 'img/a.png', 'https://www.example.com/css/v1/img/a.png'],
            'current folder'   => [$url, './a.png', 'https://www.example.com/css/v1/a.png'],
            'parent folder'    => [$url, '../a.png', 'https://www.example.com/css/a.png'],
            'parent folders'   => [$url, '../../../../a.png', 'https://www.example.com/a.png'],
            'root'             => [$url, '/img/a.png', 'https://www.example.com/img/a.png'],
            'quotes'           => [$url, "'img/a.png'", 'https://www.example.com/css/v1/img/a.png'],
            'full'             => [$url, 'http://cdn.example.com/a.png', 'http://cdn.example.com/a.png'],
            'without scheme'   => [$url, '//cdn.example.com/a.png', 'https://cdn.example.com/a.png'],
            'data'             => [$url, 'data:image/png;base64,AA+/==', 'data:image/png;base64,AA+/=='],
            'empty'            => [$url, '', ''],
            'http with a port' => ['http://example.com:8080/main.css', 'a.png', 'http://example.com:8080/a.png'],
            'parameters'       => ['http://example.com/css/main.css?v=1/2', 'a.png', 'http://example.com/css/a.png'],
            'no path'          => ['http://example.com?file=main.css', 'a.png', 'http://example.com/a.png'],
            'local file'       => ['./css/main.css', 'img/a.png', 'img/a.png'],
        ];
    }

    private function load(string $css, array $attributes): string
    {
        $fileLoader = $this->createStub(FileLoader::class);
        $fileLoader->method('getContent')->willReturn($css);

        return (new StylesheetLoader($fileLoader))->load($attributes);
    }
}

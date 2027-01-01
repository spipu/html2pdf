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

namespace Spipu\Html2Pdf\Tests\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Exception\BlockException;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\ImageException;
use Spipu\Html2Pdf\Exception\LongSentenceException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Exception\SecurityException;
use Spipu\Html2Pdf\Exception\TableException;

class AdditionalDataTest extends TestCase
{
    #[DataProvider('exceptionProvider')]
    public function testAdditionalData(Html2PdfException $exception, array $expected): void
    {
        $this->assertSame('error', $exception->getMessage());
        $this->assertSame($expected, $exception->getAdditionalData());
    }

    public static function exceptionProvider(): array
    {
        return [
            'generic' => [new Html2PdfException('error'), []],
            'block' => [new BlockException('error'), []],
            'table' => [new TableException('error'), []],
            'parsing' => [
                new HtmlParsingException('error', 'my_tag', 42),
                ['invalid_tag' => 'my_tag', 'html_line' => 42],
            ],
            'parsing, nothing known' => [
                new HtmlParsingException('error'),
                ['invalid_tag' => null, 'html_line' => null],
            ],
            'image' => [
                new ImageException('error', 'my_image.png'),
                ['image_src' => 'my_image.png'],
            ],
            'remote file' => [
                new RemoteFileException('error', 'https://my-host.example/my_image.png'),
                ['url' => 'https://my-host.example/my_image.png'],
            ],
            'security' => [
                new SecurityException('error', '/private/my_image.png'),
                ['path' => '/private/my_image.png'],
            ],
            'long sentence' => [
                new LongSentenceException('error', 'my sentence', 242, 142),
                ['sentence' => 'my sentence', 'box_width' => 242., 'length' => 142.],
            ],
        ];
    }
}

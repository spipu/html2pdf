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

namespace Spipu\Html2Pdf\Tests\Model;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Model\Config;

class ConfigTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $config = new Config();

        $this->assertSame('P', $config->getOrientation());
        $this->assertSame('A4', $config->getFormat());
        $this->assertSame('UTF-8', $config->getEncoding());
        $this->assertNull($config->getPdfa());
        $this->assertSame([5., 5., 5., 8.], $this->getMargins($config));
        $this->assertNull($config->getDefaultFont());
        $this->assertNull($config->getFallbackImage());
        $this->assertTrue($config->isImageRequired());
        $this->assertTrue($config->isCellOnOnePageRequired());
        $this->assertSame(1000, $config->getSentenceMaxLines());
        $this->assertEqualsWithDelta(time(), $config->getGenerationDateTime()->getTimestamp(), 5);
    }

    #[DataProvider('valueProvider')]
    public function testValues(string $setter, string $getter, mixed $value): void
    {
        $config = new Config();

        $this->assertSame($config, $config->$setter($value));
        $this->assertSame($value, $config->$getter());
    }

    public static function valueProvider(): array
    {
        return [
            ['setOrientation', 'getOrientation', 'L'],
            ['setFormat', 'getFormat', [100, 200]],
            ['setEncoding', 'getEncoding', 'ISO-8859-15'],
            ['setPdfa', 'getPdfa', 3],
            ['setDefaultFont', 'getDefaultFont', 'courier'],
            ['setFallbackImage', 'getFallbackImage', '/res/image.png'],
            ['setImageRequired', 'isImageRequired', false],
            ['setCellOnOnePageRequired', 'isCellOnOnePageRequired', false],
            ['setSentenceMaxLines', 'getSentenceMaxLines', 100],
            ['setGenerationDateTime', 'getGenerationDateTime', new DateTimeImmutable('2027-07-14 12:45:30')],
        ];
    }

    public function testMargins(): void
    {
        $config = (new Config())->setMargins(['left' => 1, 'top' => 2.5, 'right' => 3, 'bottom' => 4]);

        $this->assertSame([1., 2.5, 3., 4.], $this->getMargins($config));
    }

    #[DataProvider('wrongMarginsProvider')]
    public function testWrongMargins(array $margins): void
    {
        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('The margins must be 4 numbers');

        (new Config())->setMargins($margins);
    }

    public static function wrongMarginsProvider(): array
    {
        return [
            'none'         => [[]],
            'not enough'   => [[1, 2, 3]],
            'too many'     => [[1, 2, 3, 4, 5]],
            'not a number' => [[1, 2, 3, '4mm']],
        ];
    }

    #[DataProvider('wrongEncodingProvider')]
    public function testWrongEncoding(string $encoding): void
    {
        $this->expectException(Html2PdfException::class);
        $this->expectExceptionMessage('The encoding ['.$encoding.'] is not supported');

        (new Config())->setEncoding($encoding);
    }

    public static function wrongEncodingProvider(): array
    {
        return [['unknown'], ['base64'], ['HTML-ENTITIES']];
    }

    private function getMargins(Config $config): array
    {
        return [$config->getLeftMargin(), $config->getTopMargin(), $config->getRightMargin(), $config->getBottomMargin()];
    }
}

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

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Spipu\Html2Pdf\Exception\AlreadyStartedException;
use Spipu\Html2Pdf\Extension\Core\BlockExtension;
use Spipu\Html2Pdf\Security\Security;
use Spipu\Html2Pdf\Tests\AbstractTest;

class AlreadyStartedExceptionTest extends AbstractTest
{
    #[DataProvider('settingProvider')]
    public function testSettingChangedAfterAWrite(string $method, mixed $value): void
    {
        $object = $this->getObject();
        $object->$method($value);
        $object->writeHTML('<page>text</page>');

        $this->expectException(AlreadyStartedException::class);
        $this->expectExceptionCode(AlreadyStartedException::ERROR_CODE);
        $this->expectExceptionMessage('The method ' . $method . '() must be called before the first call to writeHTML()');
        $object->$method($value);
    }

    public static function settingProvider(): array
    {
        return [
            ['addExtension', new BlockExtension()],
            ['setDefaultFont', 'courier'],
            ['setFallbackImage', '/res/image.png'],
            ['setGenerationDateTime', new DateTimeImmutable('2026-01-01')],
            ['setSecurityService', new Security()],
            ['setSentenceMaxLines', 100],
            ['setTestIsImage', false],
            ['setTestTdInOnePage', false],
        ];
    }

    public function testDebugModeAfterAWrite(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text</page>');

        $this->expectException(AlreadyStartedException::class);
        $object->setModeDebug();
    }

    /**
     * The document is still started after its output
     */
    public function testSettingChangedAfterTheOutput(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text</page>');
        $object->output('test.pdf', 'S');

        $this->expectException(AlreadyStartedException::class);
        $object->setDefaultFont('courier');
    }

    /**
     * A font is a resource, not a setting
     */
    public function testFontAddedAfterAWrite(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<page>text</page>');
        $object->addFont('courier', 'B');
        $object->writeHTML('<page><table><tr><td style="font-family: courier"><b>text</b></td></tr></table></page>');

        $this->assertStringContainsString('/BaseFont /Courier-Bold', $object->output('test.pdf', 'S'));
    }
}

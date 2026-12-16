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
use Spipu\Html2Pdf\Tests\AbstractTest;

class CertTest extends AbstractTest
{
    private string $certificate = '';

    protected function setUp(): void
    {
        parent::setUp();

        $privateKey = openssl_pkey_new(['private_key_bits' => 2048]);
        $request = openssl_csr_new(['commonName' => 'test'], $privateKey);
        openssl_x509_export(openssl_csr_sign($request, null, $privateKey, 1), $certificateContent);
        openssl_pkey_export($privateKey, $privateKeyContent);

        $this->certificate = tempnam(sys_get_temp_dir(), 'html2pdf_test_');
        file_put_contents($this->certificate, $certificateContent.$privateKeyContent);
    }

    protected function tearDown(): void
    {
        unlink($this->certificate);

        parent::tearDown();
    }

    #[DataProvider('htmlProvider')]
    public function testSignature(string $html): void
    {
        $result = $this->getPdf(sprintf($html, $this->certificate));

        $this->assertSame(1, substr_count($result, '/FT /Sig'));
        $this->assertStringContainsString('/Reason (', $result);
        $this->assertStringContainsString('[(signed)]', $result);
    }

    public static function htmlProvider(): array
    {
        $cert = '<cert src="%s" name="name" location="location" reason="reason" contactinfo="contact">signed</cert>';

        return [
            'alone' => [$cert],
            'table' => ['<table><tr><td>'.$cert.'</td></tr></table>'],
        ];
    }

    /**
     * The content is displayed, without signature
     */
    public function testMissingCertificate(): void
    {
        $result = $this->getPdf('<cert src="/missing.pem" privkey="/missing.pem">signed</cert>');

        $this->assertSame(0, substr_count($result, '/FT /Sig'));
        $this->assertStringContainsString('[(signed)]', $result);
    }

    private function getPdf(string $html): string
    {
        $object = $this->getObject();
        $object->getTcpdf()->setCompression(false);
        $object->writeHTML($html);

        return $object->output('test.pdf', 'S');
    }
}

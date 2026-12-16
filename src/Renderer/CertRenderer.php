<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Security\FileLoader;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Add an electronic signature to the document, on a block
 */
class CertRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private Layout $layout;
    private BlockRenderer $blockRenderer;
    private FileLoader $fileLoader;

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        Layout $layout,
        BlockRenderer $blockRenderer,
        FileLoader $fileLoader
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->layout = $layout;
        $this->blockRenderer = $blockRenderer;
        $this->fileLoader = $fileLoader;
    }

    public function setFileLoader(FileLoader $fileLoader): void
    {
        $this->fileLoader = $fileLoader;
    }

    /**
     * @throws HtmlParsingException
     */
    public function open(array $properties): bool
    {
        if (!$this->blockRenderer->open($properties)) {
            return false;
        }

        if (!$this->layout->isMeasuring()) {
            $this->sign($properties);
        }

        return true;
    }

    public function close(): bool
    {
        return $this->blockRenderer->close();
    }

    /**
     * Sign the document with the certificate, if it exists
     *
     * @throws HtmlParsingException
     */
    private function sign(array $properties): void
    {
        $certificate = $this->fileLoader->getLocalFile($properties['src'] ?? '');
        if ($certificate === null) {
            return;
        }

        // the private key can be in the certificate
        $privateKey = $this->fileLoader->getLocalFile($properties['privkey'] ?? '') ?? $certificate;

        $infos = [
            'Name'        => $properties['name'] ?? null,
            'Location'    => $properties['location'] ?? null,
            'Reason'      => $properties['reason'] ?? null,
            'ContactInfo' => $properties['contactinfo'] ?? null,
        ];
        $this->pdf->setSignature('file://'.$certificate, 'file://'.$privateKey, '', '', 2, $infos);

        // the area of the block displays the signature when it is clicked
        $value = $this->parsingCss->value;
        $this->pdf->setSignatureAppearance($value['x'], $value['y'], $value['width'], $value['height']);
    }
}

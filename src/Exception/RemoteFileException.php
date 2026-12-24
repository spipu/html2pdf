<?php
/**
 * Html2Pdf Library - Exception class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Exception;

class RemoteFileException extends Html2PdfException
{
    const int ERROR_CODE = 7;

    protected ?string $url = null;

    public function setUrl(string $value): self
    {
        $this->url = $value;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }
}

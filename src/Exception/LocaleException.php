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

class LocaleException extends Html2PdfException
{
    const int ERROR_CODE = 5;

    protected ?string $localCode = null;

    public function setLocaleCode(string $localCode): self
    {
        $this->localCode = $localCode;

        return $this;
    }

    public function getLocalCode(): ?string
    {
        return $this->localCode;
    }
}

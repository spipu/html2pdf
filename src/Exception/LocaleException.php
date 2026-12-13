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

namespace Spipu\Html2Pdf\Exception;

/**
 * Table Exception
 */
class LocaleException extends Html2PdfException
{
    /**
     * ERROR CODE 5
     * @var int
     */
    const ERROR_CODE = 5;

    protected ?string $localCode = null;

    /**
     * set the code
     */
    public function setLocaleCode(string $localCode): self
    {
        $this->localCode = $localCode;

        return $this;
    }

    /**
     * get the local code
     */
    public function getLocalCode(): ?string
    {
        return $this->localCode;
    }
}

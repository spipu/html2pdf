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

class HtmlParsingException extends Html2PdfException
{
    const int ERROR_CODE = 1;

    protected ?string $invalidTag = null;

    /**
     * the line in HTML data where the error occurred
     */
    protected ?int $htmlLine = null;

    public function setInvalidTag(string $value): self
    {
        $this->invalidTag = $value;

        return $this;
    }

    public function getInvalidTag(): ?string
    {
        return $this->invalidTag;
    }

    public function setHtmlLine(?int $lineNumber): self
    {
        $this->htmlLine = $lineNumber;

        return $this;
    }

    public function getHtmlLine(): ?int
    {
        return $this->htmlLine;
    }
}

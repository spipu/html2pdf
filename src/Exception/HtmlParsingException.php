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
 * Html Parsing Exception
 */
class HtmlParsingException extends Html2PdfException
{
    /**
     * ERROR CODE 1
     * @var int
     */
    const ERROR_CODE = 1;

    /**
     * invalid tag
     */
    protected ?string $invalidTag = null;

    /**
     * the line in HTML data where the error occurred
     */
    protected ?int $htmlLine = null;

    /**
     * set the invalid Tag
     */
    public function setInvalidTag(string $value): self
    {
        $this->invalidTag = $value;

        return $this;
    }

    /**
     * get the invalid Tag
     */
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

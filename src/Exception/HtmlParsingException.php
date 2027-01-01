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
    protected ?string $invalidTag;

    protected ?int $htmlLine;

    /**
     * @param string $message message of the error
     * @param string|null $invalidTag tag in error: its name, or its code if the name can not be read. Null if the error does not come from a tag
     * @param int|null $htmlLine line of the HTML where the error occurred, null if it is not known
     */
    public function __construct(string $message, ?string $invalidTag = null, ?int $htmlLine = null)
    {
        parent::__construct($message);

        $this->invalidTag = $invalidTag;
        $this->htmlLine = $htmlLine;
    }

    public function getInvalidTag(): ?string
    {
        return $this->invalidTag;
    }

    public function getHtmlLine(): ?int
    {
        return $this->htmlLine;
    }

    public function getAdditionalData(): array
    {
        return [
            'invalid_tag' => $this->invalidTag,
            'html_line' => $this->htmlLine,
        ];
    }
}

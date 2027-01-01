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

/**
 * A file is refused by the security rules
 */
class SecurityException extends Html2PdfException
{
    protected string $path;

    /**
     * @param string $message message of the error
     * @param string $path refused path or address, as written in the HTML
     */
    public function __construct(string $message, string $path)
    {
        parent::__construct($message);

        $this->path = $path;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getAdditionalData(): array
    {
        return [
            'path' => $this->path,
        ];
    }
}

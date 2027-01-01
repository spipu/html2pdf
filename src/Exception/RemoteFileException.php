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
    protected string $url;

    public function __construct(string $message, string $url)
    {
        parent::__construct($message);

        $this->url = $url;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getAdditionalData(): array
    {
        return [
            'url' => $this->url,
        ];
    }
}

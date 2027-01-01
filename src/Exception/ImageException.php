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

class ImageException extends Html2PdfException
{
    protected string $image;

    public function __construct(string $message, string $image)
    {
        parent::__construct($message);

        $this->image = $image;
    }

    public function getImage(): string
    {
        return $this->image;
    }

    public function getAdditionalData(): array
    {
        return [
            'image_src' => $this->image,
        ];
    }
}

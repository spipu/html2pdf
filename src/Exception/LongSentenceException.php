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

class LongSentenceException extends Html2PdfException
{
    const int ERROR_CODE = 3;

    protected ?string $sentence = null;

    protected ?float $widthBox = null;

    protected ?float $length = null;

    public function setSentence(string $value): self
    {
        $this->sentence = $value;

        return $this;
    }

    public function getSentence(): ?string
    {
        return $this->sentence;
    }

    public function setWidthBox(float $value): self
    {
        $this->widthBox = $value;

        return $this;
    }

    public function getWidthBox(): ?float
    {
        return $this->widthBox;
    }

    public function setLength(float $value): self
    {
        $this->length = $value;

        return $this;
    }

    public function getLength(): ?float
    {
        return $this->length;
    }
}

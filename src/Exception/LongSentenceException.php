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
 * Long Sentence Exception
 */
class LongSentenceException extends Html2PdfException
{
    /**
     * ERROR CODE 3
     * @var int
     */
    const ERROR_CODE = 3;

    /**
     * the sentence
     */
    protected ?string $sentence = null;

    /**
     * the width of the box
     */
    protected ?float $widthBox = null;

    /**
     * the length of the sentence
     */
    protected ?float $length = null;

    /**
     * set the sentence
     */
    public function setSentence(string $value): self
    {
        $this->sentence = $value;

        return $this;
    }

    /**
     * get the sentence
     */
    public function getSentence(): ?string
    {
        return $this->sentence;
    }

    /**
     * set the width of the box that contain the sentence
     */
    public function setWidthBox(float $value): self
    {
        $this->widthBox = $value;

        return $this;
    }

    /**
     * get the width of the box
     */
    public function getWidthBox(): ?float
    {
        return $this->widthBox;
    }

    /**
     * set the length
     */
    public function setLength(float $value): self
    {
        $this->length = $value;

        return $this;
    }

    /**
     * get the length
     */
    public function getLength(): ?float
    {
        return $this->length;
    }
}

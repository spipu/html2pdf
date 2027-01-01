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
    protected string $sentence;

    protected float $widthBox;

    protected float $length;

    /**
     * @param string $message message of the error
     * @param string $sentence text that is too long
     * @param float $widthBox width of the box that contains the text, in mm
     * @param float $length width of the text on one line, in mm
     */
    public function __construct(string $message, string $sentence, float $widthBox, float $length)
    {
        parent::__construct($message);

        $this->sentence = $sentence;
        $this->widthBox = $widthBox;
        $this->length = $length;
    }

    public function getSentence(): string
    {
        return $this->sentence;
    }

    public function getWidthBox(): float
    {
        return $this->widthBox;
    }

    public function getLength(): float
    {
        return $this->length;
    }

    public function getAdditionalData(): array
    {
        return [
            'sentence' => $this->sentence,
            'box_width' => $this->widthBox,
            'length' => $this->length,
        ];
    }
}

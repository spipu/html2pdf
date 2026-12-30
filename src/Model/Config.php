<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF convertor
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Model;

use DateTimeImmutable;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use ValueError;

/**
 * Settings of a document, to give to Html2PdfFactory::create()
 */
class Config
{
    // these formats are not text encodings: converting from them can create tags that were escaped
    private const array REFUSED_ENCODINGS = [
        '7BIT',
        '8BIT',
        'BASE64',
        'BINARY',
        'HTML',
        'HTML-ENTITIES',
        'QPRINT',
        'QUOTED-PRINTABLE',
        'UTF-7',
        'UTF7',
        'UUENCODE',
    ];

    private string $orientation = 'P';
    private string|array $format = 'A4';
    private string $encoding = 'UTF-8';
    private ?int $pdfa = null;

    // default margins of the pages, in mm
    private float $leftMargin = 5.;
    private float $topMargin = 5.;
    private float $rightMargin = 5.;
    private float $bottomMargin = 8.;

    private ?string $defaultFont = null;
    private ?string $fallbackImage = null;
    private bool $imageRequired = true;
    private bool $cellOnOnePageRequired = true;
    private int $sentenceMaxLines = 1000;
    private DateTimeImmutable $generationDateTime;

    public function __construct()
    {
        $this->generationDateTime = new DateTimeImmutable();
    }

    public function getOrientation(): string
    {
        return $this->orientation;
    }

    /**
     * @param string $orientation orientation of the pages: P for portrait, L for landscape
     */
    public function setOrientation(string $orientation): self
    {
        $this->orientation = $orientation;

        return $this;
    }

    public function getFormat(): string|array
    {
        return $this->format;
    }

    /**
     * @param string|array $format format of the pages: a name like A4, or a width and a height in mm
     */
    public function setFormat(string|array $format): self
    {
        $this->format = $format;

        return $this;
    }

    public function getEncoding(): string
    {
        return $this->encoding;
    }

    /**
     * @param string $encoding charset encoding of the input HTML, converted into UTF-8
     *
     * @throws Html2PdfException
     */
    public function setEncoding(string $encoding): self
    {
        if (in_array(strtoupper($encoding), self::REFUSED_ENCODINGS, true)) {
            throw new Html2PdfException('The encoding ['.$encoding.'] is not supported');
        }

        try {
            mb_check_encoding('', $encoding);
        } catch (ValueError $exception) {
            throw new Html2PdfException('The encoding ['.$encoding.'] is not supported');
        }

        $this->encoding = $encoding;

        return $this;
    }

    public function getPdfa(): ?int
    {
        return $this->pdfa;
    }

    /**
     * @param int|null $pdfa PDF/A version (1 or 3), null for a standard PDF
     */
    public function setPdfa(?int $pdfa): self
    {
        $this->pdfa = $pdfa;

        return $this;
    }

    public function getLeftMargin(): float
    {
        return $this->leftMargin;
    }

    public function getTopMargin(): float
    {
        return $this->topMargin;
    }

    public function getRightMargin(): float
    {
        return $this->rightMargin;
    }

    public function getBottomMargin(): float
    {
        return $this->bottomMargin;
    }

    /**
     * @param array $margins default margins of the pages, in mm: left, top, right and bottom
     *
     * @throws Html2PdfException if there are not 4 margins, or if a margin is not a number
     */
    public function setMargins(array $margins): self
    {
        $margins = array_values($margins);
        $numbers = array_filter($margins, static fn (mixed $margin): bool => is_int($margin) || is_float($margin));
        if ((count($margins) !== 4) || (count($numbers) !== 4)) {
            throw new Html2PdfException('The margins must be 4 numbers, in mm (left, top, right, bottom)');
        }

        [$this->leftMargin, $this->topMargin, $this->rightMargin, $this->bottomMargin] = array_map(floatval(...), $margins);

        return $this;
    }

    public function getDefaultFont(): ?string
    {
        return $this->defaultFont;
    }

    /**
     * @param string|null $defaultFont font to use if no font is asked, or if the asked font does not exist.
     *                                 If null: Arial if no font is asked, and an error if the asked font does not exist
     */
    public function setDefaultFont(?string $defaultFont): self
    {
        $this->defaultFont = $defaultFont;

        return $this;
    }

    public function getFallbackImage(): ?string
    {
        return $this->fallbackImage;
    }

    /**
     * @param string|null $fallbackImage path or address of the image that replaces the missing ones, when they are not tested
     */
    public function setFallbackImage(?string $fallbackImage): self
    {
        $this->fallbackImage = $fallbackImage;

        return $this;
    }

    public function isImageRequired(): bool
    {
        return $this->imageRequired;
    }

    /**
     * @param bool $imageRequired true to throw an exception if an image can not be loaded
     */
    public function setImageRequired(bool $imageRequired): self
    {
        $this->imageRequired = $imageRequired;

        return $this;
    }

    public function isCellOnOnePageRequired(): bool
    {
        return $this->cellOnOnePageRequired;
    }

    /**
     * @param bool $cellOnOnePageRequired true to throw an exception if the content of a cell does not fit on one page
     */
    public function setCellOnOnePageRequired(bool $cellOnOnePageRequired): self
    {
        $this->cellOnOnePageRequired = $cellOnOnePageRequired;

        return $this;
    }

    public function getSentenceMaxLines(): int
    {
        return $this->sentenceMaxLines;
    }

    /**
     * @param int $sentenceMaxLines maximum number of lines of a text without tag, an exception is thrown after it
     */
    public function setSentenceMaxLines(int $sentenceMaxLines): self
    {
        $this->sentenceMaxLines = $sentenceMaxLines;

        return $this;
    }

    public function getGenerationDateTime(): DateTimeImmutable
    {
        return $this->generationDateTime;
    }

    /**
     * @param DateTimeImmutable $generationDateTime date used by the [[date_*]] markers and by the PDF metadata,
     *                                              by default the date of the creation of this object
     */
    public function setGenerationDateTime(DateTimeImmutable $generationDateTime): self
    {
        $this->generationDateTime = $generationDateTime;

        return $this;
    }
}

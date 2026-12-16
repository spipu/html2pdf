<?php
/**
 * Html2Pdf Library - Marker class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Parsing;

use DateTimeImmutable;

/**
 * Markers [[code]] to replace in a text, with the date markers defined by default
 */
class Marker
{
    /**
     * Date marker codes, with their DateTimeInterface::format() format
     */
    private const array DATE_FORMATS = [
        'date_y' => 'Y',
        'date_m' => 'm',
        'date_d' => 'd',
        'date_h' => 'H',
        'date_i' => 'i',
        'date_s' => 's',
    ];

    /**
     * @var array<string, string> value of each marker, indexed by marker ([[code]])
     */
    private array $markers = [];

    public function __construct()
    {
        $this->setCurrentDate(new DateTimeImmutable());
    }

    /**
     * Set the date used by the date markers
     */
    public function setCurrentDate(DateTimeImmutable $currentDate): self
    {
        foreach (self::DATE_FORMATS as $code => $format) {
            $this->addMarker($code, $currentDate->format($format));
        }

        return $this;
    }

    /**
     * Add a marker, or replace the value of an existing one
     */
    public function addMarker(string $code, string $value): self
    {
        $this->markers['[[' . $code . ']]'] = $value;

        return $this;
    }

    /**
     * Replace the markers in a text
     */
    public function replace(string $text): string
    {
        return str_replace(array_keys($this->markers), array_values($this->markers), $text);
    }
}

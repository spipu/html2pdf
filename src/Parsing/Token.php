<?php
/**
 * Html2Pdf Library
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

/**
 * Represents a token in the HTML flow
 */
class Token
{
    private string $type;
    private string $data;
    private int $line;

    public function __construct(string $type, string $data, int $line = -1)
    {
        $this->type = $type;
        $this->data = $data;
        $this->line = $line;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getData(): string
    {
        return $this->data;
    }

    public function getLine(): int
    {
        return $this->line;
    }
}

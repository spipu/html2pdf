<?php
/**
 * Html2Pdf Library - parsing Html class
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

class TextParser
{
    private string $encoding;

    public function __construct(string $encoding = 'UTF-8')
    {
        $this->encoding = $encoding;
    }

    /**
     * $spaces true => replace multiple space+\t+\r+\n by a single space
     */
    public function prepareTxt(string $txt, bool $spaces = true): string
    {
        if ($spaces) {
            // null if the text is not valid in UTF-8
            $txt = preg_replace('/\s+/isu', ' ', $txt) ?? '';
        }
        $txt = str_replace('&euro;', '€', $txt);
        $txt = html_entity_decode($txt, ENT_QUOTES, $this->encoding);
        return $txt;
    }
}

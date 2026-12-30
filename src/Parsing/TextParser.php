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

use Spipu\Html2Pdf\Exception\HtmlParsingException;

class TextParser
{
    /**
     * @param string $txt text to prepare
     * @param bool $spaces true to replace the consecutive spaces and line breaks by one space
     *
     * @throws HtmlParsingException
     */
    public function prepareTxt(string $txt, bool $spaces = true): string
    {
        if (!mb_check_encoding($txt, 'UTF-8')) {
            throw new HtmlParsingException('The text ['.mb_substr(mb_scrub($txt, 'UTF-8'), 0, 50, 'UTF-8').'] is not valid in UTF-8');
        }

        if ($spaces) {
            $txt = preg_replace('/\s+/isu', ' ', $txt);
        }
        $txt = str_replace('&euro;', '€', $txt);
        $txt = html_entity_decode($txt, ENT_QUOTES, 'UTF-8');
        return $txt;
    }
}

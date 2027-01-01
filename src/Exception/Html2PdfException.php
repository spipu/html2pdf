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

use Exception;

class Html2PdfException extends Exception
{
    /**
     * Maximum length of a path in an exception: a data URI contains the whole file
     */
    public const int MAX_PATH_LENGTH = 200;

    /**
     * Details of the error, to add to a log for example
     *
     * @return array<string, string|int|float|null> values by name in snake case, null for a value that is not known
     */
    public function getAdditionalData(): array
    {
        return [];
    }
}

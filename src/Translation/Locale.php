<?php
/**
 * Html2Pdf Library - Locale
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Translation;

use Spipu\Html2Pdf\Exception\LocaleException;

class Locale
{
    static protected ?string $code = null;

    /**
     * @var array<string, string>
     */
    static protected array $list = [];

    static protected ?string $directory = null;

    /**
     * @throws LocaleException
     */
    public static function load(string $code): void
    {
        if (self::$directory === null) {
            self::$directory = __DIR__ . '/locale/';
        }

        // must be in lower case
        $code = strtolower($code);

        // must be [a-z-0-9]
        if (!preg_match('/^([a-z0-9]+)$/isU', $code)) {
            $e = new LocaleException(
                'invalid language code'
            );
            $e->setLocaleCode($code);

            throw $e;
        }

        // save the code
        self::$code = $code;

        // get the name of the locale file
        $file = self::$directory.self::$code.'.csv';

        // the file must exist
        if (!is_file($file)) {
            $e = new LocaleException(
                'unknown language code. You can create the locale file and push it on the Html2Pdf GitHub project.'
            );
            $e->setLocaleCode($code);

            throw $e;
        }

        // load the file
        self::$list = [];
        $handle = fopen($file, 'r');
        while (!feof($handle)) {
            $line = fgetcsv($handle, null, ',', '"', '');
            if (!is_array($line) || count($line) !== 2) {
                continue;
            }
            self::$list[trim($line[0])] = trim($line[1]);
        }
        fclose($handle);
    }

    public static function clean(): void
    {
        self::$code = null;
        self::$list = array();
    }

    public static function get(string $key, string $default = '######'): string
    {
        return (isset(self::$list[$key]) ? self::$list[$key] : $default);
    }
}

<?php
/**
 * Html2Pdf Library - Tests
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

// Run by OpenBasedirTest with open_basedir limited to the project and the temporary folder:
// loads a file outside open_basedir, and displays the warnings that are not silenced
require dirname(__DIR__, 3) . '/vendor/autoload.php';

$outsidePath = $argv[1];

set_error_handler(static function (int $level, string $message): bool {
    if (error_reporting() & $level) {
        echo 'warning: ' . $message . "\n";
    }
    return true;
});

$config = (new Spipu\Html2Pdf\Model\Config())->setImageRequired(false);
$html2pdf = (new Spipu\Html2Pdf\Html2PdfFactory())->create($config);
$html2pdf->writeHTML(
    '<link type="text/css" rel="stylesheet" href="' . $outsidePath . '"><img src="' . $outsidePath . '">'
);
$html2pdf->output('test.pdf', 'S');
echo "default: done\n";

$security = new Spipu\Html2Pdf\Security\Security();
$security->addAllowedDirectory(dirname(__DIR__, 2));
$html2pdf = (new Spipu\Html2Pdf\Html2PdfFactory($security))->create();
try {
    $html2pdf->writeHTML('<img src="' . $outsidePath . '">');
} catch (Spipu\Html2Pdf\Exception\HtmlParsingException $e) {
    echo 'allowed directory: ' . $e->getMessage() . "\n";
}

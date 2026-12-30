<?php
/**
 * Html2Pdf Library - example
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */
require_once dirname(__FILE__).'/../vendor/autoload.php';

use Spipu\Html2Pdf\Exception\ExceptionFormatter;
use Spipu\Html2Pdf\Exception\Html2PdfException;
use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Model\Config;

try {
    $config = (new Config())->setMargins([5, 5, 5, 4]);
    $html2pdf = (new Html2PdfFactory())->create($config);
    $html2pdf->getTcpdf()->SetDisplayMode('fullpage');
    $documentDate = $config->getGenerationDateTime();

    // get the HTML
    ob_start();
    include dirname(__FILE__).'/res/example07a.php';
    include dirname(__FILE__).'/res/example07b.php';
    $content = ob_get_clean();

    $html2pdf->writeHTML($content);
    $html2pdf->output('example07.pdf');
} catch (Html2PdfException $e) {
    $formatter = new ExceptionFormatter($e);
    echo $formatter->getHtmlMessage();
}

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
    ob_start();
    include dirname(__FILE__).'/res/measure.php';
    $content = ob_get_clean();

    $config = (new Config())
        ->setOrientation('L')
        ->setMargins([10, 10, 10, 10]);
    $html2pdf = (new Html2PdfFactory())->create($config);
    $html2pdf->getTcpdf()->SetDisplayMode('fullpage');
    $html2pdf->writeHTML($content);
    $html2pdf->output('measure.pdf');
} catch (Html2PdfException $e) {
    $formatter = new ExceptionFormatter($e);
    echo $formatter->getHtmlMessage();
}

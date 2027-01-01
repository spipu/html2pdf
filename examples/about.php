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

use Spipu\Html2Pdf\Html2PdfFactory;
use Spipu\Html2Pdf\Model\Config;

$config = (new Config())->setMargins([0, 0, 0, 0]);
$html2pdf = (new Html2PdfFactory())->create($config);
$html2pdf->getTcpdf()->SetDisplayMode('fullpage');

ob_start();
include dirname(__FILE__).'/res/about.php';
$content = ob_get_clean();

$html2pdf->writeHTML($content);
$html2pdf->createIndex('Sommaire', 30, 12, false, true, 2, null, '10mm');
$html2pdf->output('about.pdf');

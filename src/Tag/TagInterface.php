<?php
/**
 * Html2Pdf Library - TagInterface interface
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

namespace Spipu\Html2Pdf\Tag;

use Spipu\Html2Pdf\CssConverter;
use Spipu\Html2Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;

interface TagInterface
{
    public function setParsingCssObject(ParsingCss $parsingCss): self;

    public function setCssConverterObject(CssConverter $cssConverter): self;

    public function setPdfObject(TcpdfProxy $pdf): self;

    public function setDebugObject(DebugInterface $debug): self;

    /**
     * get the name of the tag
     */
    public function getName(): string;

    /**
     * Open the HTML tag
     */
    public function open(array $properties): bool;

    /**
     * Close the HTML tag
     */
    public function close(array $properties): bool;
}

<?php
/**
 * Html2Pdf Library - Tag class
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

/**
 * Abstract Tag
 * must be used by all the tags
 */
abstract class AbstractTag implements TagInterface
{
    protected CssConverter $cssConverter;
    protected ParsingCss $parsingCss;
    protected TcpdfProxy $pdf;

    protected ?DebugInterface $debug = null;

    /**
     * PHP constructor.
     */
    public function __construct()
    {

    }

    public function setParsingCssObject(ParsingCss $parsingCss): self
    {
        $this->parsingCss = $parsingCss;

        return $this;
    }

    public function setCssConverterObject(CssConverter $cssConverter): self
    {
        $this->cssConverter = $cssConverter;

        return $this;
    }

    public function setPdfObject(TcpdfProxy $pdf): self
    {
        $this->pdf = $pdf;

        return $this;
    }

    public function setDebugObject(DebugInterface $debug): self
    {
        $this->debug = $debug;

        return $this;
    }
}

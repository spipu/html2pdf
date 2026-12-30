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

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tag;

use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;

interface TagInterface
{
    public function setParsingCssObject(ParsingCss $parsingCss): self;

    public function setCssConverterObject(CssConverter $cssConverter): self;

    public function setPdfObject(TcpdfProxy $pdf): self;

    /**
     * @param DebugInterface|null $debug null if the document is not in debug mode
     */
    public function setDebugObject(?DebugInterface $debug): self;

    public function getName(): string;

    /**
     * Draw the tag, and what must be done before its content
     *
     * @return bool false if the tag ends the current line, when only this line is measured (Layout::$isForOneLine)
     */
    public function open(array $properties): bool;

    /**
     * Do what must be done after the content of the tag
     *
     * @return bool same as open()
     */
    public function close(array $properties): bool;
}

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

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\SvgDrawer;

/**
 * Abstract Default Tag
 * used by all the svg tags
 */
abstract class AbstractSvgTag extends AbstractTag
{
    protected SvgDrawer $svgDrawer;

    public function __construct(SvgDrawer $svgDrawer)
    {
        parent::__construct();

        $this->svgDrawer = $svgDrawer;
    }

    /**
     * @inheritdoc
     */
    public function open(array $properties): bool
    {
        $this->openSvg($properties);
        $this->drawSvg($properties);
        $this->closeSvg();
        return true;
    }

    /**
     * @inheritdoc
     */
    public function close(array $properties): bool
    {
        return true;
    }

    /**
     * Open the SVG tag
     *
     * @throws HtmlParsingException
     */
    protected function openSvg(array $properties): void
    {
        if (!$this->svgDrawer->isDrawing()) {
            $e = new HtmlParsingException('The asked ['.$this->getName().'] tag is not in a [DRAW] tag');
            $e->setInvalidTag($this->getName());
            throw $e;
        }

        $transform = null;
        if (array_key_exists('transform', $properties)) {
            $transform = $this->svgDrawer->prepareTransform($properties['transform']);
        }

        $this->pdf->doTransform($transform);
        $this->parsingCss->save();
    }

    /**
     * Close the SVG tag
     */
    protected function closeSvg(): void
    {
        $this->pdf->undoTransform();

        $this->parsingCss->load();
    }

    /**
     * A drawing action has a value that can not be converted (null)
     */
    protected function hasNullValue(array $actions): bool
    {
        foreach ($actions as $action) {
            if (in_array(null, $action, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Draw the SVG tag
     */
    abstract protected function drawSvg(array $properties): void;
}

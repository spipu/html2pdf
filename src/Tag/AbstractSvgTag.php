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

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tag;

use Spipu\Html2Pdf\Exception\HtmlParsingException;

/**
 * used by all the svg tags
 */
abstract class AbstractSvgTag extends AbstractRendererTag
{
    public function open(array $properties): bool
    {
        if ($this->renderers->getSvg()->isMeasuringLine()) {
            return false;
        }

        $this->openSvg($properties);
        $this->drawSvg($properties);
        $this->closeSvg();
        return true;
    }

    public function close(array $properties): bool
    {
        return true;
    }

    /**
     * @throws HtmlParsingException
     */
    protected function openSvg(array $properties): void
    {
        if (!$this->renderers->getSvg()->isDrawing()) {
            $e = new HtmlParsingException('The asked ['.$this->getName().'] tag is not in a [DRAW] tag');
            $e->setInvalidTag($this->getName());
            throw $e;
        }

        $transform = null;
        if (array_key_exists('transform', $properties)) {
            $transform = $this->renderers->getSvg()->prepareTransform($properties['transform']);
        }

        $this->pdf->doTransform($transform);
        $this->parsingCss->save();
    }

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

    abstract protected function drawSvg(array $properties): void;
}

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
use Spipu\Html2Pdf\Renderer\SvgDrawer;
use Spipu\Html2Pdf\Renderer\SvgPathDrawer;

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

        $this->getDrawer()->addTransform($transform);
        $this->parsingCss->save();
    }

    protected function closeSvg(): void
    {
        $this->getDrawer()->removeTransform();

        $this->parsingCss->load();
    }

    protected function getDrawer(): SvgDrawer
    {
        return $this->renderers->getSvg()->getDrawer();
    }

    /**
     * Read some distances in the attributes of the tag. A missing one is 0
     *
     * @param array $properties attributes of the tag
     * @param array<string, string> $names names of the attributes, with the size used by their percentages: w or h
     *
     * @return float[]|null distances in mm, null if one of them can not be converted
     */
    protected function readDistances(array $properties, array $names): ?array
    {
        $distances = [];
        foreach ($names as $name => $size) {
            $distance = $this->cssConverter->convertToMM($properties[$name] ?? '0', $this->renderers->getSvg()->getProperty($size));
            if ($distance === null) {
                return null;
            }
            $distances[] = $distance;
        }

        return $distances;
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
     * @param array $actions drawing actions, see SvgPathDrawer::draw
     * @param array $properties attributes of the tag
     */
    protected function drawActions(array $actions, array $properties): void
    {
        $style = $this->getDrawer()->setStyle($this->parsingCss->getSvgStyle($this->getName(), $properties));

        // a value that can not be converted: nothing to draw
        if (($actions === []) || $this->hasNullValue($actions)) {
            return;
        }

        (new SvgPathDrawer($this->getDrawer()))->draw($actions, $style);
    }

    abstract protected function drawSvg(array $properties): void;
}

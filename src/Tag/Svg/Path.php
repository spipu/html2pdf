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

namespace Spipu\Html2Pdf\Tag\Svg;

use Spipu\Html2Pdf\Tag\AbstractSvgTag;

class Path extends AbstractSvgTag
{
    // values read by each action: horizontal (x) or vertical (y) distance, angle, or flag
    protected const array VALUES = [
        'A' => ['x', 'y', 'angle', 'flag', 'flag', 'x', 'y'],
        'C' => ['x', 'y', 'x', 'y', 'x', 'y'],
        'H' => ['x'],
        'L' => ['x', 'y'],
        'M' => ['x', 'y'],
        'Q' => ['x', 'y', 'x', 'y'],
        'S' => ['x', 'y', 'x', 'y'],
        'T' => ['x', 'y'],
        'V' => ['y'],
        'Z' => [],
    ];

    // action used by the next values, when they are given without a new action
    protected const array NEXT_ACTIONS = [
        'M' => 'L',
        'm' => 'l',
        'Z' => null,
        'z' => null,
    ];

    public function getName(): string
    {
        return 'path';
    }

    protected function drawSvg(array $properties): void
    {
        $styles = $this->parsingCss->getSvgStyle($this->getName(), $properties);
        $style = $this->pdf->svgSetStyle($styles);

        $actions = $this->readActions($properties['d'] ?? '');

        // a value that can not be converted: nothing to draw
        if (($actions === []) || $this->hasNullValue($actions)) {
            return;
        }

        $this->pdf->svgPolygon($actions, $style);
    }

    /**
     * @param string $path d attribute of the tag
     *
     * @return array<int, array> each action with its values. The reading stops on the first action that is not complete
     */
    protected function readActions(string $path): array
    {
        // read from the end of the array: it is a lot faster on the long paths
        $tokens = array_reverse($this->splitPath($path));

        $actions = [];
        $name = null;
        while ($tokens !== []) {
            // without a new action, the values are the ones of the previous action
            if (($name === null) || ctype_alpha(end($tokens))) {
                $name = array_pop($tokens);
            }

            // an unknown action is refused when it is drawn
            $types = self::VALUES[strtoupper($name)] ?? null;
            if ($types === null) {
                $actions[] = [$name];
                break;
            }

            $action = [$name];
            foreach ($types as $type) {
                if ($tokens === []) {
                    return $actions;
                }

                $value = array_pop($tokens);
                // the space after a flag is optional: "0150" is "0 1 50"
                if (($type === 'flag') && (strlen($value) > 1)) {
                    $tokens[] = substr($value, 1);
                    $value = $value[0];
                }
                $action[] = $this->convertValue($value, $type);
            }
            $actions[] = $action;

            if (array_key_exists($name, self::NEXT_ACTIONS)) {
                $name = self::NEXT_ACTIONS[$name];
            }
        }

        return $actions;
    }

    /**
     * The separators are optional: "M10-5.5.5zm5 5" is "M 10 -5.5 .5 z m 5 5"
     *
     * @return string[] letters of the actions, and values with their unit
     */
    protected function splitPath(string $path): array
    {
        $number = '[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?';
        preg_match_all('/('.$number.')\s*(mm|in|pt|px|%)?|[^\s,]/i', $path, $matches, PREG_SET_ORDER);

        return array_map(
            static fn (array $match): string => (isset($match[1]) ? $match[1].($match[2] ?? '') : $match[0]),
            $matches
        );
    }

    /**
     * @param string $value value written in the path
     * @param string $type see VALUES
     *
     * @return float|int|null distance in mm, angle in degrees, or 0 or 1 for a flag. Null if the value is not valid
     */
    protected function convertValue(string $value, string $type): float|int|null
    {
        switch ($type) {
            case 'x':
                return $this->cssConverter->convertToMM($value, $this->renderers->getSvg()->getProperty('w'));

            case 'y':
                return $this->cssConverter->convertToMM($value, $this->renderers->getSvg()->getProperty('h'));

            case 'flag':
                return (int) ($value === '1');
        }

        return (float) $value;
    }
}

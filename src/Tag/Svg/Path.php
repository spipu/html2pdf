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
namespace Spipu\Html2Pdf\Tag\Svg;

use Spipu\Html2Pdf\Tag\AbstractSvgTag;

class Path extends AbstractSvgTag
{
    // number of values read by each action
    protected const NB_VALUES = [
        'A' => 7,
        'C' => 6,
        'H' => 1,
        'L' => 2,
        'M' => 2,
        'Q' => 4,
        'S' => 4,
        'T' => 2,
        'V' => 1,
    ];

    public function getName(): string
    {
        return 'path';
    }

    protected function drawSvg(array $properties): void
    {
        $styles = $this->parsingCss->getSvgStyle($this->getName(), $properties);
        $style = $this->pdf->svgSetStyle($styles);

        $path = isset($properties['d']) ? $properties['d'] : null;

        if ($path) {
            $path = str_replace(',', ' ', $path);
            $path = preg_replace('/([a-df-zA-DF-Z])([0-9\.\-])/', '$1 $2', $path);
            $path = preg_replace('/([0-9\.])([a-df-zA-DF-Z])/', '$1 $2', $path);
            $path = preg_replace('/([0-9\.])([-])([0-9\.])/', '$1 $2$3', $path);
            $path = preg_replace('/[\s]+/', ' ', trim($path));
            $path = preg_replace('/ ([a-z]{2})/', '$1', $path);
            $path = preg_replace('/Z([a-zA-Z])/', 'Z $1', $path);

            $path = explode(' ', $path);
            foreach ($path as $k => $v) {
                $path[$k] = trim($v);
                if ($path[$k] === '') {
                    unset($path[$k]);
                }
            }
            $path = array_values($path);
            $amountPath = count($path);

            // read each actions in the path
            $actions = array();
            $lastAction = null; // last action found
            for ($k=0; $k<$amountPath; true) {
                // for this actions, we can not have multi coordinate
                if (in_array($lastAction, array('z', 'Z'))) {
                    $lastAction = null;
                }

                // read the new action (forcing if no action before)
                if (preg_match('/^[a-z]+$/i', $path[$k]) || $lastAction === null) {
                    $lastAction = $path[$k];
                    $k++;
                }

                // incomplete action: stop reading, the complete actions found before are drawn
                $nbValues = self::NB_VALUES[strtoupper($lastAction)] ?? 0;
                if ($k + $nbValues > $amountPath) {
                    break;
                }

                $action = array();
                $action[] = $lastAction;
                switch ($lastAction) {
                    case 'C':
                    case 'c':
                        // x1 y1 x2 y2 x y
                        $action[] = $this->cssConverter->convertToMM($path[$k+0], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+1], $this->renderers->getSvg()->getProperty('h'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+2], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+3], $this->renderers->getSvg()->getProperty('h'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+4], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+5], $this->renderers->getSvg()->getProperty('h'));
                        $k+= 6;
                        break;

                    case 'Q':
                    case 'S':
                    case 'q':
                    case 's':
                        // x2 y2 x y
                        $action[] = $this->cssConverter->convertToMM($path[$k+0], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+1], $this->renderers->getSvg()->getProperty('h'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+2], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+3], $this->renderers->getSvg()->getProperty('h'));
                        $k+= 4;
                        break;

                    case 'A':
                    case 'a':
                        // rx ry (angle de deviation de l'axe X) (large-arc-flag) (sweep-flag) x y
                        $action[] = $this->cssConverter->convertToMM($path[$k+0], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+1], $this->renderers->getSvg()->getProperty('h'));
                        $action[] = 1.*$path[$k+2];
                        $action[] = ($path[$k+3] === '1') ? 1 : 0;
                        $action[] = ($path[$k+4] === '1') ? 1 : 0;
                        $action[] = $this->cssConverter->convertToMM($path[$k+5], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+6], $this->renderers->getSvg()->getProperty('h'));
                        $k+= 7;
                        break;

                    case 'M':
                    case 'L':
                    case 'T':
                    case 'm':
                    case 'l':
                    case 't':
                        // x y
                        $action[] = $this->cssConverter->convertToMM($path[$k+0], $this->renderers->getSvg()->getProperty('w'));
                        $action[] = $this->cssConverter->convertToMM($path[$k+1], $this->renderers->getSvg()->getProperty('h'));
                        $k+= 2;
                        break;

                    case 'H':
                    case 'h':
                        // x
                        $action[] = $this->cssConverter->convertToMM($path[$k+0], $this->renderers->getSvg()->getProperty('w'));
                        $k+= 1;
                        break;

                    case 'V':
                    case 'v':
                        // y
                        $action[] = $this->cssConverter->convertToMM($path[$k+0], $this->renderers->getSvg()->getProperty('h'));
                        $k+= 1;
                        break;

                    case 'z':
                    case 'Z':
                        break;

                    default:
                        $k+= 1;
                        break;
                }
                // add the action
                $actions[] = $action;
            }

            // a value that can not be converted: nothing to draw
            if ($this->hasNullValue($actions)) {
                return;
            }

            $this->pdf->svgPolygone($actions, $style);
        }
    }
}

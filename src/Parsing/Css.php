<?php
/**
 * Html2Pdf Library - parsing Css class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Parsing;

use Closure;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

class Css
{
    protected const array RADIUS_CORNERS = [
        'border-top-left-radius' => 'tl',
        'border-top-right-radius' => 'tr',
        'border-bottom-right-radius' => 'br',
        'border-bottom-left-radius' => 'bl',
    ];

    protected CssBorderConverter $borderConverter;
    protected Config $config;
    protected CssConverter $cssConverter;
    protected Stylesheet $stylesheet;
    protected TcpdfProxy $pdf;

    protected bool $onlyLeft = false;       // flag if we are in a sub document => only "text-align:left" is used

    public array $style = [];        // style of the current tag
    public array $parentStyles = []; // styles of its parents, from the first one to the nearest one

    protected int $nbTags = 0; // number of tags already identified

    public function __construct(
        TcpdfProxy $pdf,
        CssConverter $cssConverter,
        CssBorderConverter $borderConverter,
        Stylesheet $stylesheet,
        Config $config
    ) {
        $this->borderConverter = $borderConverter;
        $this->config = $config;
        $this->cssConverter = $cssConverter;
        $this->stylesheet = $stylesheet;
        $this->init();
        $this->setPdf($pdf);
    }

    public function setPdf(TcpdfProxy $pdf): void
    {
        $this->pdf = $pdf;
    }

    /**
     * Use only "text-align:left", because we are in a sub document
     */
    public function setOnlyLeft(): void
    {
        $this->style['text-align'] = 'left';
        $this->onlyLeft = true;
    }

    /**
     * Style of the parent, or of the current tag if it has no parent
     */
    public function getParentStyle(): array
    {
        return $this->parentStyles[count($this->parentStyles) - 1] ?? $this->style;
    }

    protected function init(): void
    {
        $this->parentStyles = [];
        $this->style = [];
        $this->initStyle();
    }

    public function initStyle(): void
    {
        $this->style['id_tag']           = 'body';       // tag name
        $this->style['id_id']            = null;         // tag - attribute id
        $this->style['id_class']         = [];           // tag - classes
        $this->style['id_number']        = 0;            // tag - number of the tag in the document
        $this->style['mini-size']        = 1.;           // specific size report for sup, sub
        $this->style['mini-decal']       = 0;            // specific position report for sup, sub
        $this->style['font-family']      = defined('PDF_FONT_NAME_MAIN') ? PDF_FONT_NAME_MAIN : 'Arial';
        if ($this->config->getDefaultFont()) {
            $this->style['font-family'] = $this->config->getDefaultFont();
        }
        $this->style['font-bold']        = false;
        $this->style['font-italic']      = false;
        $this->style['font-underline']   = false;
        $this->style['font-overline']    = false;
        $this->style['font-linethrough'] = false;
        $this->style['text-transform']   = 'none';
        $this->style['font-size']        = $this->cssConverter->convertFontSize('10pt');
        $this->style['text-indent']      = 0;
        $this->style['text-align']       = 'left';
        $this->style['vertical-align']   = 'middle';
        $this->style['line-height']      = 'normal';

        $this->style['color']            = [0, 0, 0];
        $this->style['list-style-type']  = '';
        $this->style['list-style-image'] = '';

        $this->style['page-break-before'] = null;
        $this->style['page-break-after']  = null;

        $this->resetStyle();
    }

    /**
     * Reset the properties that a tag does not take from its parent
     */
    protected function resetStyle(string $tagName = ''): void
    {
        $border = $this->borderConverter->convert('solid 1px #000000');

        // prepare the Collapse attribute
        $collapse = $this->style['border']['collapse'] ?? false;
        if (!in_array($tagName, ['tr', 'td', 'th', 'thead', 'tbody', 'tfoot'], true)) {
            $collapse = false;
        }

        // set the global css values
        $this->style['position']   = null;
        $this->style['x']          = null;
        $this->style['y']          = null;
        $this->style['width']      = 0;
        $this->style['height']     = 0;
        $this->style['top']        = null;
        $this->style['right']      = null;
        $this->style['bottom']     = null;
        $this->style['left']       = null;
        $this->style['float']      = null;
        $this->style['display']    = null;
        $this->style['rotate']     = null;
        $this->style['opacity']    = 1.;
        $this->style['overflow']   = 'visible';
        $this->style['background'] = ['color' => null, 'image' => null, 'position' => null, 'repeat' => null, 'size' => null];
        $this->style['border']     = $this->createBorders($this->borderConverter->getNoBorder(), 0., $collapse);

        // specific values for some tags
        if (!in_array($tagName, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $this->style['margin'] = array_fill_keys(CssConverter::SIDES, 0);
        }

        if (in_array($tagName, ['input', 'select', 'textarea'], true)) {
            $this->style['vertical-align'] = 'baseline';
            $this->style['border'] = array_merge($this->style['border'], array_fill_keys(CssConverter::SIDES, null));
        }

        if ($tagName === 'p') {
            $this->style['margin']['t'] = null;
            $this->style['margin']['b'] = null;
        }
        if ($tagName === 'blockquote') {
            $this->style['margin']['t'] = 3;
            $this->style['margin']['r'] = 3;
            $this->style['margin']['b'] = 3;
            $this->style['margin']['l'] = 6;
        }
        $this->style['margin-auto'] = false;

        if (in_array($tagName, ['blockquote', 'div', 'fieldset'], true)) {
            $this->style['vertical-align'] = 'top';
        }

        if (in_array($tagName, ['fieldset', 'legend'], true)) {
            $this->style['border'] = $this->createBorders($border, $this->cssConverter->convertToMM('5px'));
        }

        if (in_array($tagName, ['ul', 'li'], true)) {
            $this->style['list-style-type']  = '';
            $this->style['list-style-image'] = '';
        }

        $this->style['padding'] = array_fill_keys(CssConverter::SIDES, 0);
        if (in_array($tagName, ['tr', 'td'], true)) {
            $this->style['padding'] = array_fill_keys(CssConverter::SIDES, $this->cssConverter->convertToMM('1px'));
        }

        if ($tagName === 'hr') {
            $this->style['border'] = $this->createBorders($border);
            $this->cssConverter->convertBackground('#FFFFFF', $this->style['background']);
        }

        $this->style['xc'] = null;
        $this->style['yc'] = null;
    }

    /**
     * Same border on the four sides, with the same radius for the four corners
     */
    protected function createBorders(array $border, float $radius = 0., bool $collapse = false): array
    {
        $borders = array_fill_keys(CssConverter::SIDES, $border);
        $borders['radius'] = array_fill_keys(self::RADIUS_CORNERS, [$radius, $radius]);
        $borders['collapse'] = $collapse;

        return $borders;
    }

    public function fontSet(): void
    {
        $family = strtolower($this->style['font-family']);

        $b = ($this->style['font-bold']        ? 'B' : '');
        $i = ($this->style['font-italic']      ? 'I' : '');
        $u = ($this->style['font-underline']   ? 'U' : '');
        $d = ($this->style['font-linethrough'] ? 'D' : '');
        $o = ($this->style['font-overline']    ? 'O' : '');

        // font style
        $style = $b.$i;

        if ($this->config->getDefaultFont()) {
            if ($family === 'arial') {
                $family='helvetica';
            } elseif ($family === 'symbol' || $family === 'zapfdingbats') {
                $style='';
            }

            $fontKey = $family.$style;
            if (!$this->pdf->isLoadedFont($fontKey) && ($this->pdf->getMissingStyleFontFile($family, $style) === '')) {
                $family = $this->config->getDefaultFont();
            }
        }

        if ($family === 'arial') {
            $family='helvetica';
        } elseif ($family === 'symbol' || $family === 'zapfdingbats') {
            $style='';
        }
        $fontFile = $this->pdf->getMissingStyleFontFile($family, $style);

        // complete style
        $style.= $u.$d.$o;

        // size : mm => pt
        $size = $this->style['font-size'];
        $size = 72 * $size / 25.4;

        $this->pdf->SetFont($family, $style, $this->style['mini-size']*$size, $fontFile);
        $this->pdf->SetTextColorArray($this->style['color']);
        if ($this->style['background']['color']) {
            $this->pdf->SetFillColorArray($this->style['background']['color']);
        } else {
            $this->pdf->SetFillColor(255);
        }
    }

    /**
     * Add a level in the CSS history
     */
    public function save(): void
    {
        $this->parentStyles[] = $this->style;
    }

    /**
     * Remove a level in the CSS history
     */
    public function load(): void
    {
        if (count($this->parentStyles)) {
            $this->style = array_pop($this->parentStyles);
        }
    }

    /**
     * Do an action with the style of a parent of the current tag, then use again the style of the current tag
     *
     * @param int $level number of styles saved before the one of the parent
     * @param Closure $action action to do
     */
    public function executeWithParentStyle(int $level, Closure $action): void
    {
        // the parent is the current tag
        if (!isset($this->parentStyles[$level])) {
            $action();
            return;
        }

        $value = $this->style;
        $table = $this->parentStyles;

        $this->style = $table[$level];
        $this->parentStyles = array_slice($table, 0, $level);
        $this->fontSet();

        $action();

        $this->style = $value;
        $this->parentStyles = $table;
        $this->fontSet();
    }

    /**
     * Restore the Y position (used after a span)
     */
    public function restorePosition(): void
    {
        // tag not positioned in this document: a line measured from inside the tag
        if ($this->style['y'] === null) {
            return;
        }

        if ((float) $this->style['y'] === (float) $this->pdf->GetY()) {
            $this->pdf->SetY($this->style['yc'], false);
        }
    }

    /**
     * Set the New position for the current Tag
     */
    public function setPosition(): void
    {
        $currentX = $this->pdf->GetX();
        $currentY = $this->pdf->GetY();

        $this->style['xc'] = $currentX;
        $this->style['yc'] = $currentY;

        if ($this->style['position'] === 'relative' || $this->style['position'] === 'absolute') {
            if ($this->style['right'] !== null) {
                $x = $this->getLastWidth(true) - $this->style['right'] - $this->style['width'];
                if ($this->style['margin']['r']) {
                    $x-= $this->style['margin']['r'];
                }
            } else {
                $x = $this->style['left'];
                if ($this->style['margin']['l']) {
                    $x+= $this->style['margin']['l'];
                }
            }

            if ($this->style['bottom'] !== null) {
                $y = $this->getLastHeight(true) - $this->style['bottom'] - $this->style['height'];
                if ($this->style['margin']['b']) {
                    $y-= $this->style['margin']['b'];
                }
            } else {
                $y = $this->style['top'];
                if ($this->style['margin']['t']) {
                    $y+= $this->style['margin']['t'];
                }
            }

            if ($this->style['position'] === 'relative') {
                $this->style['x'] = $currentX + $x;
                $this->style['y'] = $currentY + $y;
            } else {
                $this->style['x'] = $this->getLastAbsoluteX()+$x;
                $this->style['y'] = $this->getLastAbsoluteY()+$y;
            }
        } else {
            $this->style['x'] = $currentX;
            $this->style['y'] = $currentY;
            if ($this->style['margin']['l']) {
                $this->style['x']+= $this->style['margin']['l'];
            }
            if ($this->style['margin']['t']) {
                $this->style['y']+= $this->style['margin']['t'];
            }
        }

        $this->pdf->SetXY($this->style['x'], $this->style['y']);
    }

    /**
     * Analyze the CSS style to convert it into Form style
     */
    public function getFormStyle(): array
    {
        $prop = [
            'alignment' => $this->style['text-align']
        ];

        if (isset($this->style['background']['color']) && is_array($this->style['background']['color'])) {
            $prop['fillColor'] = $this->style['background']['color'];
        }

        if (isset($this->style['border']['t']['color'])) {
            $prop['strokeColor'] = $this->style['border']['t']['color'];
        }

        // TCPDF wants a whole number of points, a thin border must not disappear
        if (isset($this->style['border']['t']['width'])) {
            $width = $this->style['border']['t']['width'] * 72. / 25.4;
            $prop['lineWidth'] = (($width > 0.) ? max(1, (int) round($width)) : 0);
        }

        if (isset($this->style['border']['t']['type'])) {
            $prop['borderStyle'] = (in_array($this->style['border']['t']['type'], ['dashed', 'dotted'], true) ? 'dashed' : 'solid');
        }

        if (!empty($this->style['color'])) {
            $prop['textColor'] = $this->style['color'];
        }

        if (!empty($this->style['font-size'])) {
            $prop['textSize'] = $this->style['font-size'];
        }

        return $prop;
    }

    /**
     * Analyze the CSS style to convert it into SVG style
     */
    public function getSvgStyle(string $tagName, array $param): array
    {
        $this->identifyTag(strtolower($tagName), $param);

        if (!isset($this->style['svg'])) {
            $this->style['svg'] = [
                'stroke'         => null,
                'stroke-width'   => $this->cssConverter->convertToMM('1pt'),
                'fill'           => null,
                'fill-opacity'   => null,
            ];
        }

        // CSS style
        $styles = $this->getFromCSS();

        // adding the style from the tag
        $styles = array_merge($styles, $param['style']);

        if (isset($styles['stroke'])) {
            $this->style['svg']['stroke'] = $this->convertSvgColor($styles['stroke'], $this->style['svg']['stroke']);
        }
        if (isset($styles['stroke-width'])) {
            $this->style['svg']['stroke-width'] = $this->cssConverter->convertToMM($styles['stroke-width']);
        }
        if (isset($styles['fill'])) {
            $this->style['svg']['fill'] = $this->convertSvgColor($styles['fill'], $this->style['svg']['fill']);
        }
        if (isset($styles['fill-opacity'])) {
            $this->style['svg']['fill-opacity'] = $this->cssConverter->convertOpacity($styles['fill-opacity'])
                ?? $this->style['svg']['fill-opacity'];
        }

        return $this->style['svg'];
    }

    /**
     * @param string $css color, or none for no color
     * @param array|null $current color to keep if the value is not valid, null if there is none
     *
     * @return array|null color, [null, null, null] for no color, null if it is not given
     */
    protected function convertSvgColor(string $css, ?array $current): ?array
    {
        if (strtolower($css) === 'none') {
            $css = 'transparent';
        }

        return $this->cssConverter->convertToColor($css) ?? $current;
    }

    /**
     * Keep what is used by the CSS selectors to find the tag
     */
    protected function identifyTag(string $tagName, array $param): void
    {
        $id = strtolower(trim($param['id'] ?? ''));
        if ($id === '') {
            $id = null;
        }

        // a li is opened twice, for its row and for its cell: it is the same tag
        if (($tagName !== 'li') || ($this->style['id_tag'] !== 'li')) {
            $this->nbTags++;
            $this->style['id_number'] = $this->nbTags;
        }

        $classes = str_replace('[[page_cu]]', (string) $this->pdf->getMyNumPage(), strtolower($param['class'] ?? ''));

        $this->style['id_tag'] = $tagName;
        $this->style['id_id'] = $id;
        $this->style['id_class'] = preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY);
    }

    /**
     * Analyze the CSS properties from the HTML parsing
     *
     * @param string $tagName name of the tag
     * @param array $param attributes of the tag, see TagParser::analyzeTag
     * @param array<string, mixed> $defaultStyle values to use if the CSS of the tag does not give them
     *
     * @return bool false for a cell with a width in percent: it includes the borders
     */
    public function analyse(string $tagName, array $param, array $defaultStyle = []): bool
    {
        $tagName = strtolower($tagName);
        $this->identifyTag($tagName, $param);

        // get the css styles from class
        $styles = $this->getFromCSS();

        // merge with the css styles from tag
        $styles = array_merge($styles, $param['style']);
        if (isset($param['#allwidth']) && !isset($styles['width'])) {
            $styles['width'] = '100%';
        }

        // reset some styles, depending on the tag name
        $this->resetStyle($tagName);

        foreach ($defaultStyle as $property => $value) {
            $this->style[$property] = (is_array($value) ? array_replace($this->style[$property], $value) : $value);
        }

        // the position is read first: the values in percent depend on it
        if (isset($styles['position'])) {
            $styles = ['position' => $styles['position']] + $styles;
        }

        foreach ($styles as $property => $val) {
            // PHP converts a name that is a number into an integer: it is not a CSS property
            if (is_string($property)) {
                $this->readProperty($property, $val, $tagName);
            }
        }

        $this->removeBordersWithoutStyle();
        $this->completeParagraphMargins();

        // force the text align to left, if asked by the document renderer
        if ($this->onlyLeft) {
            $this->style['text-align'] = 'left';
        }

        $hasWidth = isset($styles['width']);
        $isPercentWidth = ($hasWidth && $this->style['width'] && str_ends_with($styles['width'], '%'));

        $this->completeWidth($tagName, $hasWidth, $isPercentWidth);
        $this->completeHeight($tagName);
        $this->convertSides();
        $this->placeBetweenSides($tagName);

        $isPercentCell = ($isPercentWidth && $this->isCell($tagName));
        if ($isPercentCell) {
            $this->style['width'] = max(0, $this->style['width'] - $this->cssConverter->convertToMM($param['cellspacing'] ?? '2px'));
        }

        return !$isPercentCell;
    }

    /**
     * Read one CSS property, and ignore it if it is not known. A value that is not valid is ignored too, except if it is said otherwise
     */
    protected function readProperty(string $property, string $val, string $tagName): void
    {
        // the keywords can be written in upper case, but not the names of the fonts and of the files
        if (($property !== 'font-family') && (stripos($val, 'url(') === false)) {
            $val = strtolower($val);
        }

        switch ($property) {
            case 'font-family':
                $this->readFontFamily($val);
                break;

            case 'font-weight':
                $this->style['font-bold'] = $this->cssConverter->convertFontWeight($val) ?? $this->style['font-bold'];
                break;

            case 'font-style':
                $this->style['font-italic'] = $this->cssConverter->convertFontStyle($val) ?? $this->style['font-italic'];
                break;

            case 'text-decoration':
                $this->readTextDecoration($val);
                break;

            case 'text-indent':
                $this->style['text-indent'] = $this->cssConverter->convertToMM($val);
                break;

            case 'text-transform':
                $this->style['text-transform'] = $this->getKeyword($val, ['capitalize', 'lowercase', 'none', 'uppercase'])
                    ?? $this->style['text-transform'];
                break;

            case 'font-size':
                // a null size is ignored too
                $this->style['font-size'] = ($this->cssConverter->convertFontSize($val, $this->style['font-size']) ?: $this->style['font-size']);
                break;

            case 'color':
                $this->readColor($val, $tagName);
                break;

            case 'text-align':
                $val = ['start' => 'left', 'end' => 'right'][$val] ?? $val;
                $this->style['text-align'] = $this->getKeyword($val, ['center', 'justify', 'left', 'li_right', 'right'])
                    ?? $this->style['text-align'];
                break;

            case 'width':
            case 'max-width':
                $this->style[$property] = $this->cssConverter->convertToMM($val, $this->getLastWidth());
                break;

            case 'height':
            case 'max-height':
                $this->style[$property] = $this->cssConverter->convertToMM($val, $this->getLastHeight());
                break;

            case 'line-height':
                if (preg_match('/^[0-9\.]+$/isU', $val) && is_numeric($val)) {
                    $val = floor($val*100).'%';
                }
                $this->style['line-height'] = $val;
                break;

            case 'rotate':
                $this->readRotation($val);
                break;

            case 'opacity':
                $this->style['opacity'] = $this->cssConverter->convertOpacity($val) ?? $this->style['opacity'];
                break;

            case 'overflow':
                $this->style['overflow'] = $this->getKeyword($val, ['hidden']) ?? 'visible';
                break;

            case 'padding':
                foreach ($this->cssConverter->splitSides($val) as $side => $sideValue) {
                    $this->style['padding'][$side] = $this->cssConverter->convertToMM($sideValue);
                }
                break;

            case 'padding-top':
            case 'padding-right':
            case 'padding-bottom':
            case 'padding-left':
                $side = CssConverter::SIDES[substr($property, strlen('padding-'))];
                $this->style['padding'][$side] = $this->cssConverter->convertToMM($val);
                break;

            case 'margin':
                $this->readMargins($val);
                break;

            case 'margin-top':
            case 'margin-right':
            case 'margin-bottom':
            case 'margin-left':
                $this->setMargin(CssConverter::SIDES[substr($property, strlen('margin-'))], $val);
                break;

            case 'border':
                $border = $this->borderConverter->convert($val);
                if ($border !== null) {
                    $this->style['border'] = array_merge($this->style['border'], array_fill_keys(CssConverter::SIDES, $border));
                }
                break;

            case 'border-color':
            case 'border-style':
            case 'border-width':
                $this->setBorders(substr($property, strlen('border-')), $val);
                break;

            case 'border-top-color':
            case 'border-top-style':
            case 'border-top-width':
            case 'border-right-color':
            case 'border-right-style':
            case 'border-right-width':
            case 'border-bottom-color':
            case 'border-bottom-style':
            case 'border-bottom-width':
            case 'border-left-color':
            case 'border-left-style':
            case 'border-left-width':
                [, $side, $name] = explode('-', $property);
                $this->setBorder(CssConverter::SIDES[$side], $name, $val);
                break;

            case 'border-collapse':
                if ($tagName === 'table') {
                    $this->style['border']['collapse'] = ($val === 'collapse');
                }
                break;

            case 'border-radius':
                $this->style['border']['radius'] = $this->borderConverter->convertRadius($val) ?? $this->style['border']['radius'];
                break;

            case 'border-top-left-radius':
            case 'border-top-right-radius':
            case 'border-bottom-right-radius':
            case 'border-bottom-left-radius':
                $corner = self::RADIUS_CORNERS[$property];
                $this->style['border']['radius'][$corner] = $this->borderConverter->convertCornerRadius($val)
                    ?? $this->style['border']['radius'][$corner];
                break;

            case 'border-top':
            case 'border-right':
            case 'border-bottom':
            case 'border-left':
                $side = CssConverter::SIDES[substr($property, strlen('border-'))];
                $this->style['border'][$side] = $this->borderConverter->convert($val) ?? $this->style['border'][$side];
                break;

            case 'background-color':
                $this->style['background']['color'] = $this->cssConverter->convertBackgroundColor(
                    $val,
                    $this->style['background']['color']
                );
                break;

            case 'background-image':
                $this->style['background']['image'] = $this->cssConverter->convertImage($val);
                break;

            case 'background-position':
                $this->style['background']['position'] = $this->cssConverter->convertBackgroundPosition($val)
                    ?? $this->style['background']['position'];
                break;

            case 'background-repeat':
                $this->style['background']['repeat'] = $this->cssConverter->convertBackgroundRepeat($val);
                break;

            case 'background-size':
                $this->style['background']['size'] = $this->cssConverter->convertBackgroundSize($val);
                break;

            case 'background':
                $this->cssConverter->convertBackground($val, $this->style['background']);
                break;

            case 'position':
                $this->style['position'] = $this->getKeyword($val, ['absolute', 'relative']);
                break;

            case 'float':
                $this->style['float'] = $this->getKeyword($val, ['left', 'right']);
                break;

            case 'display':
                $this->style['display'] = $this->getKeyword($val, ['block', 'inline', 'none']);
                break;

            case 'top':
            case 'bottom':
            case 'left':
            case 'right':
                $this->style[$property] = $val;
                break;

            case 'list-style':
                $this->style['list-style-type'] = $val;
                break;

            case 'list-style-image':
            case 'list-style-type':
            case 'page-break-after':
            case 'page-break-before':
            case 'start':
            case 'vertical-align':
                $this->style[$property] = $val;
                break;
        }
    }

    /**
     * @param string[] $keywords keywords that can be used
     *
     * @return string|null null if the value is not one of them
     */
    protected function getKeyword(string $css, array $keywords): ?string
    {
        if (!in_array($css, $keywords, true)) {
            return null;
        }

        return $css;
    }

    /**
     * Only the first font of a list is used
     */
    protected function readFontFamily(string $css): void
    {
        $family = trim(trim(explode(',', $css)[0]), '\'"');
        if ($family && (strtolower($family) !== 'inherit')) {
            $this->style['font-family'] = $family;
        }
    }

    protected function readTextDecoration(string $css): void
    {
        $values = explode(' ', $css);
        if (array_intersect($values, ['line-through', 'none', 'overline', 'underline']) === []) {
            return;
        }

        $this->style['font-underline'] = in_array('underline', $values, true);
        $this->style['font-overline'] = in_array('overline', $values, true);
        $this->style['font-linethrough'] = in_array('line-through', $values, true);
    }

    /**
     * The color of a horizontal line is the one of its borders
     */
    protected function readColor(string $css, string $tagName): void
    {
        $this->style['color'] = $this->cssConverter->convertToColor($css) ?? $this->style['color'];
        if ($tagName !== 'hr') {
            return;
        }

        foreach (CssConverter::SIDES as $side) {
            $this->style['border'][$side]['color'] = $this->style['color'];
        }
    }

    /**
     * Only the quarter turns are possible, the other angles give no rotation
     */
    protected function readRotation(string $css): void
    {
        $this->style['rotate'] = null;
        if (is_numeric($css) && in_array((float) $css, [0., -90., 90., 180., 270., -180., -270.], true)) {
            $this->style['rotate'] = ((int) $css + 360) % 360;
        }
    }

    protected function readMargins(string $css): void
    {
        if ($css === 'auto') {
            $this->style['margin-auto'] = true;
            return;
        }

        foreach ($this->cssConverter->splitSides($css) as $side => $value) {
            $this->setMargin($side, $value);
        }
    }

    /**
     * The top and bottom margins of a paragraph are null until they are given: the height of its text by default
     */
    protected function completeParagraphMargins(): void
    {
        $this->style['margin']['t'] = $this->style['margin']['t'] ?? $this->style['font-size'];
        $this->style['margin']['b'] = $this->style['margin']['b'] ?? $this->style['font-size'];
    }

    protected function isCell(string $tagName): bool
    {
        return in_array($tagName, ['td', 'th'], true);
    }

    /**
     * The padding and the borders of a cell are added to its size by the table, and the ones of an image by its renderer
     */
    protected function isContentSize(string $tagName): bool
    {
        return ($this->isCell($tagName) || ($tagName === 'img'));
    }

    /**
     * Padding and borders of two opposite sides, in mm. The fields of a form have no border: TCPDF draws its own one
     */
    protected function getBoxSize(string $firstSide, string $secondSide): float
    {
        $size = ($this->style['border'][$firstSide]['width'] ?? 0.) + ($this->style['border'][$secondSide]['width'] ?? 0.);

        return $size + (float) $this->style['padding'][$firstSide] + (float) $this->style['padding'][$secondSide];
    }

    /**
     * Width with the padding and the borders
     *
     * @param string $tagName name of the tag
     * @param bool $hasWidth true if the CSS gives a width
     * @param bool $isPercentWidth true if this width is in percent: it already contains the padding and the borders
     */
    protected function completeWidth(string $tagName, bool $hasWidth, bool $isPercentWidth): void
    {
        if (!$hasWidth && ($this->style['position'] !== 'absolute') && in_array($tagName, ['blockquote', 'div', 'fieldset'], true)) {
            $this->style['width'] = $this->getLastWidth() - ($this->style['margin']['l'] + $this->style['margin']['r']);
            return;
        }

        if ($isPercentWidth) {
            if (!in_array($tagName, ['blockquote', 'div', 'fieldset', 'hr', 'li', 'ol', 'p', 'table', 'ul'], true)) {
                $this->style['width'] = max(0, $this->style['width'] - $this->getBoxSize('l', 'r'));
            }
            return;
        }

        if ($this->style['width'] && !$this->isContentSize($tagName)) {
            $this->style['width'] += $this->getBoxSize('l', 'r');
        }
    }

    /**
     * Height with the padding and the borders
     */
    protected function completeHeight(string $tagName): void
    {
        if ($this->style['height'] && !$this->isContentSize($tagName)) {
            $this->style['height'] += $this->getBoxSize('t', 'b');
        }
    }

    /**
     * Convert the distances from the sides of the parent into mm
     */
    protected function convertSides(): void
    {
        $sizes = [
            'top'    => $this->getLastHeight(true),
            'bottom' => $this->getLastHeight(true),
            'left'   => $this->getLastWidth(true),
            'right'  => $this->getLastWidth(true),
        ];
        foreach ($sizes as $side => $size) {
            if ($this->style[$side] !== null) {
                $this->style[$side] = $this->cssConverter->convertToMM($this->style[$side], $size);
            }
        }
    }

    /**
     * Like in HTML, an absolute block without size is stretched between its opposite sides, except if it is turned.
     * In the other cases, the left and the top are used, and not the right and the bottom
     */
    protected function placeBetweenSides(string $tagName): void
    {
        $isStretched = (
            ($this->style['position'] === 'absolute')
            && in_array($tagName, ['blockquote', 'div', 'fieldset', 'pre'], true)
            && !in_array($this->style['rotate'], [90, 270], true)
        );

        if (($this->style['left'] !== null) && ($this->style['right'] !== null)) {
            if ($isStretched && !$this->style['width']) {
                $margins = $this->style['margin']['l'] + $this->style['margin']['r'];
                $width = $this->getLastWidth(true) - $this->style['left'] - $this->style['right'] - $margins;
                $this->style['width'] = max(0., $width);
            }
            $this->style['right'] = null;
        }

        if (($this->style['top'] !== null) && ($this->style['bottom'] !== null)) {
            if ($isStretched && !$this->style['height']) {
                $margins = $this->style['margin']['t'] + $this->style['margin']['b'];
                $height = $this->getLastHeight(true) - $this->style['top'] - $this->style['bottom'] - $margins;
                $this->style['height'] = max(0., $height);
            }
            $this->style['bottom'] = null;
        }
    }

    /**
     * Get the height of the current line, in mm
     */
    public function getLineHeight(): float
    {
        $normal = '108%';

        $val = $this->style['line-height'];
        if ($val === 'normal') {
            $val = $normal;
        }

        $lineHeight = $this->cssConverter->convertToMM($val, $this->style['font-size']);

        // unit not supported (em, rem, inherit...): normal line height, as if the property was not given
        if ($lineHeight === null) {
            $lineHeight = $this->cssConverter->convertToMM($normal, $this->style['font-size']);
        }

        return $lineHeight;
    }

    /**
     * Nearest parent that matches a condition
     */
    protected function findParent(Closure $condition): ?array
    {
        for ($level = count($this->parentStyles) - 1; $level >= 0; $level--) {
            if ($condition($this->parentStyles[$level])) {
                return $this->parentStyles[$level];
            }
        }

        return null;
    }

    /**
     * Like in HTML, the size of an absolute tag depends on its nearest parent that has a position, and not on the other ones
     */
    protected function isContainer(array $parent): bool
    {
        return (($this->style['position'] !== 'absolute') || ($parent['position'] !== null));
    }

    /**
     * Width of the parent, in mm
     */
    public function getLastWidth(bool $withPaddingAndBorder = false): float
    {
        $parent = $this->findParent(fn (array $parent): bool => ($parent['width'] && $this->isContainer($parent)));
        if ($parent !== null) {
            $width = $parent['width'];
            if ($withPaddingAndBorder) {
                $width += $parent['border']['l']['width'] + $parent['padding']['l'] + 0.02;
                $width += $parent['border']['r']['width'] + $parent['padding']['r'] + 0.02;
            }
            return (float) $width;
        }

        return $this->pdf->getW() - $this->pdf->getlMargin() - $this->pdf->getrMargin();
    }

    /**
     * Height of the parent, in mm
     */
    public function getLastHeight(bool $withPaddingAndBorder = false): float
    {
        $parent = $this->findParent(fn (array $parent): bool => ($parent['height'] && $this->isContainer($parent)));
        if ($parent !== null) {
            $height = $parent['height'];
            if ($withPaddingAndBorder) {
                $height += $parent['border']['t']['width'] + $parent['padding']['t'] + 0.02;
                $height += $parent['border']['b']['width'] + $parent['padding']['b'] + 0.02;
            }
            return (float) $height;
        }

        return $this->pdf->getH() - $this->pdf->gettMargin() - $this->pdf->getbMargin();
    }

    /**
     * @return string|null left, right, or null if there is no float
     */
    public function getFloat(): ?string
    {
        if ($this->style['float'] === 'left') {
            return 'left';
        }
        if ($this->style['float'] === 'right') {
            return 'right';
        }
        return null;
    }

    /**
     * Get the background of the parent, null if there is no parent
     *
     * @return array{color: array|null, image: string|null, position: array|null, repeat: bool[]|null}|null
     */
    public function getLastBackground(): ?array
    {
        $level = array_key_last($this->parentStyles);
        if ($level === null) {
            return null;
        }

        return $this->parentStyles[$level]['background'];
    }

    protected function getLastAbsoluteX(): float
    {
        $parent = $this->findParent(static fn (array $parent): bool => ($parent['x'] && $parent['position']));

        return $parent['x'] ?? $this->pdf->getlMargin();
    }

    protected function getLastAbsoluteY(): float
    {
        $parent = $this->findParent(static fn (array $parent): bool => ($parent['y'] && $parent['position']));

        return $parent['y'] ?? $this->pdf->gettMargin();
    }

    /**
     * Get the CSS properties of the current tag
     */
    protected function getFromCSS(): array
    {
        // the style of a tag can be saved several times
        $tags = [];
        foreach ([...$this->parentStyles, $this->style] as $value) {
            $tags[$value['id_number']] = $value;
        }

        return $this->stylesheet->getProperties(array_values($tags));
    }

    protected function setMargin(string $side, string $css): void
    {
        $parentSize = $this->getLastWidth();
        if (in_array($side, ['t', 'b'], true)) {
            $parentSize = $this->getLastHeight();
        }

        $this->style['margin'][$side] = $this->cssConverter->convertToMM($css, $parentSize);
    }

    /**
     * Set a property of the four borders
     *
     * @param string $name color, style or width
     * @param string $css from 1 to 4 values: top, right, bottom and left
     */
    protected function setBorders(string $name, string $css): void
    {
        foreach ($this->cssConverter->splitSides($css) as $side => $value) {
            $this->setBorder($side, $name, $value);
        }
    }

    /**
     * Set a property of one border. A value that is not valid is ignored
     */
    protected function setBorder(string $side, string $name, string $css): void
    {
        switch ($name) {
            case 'color':
                $color = $this->cssConverter->convertToColor($css);
                if ($color !== null) {
                    $this->style['border'][$side]['color'] = $color;
                }
                break;

            case 'style':
                if (in_array($css, ['hidden', 'none'], true)) {
                    $this->style['border'][$side]['type'] = 'none';
                }
                if (in_array($css, CssBorderConverter::STYLES, true)) {
                    $this->style['border'][$side]['type'] = $css;
                }
                break;

            case 'width':
                $width = $this->cssConverter->convertToMM($css);
                if (($width !== null) && ($width >= 0.) && !str_ends_with($css, '%')) {
                    $this->style['border'][$side]['width'] = $width;
                }
                break;
        }
    }

    /**
     * Like in HTML, a border without style has no width, whatever the order of the properties
     */
    protected function removeBordersWithoutStyle(): void
    {
        foreach (CssConverter::SIDES as $side) {
            if (($this->style['border'][$side]['type'] ?? '') === 'none') {
                $this->style['border'][$side]['width'] = 0;
            }
        }
    }
}

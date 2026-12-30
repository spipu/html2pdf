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
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Model\CssSelector;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;
use Spipu\Html2Pdf\Security\FileLoader;

class Css
{
    protected const array SIDES = [
        'top' => 't',
        'right' => 'r',
        'bottom' => 'b',
        'left' => 'l',
    ];

    protected const array BORDER_TYPES = [
        'dashed',
        'dotted',
        'double',
        'solid',
    ];

    protected const array NO_BORDER = [
        'type' => 'none',
        'width' => 0,
        'color' => [0, 0, 0],
    ];

    protected const array RADIUS_CORNERS = [
        'border-top-left-radius' => 'tl',
        'border-top-right-radius' => 'tr',
        'border-bottom-right-radius' => 'br',
        'border-bottom-left-radius' => 'bl',
    ];

    protected CssConverter $cssConverter;
    protected CssSelectorParser $selectorParser;
    protected TcpdfProxy $pdf;
    protected StylesheetLoader $stylesheetLoader;
    protected TagParser $tagParser;

    protected bool $onlyLeft = false;       // flag if we are in a sub document => only "text-align:left" is used
    protected ?string $defaultFont = null; // default font to use if the asked font does not exist

    public array $style = [];        // style of the current tag
    public array $parentStyles = []; // styles of its parents, from the first one to the nearest one

    /**
     * CSS rules, in their order
     *
     * @var array<int, array{selector: CssSelector, properties: array<string, string>}>
     */
    protected array $rules = [];

    protected int $nbTags = 0; // number of tags already identified

    public function __construct(
        TcpdfProxy $pdf,
        TagParser $tagParser,
        CssConverter $cssConverter,
        FileLoader $fileLoader
    ) {
        $this->selectorParser = new CssSelectorParser();
        $this->stylesheetLoader = new StylesheetLoader($fileLoader);
        $this->cssConverter = $cssConverter;
        $this->init();
        $this->setPdf($pdf);
        $this->tagParser = $tagParser;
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

   /**
    * Define the Default Font to use, if the font does not exist, or if no font asked.
    * If null: Arial for no font asked, and error for a font that does not exist.
    * Return the old default font-family
    */
    public function setDefaultFont(?string $default = null): ?string
    {
        $old = $this->defaultFont;
        $this->defaultFont = $default;
        if ($default) {
            $this->style['font-family'] = $default;
        }
        return $old;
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
        if (($this->defaultFont !== null) && ($this->defaultFont !== '')) {
            $this->style['font-family'] = $this->defaultFont;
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
        $border = $this->readBorder('solid 1px #000000');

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
        $this->style['border']     = $this->createBorders($this->readBorder('none'), 0., $collapse);

        // specific values for some tags
        if (!in_array($tagName, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $this->style['margin'] = array_fill_keys(self::SIDES, 0);
        }

        if (in_array($tagName, ['input', 'select', 'textarea'], true)) {
            $this->style['vertical-align'] = 'baseline';
            $this->style['border'] = array_merge($this->style['border'], array_fill_keys(self::SIDES, null));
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

        $this->style['padding'] = array_fill_keys(self::SIDES, 0);
        if (in_array($tagName, ['tr', 'td'], true)) {
            $this->style['padding'] = array_fill_keys(self::SIDES, $this->cssConverter->convertToMM('1px'));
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
        $borders = array_fill_keys(self::SIDES, $border);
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

        if ($this->defaultFont) {
            if ($family === 'arial') {
                $family='helvetica';
            } elseif ($family === 'symbol' || $family === 'zapfdingbats') {
                $style='';
            }

            $fontKey = $family.$style;
            if (!$this->pdf->isLoadedFont($fontKey) && ($this->pdf->getMissingStyleFontFile($family, $style) === '')) {
                $family = $this->defaultFont;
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

        // some flags
        $correctWidth = false;
        $noWidth = true;

        // the position is read first: the values in percent depend on it
        if (isset($styles['position'])) {
            $styles = ['position' => $styles['position']] + $styles;
        }

        // read all the css styles
        foreach ($styles as $property => $val) {
            // the keywords can be written in upper case, but not the names of the fonts and of the files
            if (($property !== 'font-family') && (stripos($val, 'url(') === false)) {
                $val = strtolower($val);
            }

            switch ($property) {
                case 'font-family':
                    $val = explode(',', $val);
                    $val = trim($val[0]);
                    $val = trim($val, '\'"');
                    if ($val && strtolower($val) !== 'inherit') {
                        $this->style['font-family'] = $val;
                    }
                    break;

                case 'font-weight':
                    $this->style['font-bold'] = $this->cssConverter->convertFontWeight($val) ?? $this->style['font-bold'];
                    break;

                case 'font-style':
                    $this->style['font-italic'] = $this->cssConverter->convertFontStyle($val) ?? $this->style['font-italic'];
                    break;

                case 'text-decoration':
                    $val = explode(' ', $val);
                    if (array_intersect($val, ['line-through', 'none', 'overline', 'underline']) === []) {
                        break;
                    }
                    $this->style['font-underline']   = (in_array('underline', $val, true));
                    $this->style['font-overline']    = (in_array('overline', $val, true));
                    $this->style['font-linethrough'] = (in_array('line-through', $val, true));
                    break;

                case 'text-indent':
                    $this->style['text-indent'] = $this->cssConverter->convertToMM($val);
                    break;

                case 'text-transform':
                    if (in_array($val, ['capitalize', 'lowercase', 'none', 'uppercase'], true)) {
                        $this->style['text-transform'] = $val;
                    }
                    break;

                case 'font-size':
                    $val = $this->cssConverter->convertFontSize($val, $this->style['font-size']);
                    if ($val) {
                        $this->style['font-size'] = $val;
                    }
                    break;

                case 'color':
                    $this->style['color'] = $this->cssConverter->convertToColor($val) ?? $this->style['color'];
                    if ($tagName === 'hr') {
                        foreach (self::SIDES as $side) {
                            $this->style['border'][$side]['color'] = $this->style['color'];
                        }
                    }
                    break;

                case 'text-align':
                    $val = ['start' => 'left', 'end' => 'right'][$val] ?? $val;
                    if (in_array($val, ['center', 'justify', 'left', 'li_right', 'right'], true)) {
                        $this->style['text-align'] = $val;
                    }
                    break;

                case 'vertical-align':
                    $this->style['vertical-align'] = $val;
                    break;

                case 'width':
                    $this->style['width'] = $this->cssConverter->convertToMM($val, $this->getLastWidth());
                    if ($this->style['width'] && str_ends_with($val, '%')) {
                        $correctWidth=true;
                    }
                    $noWidth = false;
                    break;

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
                    $this->style['rotate'] = null;
                    if (is_numeric($val) && in_array((float) $val, [0., -90., 90., 180., 270., -180., -270.], true)) {
                        $this->style['rotate'] = ((int) $val + 360) % 360;
                    }
                    break;

                case 'opacity':
                    $this->style['opacity'] = $this->cssConverter->convertOpacity($val) ?? $this->style['opacity'];
                    break;

                case 'overflow':
                    if (!in_array($val, ['visible', 'hidden'], true)) {
                        $val = 'visible';
                    }
                    $this->style['overflow'] = $val;
                    break;

                case 'padding':
                    foreach ($this->splitSides($val) as $side => $sideValue) {
                        $this->style['padding'][$side] = $this->cssConverter->convertToMM($sideValue);
                    }
                    break;

                case 'padding-top':
                case 'padding-right':
                case 'padding-bottom':
                case 'padding-left':
                    $side = self::SIDES[substr($property, strlen('padding-'))];
                    $this->style['padding'][$side] = $this->cssConverter->convertToMM($val);
                    break;

                case 'margin':
                    if ($val === 'auto') {
                        $this->style['margin-auto'] = true;
                        break;
                    }
                    foreach ($this->splitSides($val) as $side => $sideValue) {
                        $this->setMargin($side, $sideValue);
                    }
                    break;

                case 'margin-top':
                case 'margin-right':
                case 'margin-bottom':
                case 'margin-left':
                    $this->setMargin(self::SIDES[substr($property, strlen('margin-'))], $val);
                    break;

                case 'border':
                    $border = $this->parseBorder($val);
                    if ($border !== null) {
                        $this->style['border'] = array_merge($this->style['border'], array_fill_keys(self::SIDES, $border));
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
                    $this->setBorder(self::SIDES[$side], $name, $val);
                    break;

                case 'border-collapse':
                    if ($tagName === 'table') {
                        $this->style['border']['collapse'] = ($val === 'collapse');
                    }
                    break;

                case 'border-radius':
                    $val = explode('/', $val);
                    if (count($val)>2) {
                        break;
                    }
                    $valH = $this->cssConverter->convertToRadius(trim($val[0]));
                    if (count($valH)<1 || count($valH)>4) {
                        break;
                    }
                    $valH = $this->completeSides($valH);
                    if (isset($val[1])) {
                        $valV = $this->cssConverter->convertToRadius(trim($val[1]));
                        if (count($valV)<1 || count($valV)>4) {
                            break;
                        }
                        $valV = $this->completeSides($valV);
                    } else {
                        $valV = $valH;
                    }
                    $this->style['border']['radius'] = [
                        'tl' => [$valH[0], $valV[0]],
                        'tr' => [$valH[1], $valV[1]],
                        'br' => [$valH[2], $valV[2]],
                        'bl' => [$valH[3], $valV[3]],
                    ];
                    break;

                case 'border-top-left-radius':
                case 'border-top-right-radius':
                case 'border-bottom-right-radius':
                case 'border-bottom-left-radius':
                    $val = $this->cssConverter->convertToRadius($val);
                    if (count($val)<1 || count($val)>2) {
                        break;
                    }
                    $this->style['border']['radius'][self::RADIUS_CORNERS[$property]] = [$val[0], $val[1] ?? $val[0]];
                    break;

                case 'border-top':
                case 'border-right':
                case 'border-bottom':
                case 'border-left':
                    $side = self::SIDES[substr($property, strlen('border-'))];
                    $this->style['border'][$side] = $this->parseBorder($val) ?? $this->style['border'][$side];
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
                    if ($val === 'absolute') {
                        $this->style['position'] = 'absolute';
                    } elseif ($val === 'relative') {
                        $this->style['position'] = 'relative';
                    } else {
                        $this->style['position'] = null;
                    }
                    break;

                case 'float':
                    if ($val === 'left') {
                        $this->style['float'] = 'left';
                    } elseif ($val === 'right') {
                        $this->style['float'] = 'right';
                    } else {
                        $this->style['float'] = null;
                    }
                    break;

                case 'display':
                    if ($val === 'inline') {
                        $this->style['display'] = 'inline';
                    } elseif ($val === 'block') {
                        $this->style['display'] = 'block';
                    } elseif ($val === 'none') {
                        $this->style['display'] = 'none';
                    } else {
                        $this->style['display'] = null;
                    }
                    break;

                case 'top':
                case 'bottom':
                case 'left':
                case 'right':
                    $this->style[$property] = $val;
                    break;

                case 'list-style':
                case 'list-style-type':
                case 'list-style-image':
                    if ($property === 'list-style') {
                        $property = 'list-style-type';
                    }
                    $this->style[$property] = $val;
                    break;

                case 'page-break-before':
                case 'page-break-after':
                    $this->style[$property] = $val;
                    break;

                case 'start':
                    $this->style[$property] = $val;
                    break;

                default:
                    break;
            }
        }

        $this->removeBordersWithoutStyle();

        $return = true;

        // only for P tag
        if ($this->style['margin']['t'] === null) {
            $this->style['margin']['t'] = $this->style['font-size'];
        }
        if ($this->style['margin']['b'] === null) {
            $this->style['margin']['b'] = $this->style['font-size'];
        }

        // force the text align to left, if asked by the document renderer
        if ($this->onlyLeft) {
            $this->style['text-align'] = 'left';
        }

        // the padding and the borders of a cell are added to its size by the table
        $isCell = in_array($tagName, ['th', 'td'], true);

        // the ones of an image are added to its size by its renderer
        $isContentSize = ($isCell || ($tagName === 'img'));

        // correction on the width (quick box)
        if ($noWidth
            && in_array($tagName, ['div', 'blockquote', 'fieldset'], true)
            && $this->style['position'] !== 'absolute'
        ) {
            $this->style['width'] = $this->getLastWidth();
            $this->style['width']-= $this->style['margin']['l'] + $this->style['margin']['r'];
        } else {
            if ($correctWidth) {
                if (!in_array($tagName, ['table', 'ul', 'ol', 'li', 'div', 'blockquote', 'fieldset', 'hr', 'p'], true)) {
                    $this->style['width']-= $this->style['padding']['l'] + $this->style['padding']['r'];
                    $this->style['width']-= ($this->style['border']['l']['width'] ?? 0.) + ($this->style['border']['r']['width'] ?? 0.);
                }
                if ($isCell) {
                    $this->style['width']-= $this->cssConverter->convertToMM($param['cellspacing'] ?? '2px');
                    $return = false;
                }
                if ($this->style['width']<0) {
                    $this->style['width']=0;
                }
            } elseif (!$isContentSize) {
                if ($this->style['width']) {
                    // the fields of a form have no border: TCPDF draws its own one
                    $this->style['width'] += ($this->style['border']['l']['width'] ?? 0.) + ($this->style['border']['r']['width'] ?? 0.);
                    if ($this->style['padding']['l']) {
                        $this->style['width'] += $this->style['padding']['l'];
                    }
                    if ($this->style['padding']['r']) {
                        $this->style['width'] += $this->style['padding']['r'];
                    }
                }
            }
        }
        if ($this->style['height'] && !$isContentSize) {
            $this->style['height'] += ($this->style['border']['b']['width'] ?? 0.) + ($this->style['border']['t']['width'] ?? 0.);
            if ($this->style['padding']['b']) {
                $this->style['height'] += $this->style['padding']['b'];
            }
            if ($this->style['padding']['t']) {
                $this->style['height'] += $this->style['padding']['t'];
            }
        }

        if ($this->style['top'] !== null) {
            $this->style['top']     = $this->cssConverter->convertToMM($this->style['top'], $this->getLastHeight(true));
        }
        if ($this->style['bottom'] !== null) {
            $this->style['bottom']  = $this->cssConverter->convertToMM($this->style['bottom'], $this->getLastHeight(true));
        }
        if ($this->style['left'] !== null) {
            $this->style['left']    = $this->cssConverter->convertToMM($this->style['left'], $this->getLastWidth(true));
        }
        if ($this->style['right'] !== null) {
            $this->style['right']   = $this->cssConverter->convertToMM($this->style['right'], $this->getLastWidth(true));
        }

        $this->placeBetweenSides($tagName);

        return $return;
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
     * Get the CSS properties of the current tag. Like in HTML, a rule is replaced by the ones with a higher priority,
     * and by the next ones with the same priority
     */
    protected function getFromCSS(): array
    {
        // the style of a tag can be saved several times
        $tags = [];
        foreach ([...$this->parentStyles, $this->style] as $value) {
            $tags[$value['id_number']] = $value;
        }
        $tags = array_values($tags);

        $found = [];
        foreach ($this->rules as $rule) {
            if ($rule['selector']->matches($tags)) {
                $found[$rule['selector']->getPriority()][] = $rule['properties'];
            }
        }
        ksort($found);

        return array_merge(...array_merge(...$found));
    }

    /**
     * Complete the values of the sides (top, right, bottom, left) or of the corners: a missing one is the one of the opposite
     *
     * @param array<int, float|string> $values from 1 to 4 values
     *
     * @return array<int, float|string>
     */
    protected function completeSides(array $values): array
    {
        $values[1] ??= $values[0];
        $values[2] ??= $values[0];
        $values[3] ??= $values[1];

        return $values;
    }

    /**
     * @return string[]
     */
    protected function splitValues(string $css): array
    {
        return preg_split('/\s+/', preg_replace('/,\s+/', ',', $css), -1, PREG_SPLIT_NO_EMPTY);
    }

    /**
     * Read from 1 to 4 values, for the four sides
     *
     * @return array<string, string> values of the sides t, r, b and l, empty if there is no value
     */
    protected function splitSides(string $css): array
    {
        $values = $this->splitValues($css);
        if ($values === []) {
            return [];
        }

        return array_combine(self::SIDES, array_slice($this->completeSides($values), 0, 4));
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
     * Read a border, without border if it is not valid
     */
    public function readBorder(string $css): array
    {
        return $this->parseBorder($css) ?? self::NO_BORDER;
    }

    /**
     * Like in HTML, a border with a negative width is not valid
     */
    protected function parseBorder(string $css): ?array
    {
        // default value
        $type  = 'solid';
        $width = $this->cssConverter->convertToMM('1pt');
        $color = [0, 0, 0];

        foreach ($this->splitValues(strtolower($css)) as $value) {
            // if no border => return none
            if ($value === 'none' || $value === 'hidden') {
                return self::NO_BORDER;
            }

            // try to convert the value as a distance
            $tmp = $this->cssConverter->convertToMM($value);

            // if the convert is ok => it is a width
            if ($tmp !== null) {
                $width = $tmp;
            // else, it could be the type
            } elseif (in_array($value, self::BORDER_TYPES, true)) {
                $type = $value;
            // else, it could be the color
            } else {
                $color = $this->cssConverter->convertToColor($value) ?? $color;
            }
        }

        if ($width < 0.) {
            return null;
        }

        // if no width => return none
        if (!$width) {
            return self::NO_BORDER;
        }

        return ['type' => $type, 'width' => $width, 'color' => $color];
    }

    /**
     * Set a property of the four borders
     *
     * @param string $name color, style or width
     * @param string $css from 1 to 4 values: top, right, bottom and left
     */
    protected function setBorders(string $name, string $css): void
    {
        foreach ($this->splitSides($css) as $side => $value) {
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
                if (in_array($css, self::BORDER_TYPES, true)) {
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
        foreach (self::SIDES as $side) {
            if (($this->style['border'][$side]['type'] ?? '') === 'none') {
                $this->style['border'][$side]['width'] = 0;
            }
        }
    }

    /**
     * @throws HtmlParsingException
     */
    protected function analyseStyle(string $code): void
    {
        $code = preg_replace('/[\s]+/', ' ', $code);
        if ($code === null) {
            $this->throwRegexErrorException();
        }

        $code = preg_replace('/\/\*.*?\*\//s', '', $code);
        if ($code === null) {
            $this->throwRegexErrorException();
        }

        // the at-rules are ignored, with their content: @charset "UTF-8"; @media print { p { color: red } }
        $code = preg_replace('/(?:^ ?|(?<=[};])|(?<=[};] ))@[^{};]++(?:;|(\{(?:[^{}]++|(?1))*+\}))/', '', $code);
        if ($code === null) {
            $this->throwRegexErrorException();
        }

        // split each CSS code "selector { value }"
        preg_match_all('/([^{}]+){([^}]*)}/isU', $code, $match);

        $amountMatch = count($match[0]);
        for ($k = 0; $k < $amountMatch; $k++) {
            $css = $this->tagParser->parseStyle($match[2][$k]);

            foreach (explode(',', $match[1][$k]) as $name) {
                $selector = $this->selectorParser->parse($name);
                if ($selector !== null) {
                    $this->rules[] = ['selector' => $selector, 'properties' => $css];
                }
            }
        }
    }

    /**
     * Extract the css files from a html code
     *
     * @throws HtmlParsingException
     */
    public function extractStyle(string $html): string
    {
        $style = ' ';

        // extract the link tags, and remove them in the html code
        preg_match_all('/<link([^>]*)>/isU', $html, $match);
        $html = preg_replace('/<link[^>]*>/isU', '', $html);
        if ($html === null) {
            $this->throwRegexErrorException();
        }
        $html = preg_replace('/<\/link[^>]*>/isU', '', $html);
        if ($html === null) {
            $this->throwRegexErrorException();
        }

        foreach ($match[1] as $code) {
            $style .= $this->stylesheetLoader->load($this->tagParser->extractTagAttributes($code))."\n";
        }

        // extract the style tags, and remove them from the html code
        preg_match_all('/<style[^>]*>(.*)<\/style[^>]*>/isU', $html, $match);
        $html = preg_replace_callback('/<style[^>]*>(.*)<\/style[^>]*>/isU', [$this, 'removeStyleTag'], $html);
        if ($html === null) {
            $this->throwRegexErrorException();
        }

        foreach ($match[1] as $code) {
            $code = str_replace('<!--', '', $code);
            $code = str_replace('-->', '', $code);
            $style.= $code."\n";
        }

        $this->analyseStyle($style);

        return $html;
    }

    protected function throwRegexErrorException(): never
    {
        throw new HtmlParsingException('Unable to parse the HTML code: '.preg_last_error_msg());
    }

    /**
     * Keep the line breaks of the tag: the errors give the number of the line
     *
     * @param string[] $match style tag, with its content
     */
    protected function removeStyleTag(array $match): string
    {
        $nbLines = count(explode("\n", $match[0]))-1;

        return str_pad('', $nbLines, "\n");
    }
}

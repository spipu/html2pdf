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
    protected TcpdfProxy $pdf;
    protected StylesheetLoader $stylesheetLoader;
    protected TagParser $tagParser;

    protected bool $onlyLeft = false;       // flag if we are in a sub document => only "text-align:left" is used
    protected ?string $defaultFont = null; // default font to use if the asked font does not exist

    public array $value = [];   // current values
    public array $table = [];   // level history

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
        $this->value['text-align'] = 'left';
        $this->onlyLeft = true;
    }

    /**
     * Get the vales of the parent, if exist
     */
    public function getOldValues(): array
    {
        return $this->table[count($this->table) - 1] ?? $this->value;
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
            $this->value['font-family'] = $default;
        }
        return $old;
    }

    protected function init(): void
    {
        $this->table = [];
        $this->value = [];
        $this->initStyle();
    }

    public function initStyle(): void
    {
        $this->value['id_tag']           = 'body';       // tag name
        $this->value['id_id']            = null;         // tag - attribute id
        $this->value['id_class']         = [];           // tag - classes
        $this->value['id_number']        = 0;            // tag - number of the tag in the document
        $this->value['mini-size']        = 1.;           // specific size report for sup, sub
        $this->value['mini-decal']       = 0;            // specific position report for sup, sub
        $this->value['font-family']      = defined('PDF_FONT_NAME_MAIN') ? PDF_FONT_NAME_MAIN : 'Arial';
        if (($this->defaultFont !== null) && ($this->defaultFont !== '')) {
            $this->value['font-family'] = $this->defaultFont;
        }
        $this->value['font-bold']        = false;
        $this->value['font-italic']      = false;
        $this->value['font-underline']   = false;
        $this->value['font-overline']    = false;
        $this->value['font-linethrough'] = false;
        $this->value['text-transform']   = 'none';
        $this->value['font-size']        = $this->cssConverter->convertFontSize('10pt');
        $this->value['text-indent']      = 0;
        $this->value['text-align']       = 'left';
        $this->value['vertical-align']   = 'middle';
        $this->value['line-height']      = 'normal';

        $this->value['color']            = [0, 0, 0];
        $this->value['list-style-type']  = '';
        $this->value['list-style-image'] = '';

        $this->value['page-break-before'] = null;
        $this->value['page-break-after']  = null;

        $this->resetStyle();
    }

    /**
     * Reset the properties that a tag does not take from its parent
     */
    protected function resetStyle(string $tagName = ''): void
    {
        $border = $this->readBorder('solid 1px #000000');

        // prepare the Collapse attribute
        $collapse = $this->value['border']['collapse'] ?? false;
        if (!in_array($tagName, ['tr', 'td', 'th', 'thead', 'tbody', 'tfoot'], true)) {
            $collapse = false;
        }

        // set the global css values
        $this->value['position']   = null;
        $this->value['x']          = null;
        $this->value['y']          = null;
        $this->value['width']      = 0;
        $this->value['height']     = 0;
        $this->value['top']        = null;
        $this->value['right']      = null;
        $this->value['bottom']     = null;
        $this->value['left']       = null;
        $this->value['float']      = null;
        $this->value['display']    = null;
        $this->value['rotate']     = null;
        $this->value['opacity']    = 1.;
        $this->value['overflow']   = 'visible';
        $this->value['background'] = ['color' => null, 'image' => null, 'position' => null, 'repeat' => null, 'size' => null];
        $this->value['border']     = $this->createBorders($this->readBorder('none'), 0., $collapse);

        // specific values for some tags
        if (!in_array($tagName, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $this->value['margin'] = array_fill_keys(self::SIDES, 0);
        }

        if (in_array($tagName, ['input', 'select', 'textarea'], true)) {
            $this->value['vertical-align'] = 'baseline';
            $this->value['border'] = array_merge($this->value['border'], array_fill_keys(self::SIDES, null));
        }

        if ($tagName === 'p') {
            $this->value['margin']['t'] = null;
            $this->value['margin']['b'] = null;
        }
        if ($tagName === 'blockquote') {
            $this->value['margin']['t'] = 3;
            $this->value['margin']['r'] = 3;
            $this->value['margin']['b'] = 3;
            $this->value['margin']['l'] = 6;
        }
        $this->value['margin-auto'] = false;

        if (in_array($tagName, ['blockquote', 'div', 'fieldset'], true)) {
            $this->value['vertical-align'] = 'top';
        }

        if (in_array($tagName, ['fieldset', 'legend'], true)) {
            $this->value['border'] = $this->createBorders($border, $this->cssConverter->convertToMM('5px'));
        }

        if (in_array($tagName, ['ul', 'li'], true)) {
            $this->value['list-style-type']  = '';
            $this->value['list-style-image'] = '';
        }

        $this->value['padding'] = array_fill_keys(self::SIDES, 0);
        if (in_array($tagName, ['tr', 'td'], true)) {
            $this->value['padding'] = array_fill_keys(self::SIDES, $this->cssConverter->convertToMM('1px'));
        }

        if ($tagName === 'hr') {
            $this->value['border'] = $this->createBorders($border);
            $this->cssConverter->convertBackground('#FFFFFF', $this->value['background']);
        }

        $this->value['xc'] = null;
        $this->value['yc'] = null;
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
        $family = strtolower($this->value['font-family']);

        $b = ($this->value['font-bold']        ? 'B' : '');
        $i = ($this->value['font-italic']      ? 'I' : '');
        $u = ($this->value['font-underline']   ? 'U' : '');
        $d = ($this->value['font-linethrough'] ? 'D' : '');
        $o = ($this->value['font-overline']    ? 'O' : '');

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
        $size = $this->value['font-size'];
        $size = 72 * $size / 25.4;

        $this->pdf->SetFont($family, $style, $this->value['mini-size']*$size, $fontFile);
        $this->pdf->SetTextColorArray($this->value['color']);
        if ($this->value['background']['color']) {
            $this->pdf->SetFillColorArray($this->value['background']['color']);
        } else {
            $this->pdf->SetFillColor(255);
        }
    }

    /**
     * Add a level in the CSS history
     */
    public function save(): void
    {
        $this->table[] = $this->value;
    }

    /**
     * Remove a level in the CSS history
     */
    public function load(): void
    {
        if (count($this->table)) {
            $this->value = array_pop($this->table);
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
        if (!isset($this->table[$level])) {
            $action();
            return;
        }

        $value = $this->value;
        $table = $this->table;

        $this->value = $table[$level];
        $this->table = array_slice($table, 0, $level);
        $this->fontSet();

        $action();

        $this->value = $value;
        $this->table = $table;
        $this->fontSet();
    }

    /**
     * Restore the Y position (used after a span)
     */
    public function restorePosition(): void
    {
        // tag not positioned in this document: a line measured from inside the tag
        if ($this->value['y'] === null) {
            return;
        }

        if ((float) $this->value['y'] === (float) $this->pdf->GetY()) {
            $this->pdf->SetY($this->value['yc'], false);
        }
    }

    /**
     * Set the New position for the current Tag
     */
    public function setPosition(): void
    {
        $currentX = $this->pdf->GetX();
        $currentY = $this->pdf->GetY();

        $this->value['xc'] = $currentX;
        $this->value['yc'] = $currentY;

        if ($this->value['position'] === 'relative' || $this->value['position'] === 'absolute') {
            if ($this->value['right'] !== null) {
                $x = $this->getLastWidth(true) - $this->value['right'] - $this->value['width'];
                if ($this->value['margin']['r']) {
                    $x-= $this->value['margin']['r'];
                }
            } else {
                $x = $this->value['left'];
                if ($this->value['margin']['l']) {
                    $x+= $this->value['margin']['l'];
                }
            }

            if ($this->value['bottom'] !== null) {
                $y = $this->getLastHeight(true) - $this->value['bottom'] - $this->value['height'];
                if ($this->value['margin']['b']) {
                    $y-= $this->value['margin']['b'];
                }
            } else {
                $y = $this->value['top'];
                if ($this->value['margin']['t']) {
                    $y+= $this->value['margin']['t'];
                }
            }

            if ($this->value['position'] === 'relative') {
                $this->value['x'] = $currentX + $x;
                $this->value['y'] = $currentY + $y;
            } else {
                $this->value['x'] = $this->getLastAbsoluteX()+$x;
                $this->value['y'] = $this->getLastAbsoluteY()+$y;
            }
        } else {
            $this->value['x'] = $currentX;
            $this->value['y'] = $currentY;
            if ($this->value['margin']['l']) {
                $this->value['x']+= $this->value['margin']['l'];
            }
            if ($this->value['margin']['t']) {
                $this->value['y']+= $this->value['margin']['t'];
            }
        }

        $this->pdf->SetXY($this->value['x'], $this->value['y']);
    }

    /**
     * Analyze the CSS style to convert it into Form style
     */
    public function getFormStyle(): array
    {
        $prop = [
            'alignment' => $this->value['text-align']
        ];

        if (isset($this->value['background']['color']) && is_array($this->value['background']['color'])) {
            $prop['fillColor'] = $this->value['background']['color'];
        }

        if (isset($this->value['border']['t']['color'])) {
            $prop['strokeColor'] = $this->value['border']['t']['color'];
        }

        // TCPDF wants a whole number of points, a thin border must not disappear
        if (isset($this->value['border']['t']['width'])) {
            $width = $this->value['border']['t']['width'] * 72. / 25.4;
            $prop['lineWidth'] = (($width > 0.) ? max(1, (int) round($width)) : 0);
        }

        if (isset($this->value['border']['t']['type'])) {
            $prop['borderStyle'] = (in_array($this->value['border']['t']['type'], ['dashed', 'dotted'], true) ? 'dashed' : 'solid');
        }

        if (!empty($this->value['color'])) {
            $prop['textColor'] = $this->value['color'];
        }

        if (!empty($this->value['font-size'])) {
            $prop['textSize'] = $this->value['font-size'];
        }

        return $prop;
    }

    /**
     * Analyze the CSS style to convert it into SVG style
     */
    public function getSvgStyle(string $tagName, array $param): array
    {
        $this->identifyTag(strtolower($tagName), $param);

        if (!isset($this->value['svg'])) {
            $this->value['svg'] = [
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
            $this->value['svg']['stroke'] = $this->convertSvgColor($styles['stroke'], $this->value['svg']['stroke']);
        }
        if (isset($styles['stroke-width'])) {
            $this->value['svg']['stroke-width'] = $this->cssConverter->convertToMM($styles['stroke-width']);
        }
        if (isset($styles['fill'])) {
            $this->value['svg']['fill'] = $this->convertSvgColor($styles['fill'], $this->value['svg']['fill']);
        }
        if (isset($styles['fill-opacity']) && is_numeric($styles['fill-opacity'])) {
            $this->value['svg']['fill-opacity'] = max(0., min(1., (float) $styles['fill-opacity']));
        }

        return $this->value['svg'];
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
        if (($tagName !== 'li') || ($this->value['id_tag'] !== 'li')) {
            $this->nbTags++;
            $this->value['id_number'] = $this->nbTags;
        }

        $classes = str_replace('[[page_cu]]', (string) $this->pdf->getMyNumPage(), strtolower($param['class'] ?? ''));

        $this->value['id_tag'] = $tagName;
        $this->value['id_id'] = $id;
        $this->value['id_class'] = preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY);
    }

    /**
     * Analyze the CSS properties from the HTML parsing
     */
    public function analyse(string $tagName, array $param, ?array $legacy = null): bool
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

        // add the legacy values
        if ($legacy) {
            foreach ($legacy as $legacyName => $legacyValue) {
                if (is_array($legacyValue)) {
                    foreach ($legacyValue as $legacy2Name => $legacy2Value) {
                        $this->value[$legacyName][$legacy2Name] = $legacy2Value;
                    }
                } else {
                    $this->value[$legacyName] = $legacyValue;
                }
            }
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
            switch ($property) {
                case 'font-family':
                    $val = explode(',', $val);
                    $val = trim($val[0]);
                    $val = trim($val, '\'"');
                    if ($val && strtolower($val) !== 'inherit') {
                        $this->value['font-family'] = $val;
                    }
                    break;

                case 'font-weight':
                    $this->value['font-bold'] = $this->cssConverter->convertFontWeight($val) ?? $this->value['font-bold'];
                    break;

                case 'font-style':
                    $this->value['font-italic'] = $this->cssConverter->convertFontStyle($val) ?? $this->value['font-italic'];
                    break;

                case 'text-decoration':
                    $val = explode(' ', strtolower($val));
                    if (array_intersect($val, ['line-through', 'none', 'overline', 'underline']) === []) {
                        break;
                    }
                    $this->value['font-underline']   = (in_array('underline', $val, true));
                    $this->value['font-overline']    = (in_array('overline', $val, true));
                    $this->value['font-linethrough'] = (in_array('line-through', $val, true));
                    break;

                case 'text-indent':
                    $this->value['text-indent'] = $this->cssConverter->convertToMM($val);
                    break;

                case 'text-transform':
                    $val = strtolower($val);
                    if (in_array($val, ['capitalize', 'lowercase', 'none', 'uppercase'], true)) {
                        $this->value['text-transform'] = $val;
                    }
                    break;

                case 'font-size':
                    $val = $this->cssConverter->convertFontSize($val, $this->value['font-size']);
                    if ($val) {
                        $this->value['font-size'] = $val;
                    }
                    break;

                case 'color':
                    $this->value['color'] = $this->cssConverter->convertToColor($val) ?? $this->value['color'];
                    if ($tagName === 'hr') {
                        foreach (self::SIDES as $side) {
                            $this->value['border'][$side]['color'] = $this->value['color'];
                        }
                    }
                    break;

                case 'text-align':
                    $val = strtolower($val);
                    $val = ['start' => 'left', 'end' => 'right'][$val] ?? $val;
                    if (in_array($val, ['center', 'justify', 'left', 'li_right', 'right'], true)) {
                        $this->value['text-align'] = $val;
                    }
                    break;

                case 'vertical-align':
                    $this->value['vertical-align'] = $val;
                    break;

                case 'width':
                    $this->value['width'] = $this->cssConverter->convertToMM($val, $this->getLastWidth());
                    if ($this->value['width'] && str_ends_with($val, '%')) {
                        $correctWidth=true;
                    }
                    $noWidth = false;
                    break;

                case 'max-width':
                    $this->value[$property] = $this->cssConverter->convertToMM($val, $this->getLastWidth());
                    break;

                case 'height':
                case 'max-height':
                    $this->value[$property] = $this->cssConverter->convertToMM($val, $this->getLastHeight());
                    break;

                case 'line-height':
                    if (preg_match('/^[0-9\.]+$/isU', $val) && is_numeric($val)) {
                        $val = floor($val*100).'%';
                    }
                    $this->value['line-height'] = $val;
                    break;

                case 'rotate':
                    $this->value['rotate'] = null;
                    if (is_numeric($val) && in_array((float) $val, [0., -90., 90., 180., 270., -180., -270.], true)) {
                        $this->value['rotate'] = ((int) $val + 360) % 360;
                    }
                    break;

                case 'opacity':
                    if (is_numeric($val)) {
                        $this->value['opacity'] = max(0., min(1., (float) $val));
                    }
                    break;

                case 'overflow':
                    if (!in_array($val, ['visible', 'hidden'], true)) {
                        $val = 'visible';
                    }
                    $this->value['overflow'] = $val;
                    break;

                case 'padding':
                    foreach ($this->splitSides($val) as $side => $sideValue) {
                        $this->value['padding'][$side] = $this->cssConverter->convertToMM($sideValue);
                    }
                    break;

                case 'padding-top':
                case 'padding-right':
                case 'padding-bottom':
                case 'padding-left':
                    $side = self::SIDES[substr($property, strlen('padding-'))];
                    $this->value['padding'][$side] = $this->cssConverter->convertToMM($val);
                    break;

                case 'margin':
                    if ($val === 'auto') {
                        $this->value['margin-auto'] = true;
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
                        $this->value['border'] = array_merge($this->value['border'], array_fill_keys(self::SIDES, $border));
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
                        $this->value['border']['collapse'] = ($val === 'collapse');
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
                    $this->value['border']['radius'] = [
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
                    $this->value['border']['radius'][self::RADIUS_CORNERS[$property]] = [$val[0], $val[1] ?? $val[0]];
                    break;

                case 'border-top':
                case 'border-right':
                case 'border-bottom':
                case 'border-left':
                    $side = self::SIDES[substr($property, strlen('border-'))];
                    $this->value['border'][$side] = $this->parseBorder($val) ?? $this->value['border'][$side];
                    break;

                case 'background-color':
                    $this->value['background']['color'] = $this->cssConverter->convertBackgroundColor(
                        $val,
                        $this->value['background']['color']
                    );
                    break;

                case 'background-image':
                    $this->value['background']['image'] = $this->cssConverter->convertImage($val);
                    break;

                case 'background-position':
                    $this->value['background']['position'] = $this->cssConverter->convertBackgroundPosition($val)
                        ?? $this->value['background']['position'];
                    break;

                case 'background-repeat':
                    $this->value['background']['repeat'] = $this->cssConverter->convertBackgroundRepeat($val);
                    break;

                case 'background-size':
                    $this->value['background']['size'] = $this->cssConverter->convertBackgroundSize($val);
                    break;

                case 'background':
                    $this->cssConverter->convertBackground($val, $this->value['background']);
                    break;

                case 'position':
                    if ($val === 'absolute') {
                        $this->value['position'] = 'absolute';
                    } elseif ($val === 'relative') {
                        $this->value['position'] = 'relative';
                    } else {
                        $this->value['position'] = null;
                    }
                    break;

                case 'float':
                    if ($val === 'left') {
                        $this->value['float'] = 'left';
                    } elseif ($val === 'right') {
                        $this->value['float'] = 'right';
                    } else {
                        $this->value['float'] = null;
                    }
                    break;

                case 'display':
                    if ($val === 'inline') {
                        $this->value['display'] = 'inline';
                    } elseif ($val === 'block') {
                        $this->value['display'] = 'block';
                    } elseif ($val === 'none') {
                        $this->value['display'] = 'none';
                    } else {
                        $this->value['display'] = null;
                    }
                    break;

                case 'top':
                case 'bottom':
                case 'left':
                case 'right':
                    $this->value[$property] = $val;
                    break;

                case 'list-style':
                case 'list-style-type':
                case 'list-style-image':
                    if ($property === 'list-style') {
                        $property = 'list-style-type';
                    }
                    $this->value[$property] = $val;
                    break;

                case 'page-break-before':
                case 'page-break-after':
                    $this->value[$property] = $val;
                    break;

                case 'start':
                    $this->value[$property] = $val;
                    break;

                default:
                    break;
            }
        }

        $this->removeBordersWithoutStyle();

        $return = true;

        // only for P tag
        if ($this->value['margin']['t'] === null) {
            $this->value['margin']['t'] = $this->value['font-size'];
        }
        if ($this->value['margin']['b'] === null) {
            $this->value['margin']['b'] = $this->value['font-size'];
        }

        // force the text align to left, if asked by the document renderer
        if ($this->onlyLeft) {
            $this->value['text-align'] = 'left';
        }

        // the padding and the borders of a cell are added to its size by the table
        $isCell = in_array($tagName, ['th', 'td'], true);

        // the ones of an image are added to its size by its renderer
        $isContentSize = ($isCell || ($tagName === 'img'));

        // correction on the width (quick box)
        if ($noWidth
            && in_array($tagName, ['div', 'blockquote', 'fieldset'], true)
            && $this->value['position'] !== 'absolute'
        ) {
            $this->value['width'] = $this->getLastWidth();
            $this->value['width']-= $this->value['margin']['l'] + $this->value['margin']['r'];
        } else {
            if ($correctWidth) {
                if (!in_array($tagName, ['table', 'ul', 'ol', 'li', 'div', 'blockquote', 'fieldset', 'hr', 'p'], true)) {
                    $this->value['width']-= $this->value['padding']['l'] + $this->value['padding']['r'];
                    $this->value['width']-= ($this->value['border']['l']['width'] ?? 0.) + ($this->value['border']['r']['width'] ?? 0.);
                }
                if ($isCell) {
                    $this->value['width']-= $this->cssConverter->convertToMM($param['cellspacing'] ?? '2px');
                    $return = false;
                }
                if ($this->value['width']<0) {
                    $this->value['width']=0;
                }
            } elseif (!$isContentSize) {
                if ($this->value['width']) {
                    // the fields of a form have no border: TCPDF draws its own one
                    $this->value['width'] += ($this->value['border']['l']['width'] ?? 0.) + ($this->value['border']['r']['width'] ?? 0.);
                    if ($this->value['padding']['l']) {
                        $this->value['width'] += $this->value['padding']['l'];
                    }
                    if ($this->value['padding']['r']) {
                        $this->value['width'] += $this->value['padding']['r'];
                    }
                }
            }
        }
        if ($this->value['height'] && !$isContentSize) {
            $this->value['height'] += ($this->value['border']['b']['width'] ?? 0.) + ($this->value['border']['t']['width'] ?? 0.);
            if ($this->value['padding']['b']) {
                $this->value['height'] += $this->value['padding']['b'];
            }
            if ($this->value['padding']['t']) {
                $this->value['height'] += $this->value['padding']['t'];
            }
        }

        if ($this->value['top'] !== null) {
            $this->value['top']     = $this->cssConverter->convertToMM($this->value['top'], $this->getLastHeight(true));
        }
        if ($this->value['bottom'] !== null) {
            $this->value['bottom']  = $this->cssConverter->convertToMM($this->value['bottom'], $this->getLastHeight(true));
        }
        if ($this->value['left'] !== null) {
            $this->value['left']    = $this->cssConverter->convertToMM($this->value['left'], $this->getLastWidth(true));
        }
        if ($this->value['right'] !== null) {
            $this->value['right']   = $this->cssConverter->convertToMM($this->value['right'], $this->getLastWidth(true));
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
            ($this->value['position'] === 'absolute')
            && in_array($tagName, ['blockquote', 'div', 'fieldset', 'pre'], true)
            && !in_array($this->value['rotate'], [90, 270], true)
        );

        if (($this->value['left'] !== null) && ($this->value['right'] !== null)) {
            if ($isStretched && !$this->value['width']) {
                $margins = $this->value['margin']['l'] + $this->value['margin']['r'];
                $width = $this->getLastWidth(true) - $this->value['left'] - $this->value['right'] - $margins;
                $this->value['width'] = max(0., $width);
            }
            $this->value['right'] = null;
        }

        if (($this->value['top'] !== null) && ($this->value['bottom'] !== null)) {
            if ($isStretched && !$this->value['height']) {
                $margins = $this->value['margin']['t'] + $this->value['margin']['b'];
                $height = $this->getLastHeight(true) - $this->value['top'] - $this->value['bottom'] - $margins;
                $this->value['height'] = max(0., $height);
            }
            $this->value['bottom'] = null;
        }
    }

    /**
     * Get the height of the current line, in mm
     */
    public function getLineHeight(): float
    {
        $normal = '108%';

        $val = $this->value['line-height'];
        if ($val === 'normal') {
            $val = $normal;
        }

        $lineHeight = $this->cssConverter->convertToMM($val, $this->value['font-size']);

        // unit not supported (em, rem, inherit...): normal line height, as if the property was not given
        if ($lineHeight === null) {
            $lineHeight = $this->cssConverter->convertToMM($normal, $this->value['font-size']);
        }

        return $lineHeight;
    }

    /**
     * Nearest parent that matches a condition
     */
    protected function findParent(Closure $condition): ?array
    {
        for ($level = count($this->table) - 1; $level >= 0; $level--) {
            if ($condition($this->table[$level])) {
                return $this->table[$level];
            }
        }

        return null;
    }

    /**
     * Like in HTML, the size of an absolute tag depends on its nearest parent that has a position, and not on the other ones
     */
    protected function isContainer(array $parent): bool
    {
        return (($this->value['position'] !== 'absolute') || ($parent['position'] !== null));
    }

    /**
     * Get the width of the parent, with its padding and border if mode is true
     *
     * @return float width in mm
     */
    public function getLastWidth(bool $mode = false): float
    {
        $parent = $this->findParent(fn (array $parent): bool => ($parent['width'] && $this->isContainer($parent)));
        if ($parent !== null) {
            $width = $parent['width'];
            if ($mode) {
                $width += $parent['border']['l']['width'] + $parent['padding']['l'] + 0.02;
                $width += $parent['border']['r']['width'] + $parent['padding']['r'] + 0.02;
            }
            return (float) $width;
        }

        return $this->pdf->getW() - $this->pdf->getlMargin() - $this->pdf->getrMargin();
    }

    /**
     * Get the height of the parent, with its padding and border if mode is true
     *
     * @return float height in mm
     */
    public function getLastHeight(bool $mode = false): float
    {
        $parent = $this->findParent(fn (array $parent): bool => ($parent['height'] && $this->isContainer($parent)));
        if ($parent !== null) {
            $height = $parent['height'];
            if ($mode) {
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
        if ($this->value['float'] === 'left') {
            return 'left';
        }
        if ($this->value['float'] === 'right') {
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
        $level = array_key_last($this->table);
        if ($level === null) {
            return null;
        }

        return $this->table[$level]['background'];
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
        foreach ([...$this->table, $this->value] as $value) {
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

        $this->value['margin'][$side] = $this->cssConverter->convertToMM($css, $parentSize);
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

        foreach ($this->splitValues($css) as $value) {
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
                    $this->value['border'][$side]['color'] = $color;
                }
                break;

            case 'style':
                if (in_array($css, ['hidden', 'none'], true)) {
                    $this->value['border'][$side]['type'] = 'none';
                }
                if (in_array($css, self::BORDER_TYPES, true)) {
                    $this->value['border'][$side]['type'] = $css;
                }
                break;

            case 'width':
                $width = $this->cssConverter->convertToMM($css);
                if (($width !== null) && ($width >= 0.) && !str_ends_with($css, '%')) {
                    $this->value['border'][$side]['width'] = $width;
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
            if (($this->value['border'][$side]['type'] ?? '') === 'none') {
                $this->value['border'][$side]['width'] = 0;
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
                $selector = CssSelector::create($name);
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
     * put the same line number for the lexer
     * @param string[] $match
     */
    protected function removeStyleTag(array $match): string
    {
        $nbLines = count(explode("\n", $match[0]))-1;

        return str_pad('', $nbLines, "\n");
    }
}

<?php
/**
 * Html2Pdf Library - parsing Html class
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

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Model\Node;

class TagParser
{
    // attributes that can be used without value: <input checked> is the same as <input checked="checked">
    protected const array BOOLEAN_ATTRIBUTES = [
        'checked',
        'multiple',
        'readonly',
        'selected',
    ];

    // enough for any table, as a cell must fit on one page: a larger value would only use a lot of memory
    protected const int MAX_SPAN = 1000;

    protected TextParser $textParser;

    protected array $level; // table level
    protected int $num = 0; // table number

    public function __construct(TextParser $textParser)
    {
        $this->textParser = $textParser;
        $this->level = [$this->num];
    }

    /**
     * @throws HtmlParsingException
     */
    public function analyzeTag(string $code): Node
    {
        // name of the tag, opening, closure, auto-closure
        $tag = '<([\/]{0,1})([_a-z0-9]+)([\/>\s]+)';
        if (!preg_match('/'.$tag.'/isU', $code, $match)) {
            $e = new HtmlParsingException('The HTML tag ['.$code.'] provided is invalid');
            $e->setInvalidTag($code);
            throw $e;
        }
        $close     = ($match[1] === '/');
        $autoclose = (preg_match('/\/>$/isU', $code) === 1);
        $name      = strtolower($match[2]);

        // required parameters (depends on the tag name)
        $defaultParams = [];
        $defaultParams['style'] = '';
        if ($name === 'img') {
            $defaultParams['alt'] = '';
            $defaultParams['src'] = '';
        } elseif ($name === 'a') {
            $defaultParams['href'] = '';
        }

        $param = array_merge($defaultParams, $this->extractTagAttributes($code));
        $param['style'] = trim($param['style']);
        if (strlen($param['style']) > 0 && !str_ends_with($param['style'], ';')) {
            $param['style'].= ';';
        }

        // compliance of each parameter
        $color  = "#000000";
        $border = null;
        foreach ($param as $key => $val) {
            switch ($key) {
                case 'width':
                    unset($param[$key]);
                    $param['style'] .= 'width: '.$val.'px; ';
                    break;

                case 'align':
                    if ($name === 'img') {
                        unset($param[$key]);
                        $param['style'] .= 'float: '.$val.'; ';
                    } elseif ($name !== 'table') {
                        unset($param[$key]);
                        $param['style'] .= 'text-align: '.$val.'; ';
                    }
                    break;

                case 'valign':
                    unset($param[$key]);
                    $param['style'] .= 'vertical-align: '.$val.'; ';
                    break;

                case 'height':
                    unset($param[$key]);
                    $param['style'] .= 'height: '.$val.'px; ';
                    break;

                case 'bgcolor':
                    unset($param[$key]);
                    $param['style'] .= 'background: '.$val.'; ';
                    break;

                case 'bordercolor':
                    unset($param[$key]);
                    $color = $val;
                    break;

                case 'border':
                    unset($param[$key]);
                    if (preg_match('/^[0-9]+$/isU', $val)) {
                        $val = $val.'px';
                    }
                    $border = $val;
                    break;

                case 'cellpadding':
                case 'cellspacing':
                    if (preg_match('/^([0-9]+)$/isU', $val)) {
                        $param[$key] = $val.'px';
                    }
                    break;

                case 'colspan':
                case 'rowspan':
                    $param[$key] = max(1, min(self::MAX_SPAN, (int) preg_replace('/[^0-9]/', '', $val)));
                    break;

                case 'color':
                    if ($name === 'font') {
                        unset($param[$key]);
                        $param['style'] .= 'color: '.$val.'; ';
                    }
                    break;
            }
        }

        // compliance of the border
        if ($border !== null) {
            if ($border && $border !== '0px') {
                $border = 'solid '.$border.' '.$color;
            } else {
                $border = 'none';
            }

            $param['style'] .= 'border: '.$border.'; ';
            $param['border'] = $border;
        }

        // reading styles: decomposition and standardization
        $param['style'] = $this->parseStyle($param['style']);

        // determining the level of table opening, with an added level
        if (in_array($name, ['ul', 'ol', 'table'], true) && !$close) {
            $this->num++;
            $this->level[] = $this->num;
        }

        // get the level of the table containing the element
        $param['#num'] = end($this->level);

        // for closures table: remove a level
        if (in_array($name, ['ul', 'ol', 'table'], true) && $close) {
            array_pop($this->level);
        }

        if (isset($param['value'])) {
            $keepSpaces = in_array($name, ['qrcode', 'barcode'], true);
            $param['value']  = $this->textParser->prepareTxt($param['value'], !$keepSpaces);
        }
        if (isset($param['alt'])) {
            $param['alt']    = $this->textParser->prepareTxt($param['alt']);
        }
        if (isset($param['title'])) {
            $param['title']  = $this->textParser->prepareTxt($param['title']);
        }
        if (isset($param['class'])) {
            $param['class']  = $this->textParser->prepareTxt($param['class']);
        }

        return new Node($name, $param, $close, $autoclose);
    }

    /**
     * Read the properties of a CSS rule or of a style attribute. The priority given by "!important" is not used
     *
     * @return array<string, string>
     */
    public function parseStyle(string $css): array
    {
        // the ";" of an url does not end the declaration: url(data:image/png;base64,...)
        preg_match_all('/(?:url\([^)]*+\)|[^;u]++|u)++/i', $css, $match);

        $properties = [];
        foreach ($match[0] as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) === 2) {
                $value = preg_replace('/\s*!\s*important$/i', '', trim($parts[1]));
                $properties[strtolower(trim($parts[0]))] = preg_replace('/\s/', ' ', $value);
            }
        }

        return $properties;
    }

    /**
     * Extract the list of attribute => value inside an HTML tag
     */
    public function extractTagAttributes(string $code): array
    {
        $param = [];
        // one pass from left to right: each value is consumed with its quotes, so its content is never read as an attribute
        preg_match_all('/([a-zA-Z0-9_-]+)=(?|\s*"([^"]*)"|\s*\'([^\']*)\'|([^"\'\s>]+))/is', $code, $match);
        $amountMatch = count($match[0]);
        for ($k = 0; $k < $amountMatch; $k++) {
            $name = trim(strtolower($match[1][$k]));
            // like in HTML, the first value of a repeated attribute is kept
            if (!array_key_exists($name, $param)) {
                $param[$name] = trim($match[2][$k]);
            }
        }

        foreach ($this->extractBooleanAttributes($code) as $name) {
            $param[$name] = $param[$name] ?? $name;
        }

        return $param;
    }

    /**
     * Find the boolean attributes given without value
     *
     * @return string[]
     */
    protected function extractBooleanAttributes(string $code): array
    {
        // remove the attributes with a value: it can contain the name of a boolean attribute
        $code = (string) preg_replace('/[^\s=]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]*)/', ' ', $code);

        preg_match_all('/\s('.implode('|', self::BOOLEAN_ATTRIBUTES).')(?=[\s\/>]|$)/i', $code, $match);

        return array_map('strtolower', $match[1]);
    }
}

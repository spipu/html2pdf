<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Parsing\Node;

/**
 * Draw the lists. A list is a table with two cells on each row: the bullet, and the content of the li
 */
class ListRenderer
{
    private const string BULLET_WIDTH = '7mm';
    private const string BULLET_PADDING = '1mm';

    private ParsingCss $parsingCss;
    private CssConverter $cssConverter;
    private Layout $layout;
    private TableRenderer $tableRenderer;

    /**
     * @var array<int, array{style: string, image: string|null, index: int}>
     */
    private array $levels = [];

    public function __construct(
        ParsingCss $parsingCss,
        CssConverter $cssConverter,
        Layout $layout,
        TableRenderer $tableRenderer
    ) {
        $this->parsingCss = $parsingCss;
        $this->cssConverter = $cssConverter;
        $this->layout = $layout;
        $this->tableRenderer = $tableRenderer;
    }

    /**
     * Get the lists that are currently opened
     */
    public function getLevels(): array
    {
        return $this->levels;
    }

    public function setLevels(array $levels): void
    {
        $this->levels = $levels;
    }

    /**
     * @param array $properties attributes of the tag
     * @param string $tagName ul or ol
     */
    public function openList(array $properties, string $tagName): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        if (!in_array($this->layout->previousClosedTag, ['p', 'ul'], true)) {
            if ($this->layout->maxH) {
                $this->layout->finishLine();
            }
            if (count($this->levels) === 0) {
                $this->layout->finishLine();
            }
        }

        if (!isset($properties['style']['width'])) {
            $properties['#allwidth'] = true;
        }
        $properties['cellspacing'] = 0.;

        $this->tableRenderer->openTable($properties, $tagName);

        $start = $properties['style']['start'] ?? $properties['start'] ?? $this->parsingCss->style['start'] ?? 1;

        // the styles are inherited, but the sub lists have their own numbers
        unset($this->parsingCss->style['start']);

        $this->levels[] = [
            'style' => $this->getStyle($tagName, $this->parsingCss->style['list-style-type']),
            'image' => $this->cssConverter->convertImage($this->parsingCss->style['list-style-image']),
            'index' => $this->getFirstNumber((string) $start) - 1,
        ];

        return true;
    }

    public function closeList(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->tableRenderer->closeTable($properties);

        array_pop($this->levels);

        if (!$this->layout->isTableMeasure && (count($this->levels) === 0)) {
            $this->layout->finishLineAfterBlock();
        }

        return true;
    }

    public function openItem(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        if (!isset($properties['style']['width'])) {
            $properties['style']['width'] = '100%';
        }

        $this->tableRenderer->openRow($properties, 'li');
        $this->drawBullet($properties);

        // the width of the li is the one of the row: the content takes what is left by the bullet
        $properties['style']['width'] = '100%';
        $this->tableRenderer->openCell($properties, 'li', true);

        return true;
    }

    public function closeItem(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->tableRenderer->closeCell($properties);
        $this->tableRenderer->closeRow($properties);

        return true;
    }

    private function drawBullet(array $properties): void
    {
        $level = array_key_last($this->levels);
        $this->levels[$level]['index']++;

        $bullet = $this->getBullet($this->levels[$level]);

        $properties['style'] = array_merge(
            $properties['style'],
            [
                'text-align'          => 'li_right',
                'vertical-align'      => 'top',
                'width'               => self::BULLET_WIDTH,
                'padding-left'        => '0',
                'padding-right'       => self::BULLET_PADDING,
                'border'              => 'none',
                'background-color'    => 'transparent',
                'background-image'    => 'none',
                'background-position' => '',
                'background-repeat'   => '',
            ],
            $bullet['style']
        );

        $contentProperties = array_merge($properties, $bullet['properties']);
        unset($contentProperties['style']['width']);
        $nodes = [new Node($bullet['tag'], $contentProperties, false)];

        $this->parsingCss->save();
        if ($bullet['small']) {
            $this->parsingCss->style['mini-decal'] += $this->parsingCss->style['mini-size'] * 0.045;
            $this->parsingCss->style['mini-size'] *= 0.75;
        }

        $this->tableRenderer->openCell($properties, 'li', false, $nodes);
        if (!$this->layout->isTableMeasure) {
            $this->layout->execute($nodes);
        }
        $this->tableRenderer->closeCell($properties);

        $this->parsingCss->load();
    }

    /**
     * Like in HTML, a list starts at 1 if its first number is not valid
     */
    private function getFirstNumber(string $start): int
    {
        if (!preg_match('/^\s*[+-]?\d+/', $start, $match)) {
            return 1;
        }

        return (int) $match[0];
    }

    /**
     * Get the tag to draw as bullet, with its properties and its style
     *
     * @param array{style: string, image: string|null, index: int} $level current list: its style, its image, and the number of its last item
     *
     * @return array{tag: string, small: bool, style: array<string, string>, properties: array<string, mixed>}
     */
    private function getBullet(array $level): array
    {
        if ($level['image'] !== null) {
            return [
                'tag'        => 'img',
                'small'      => false,
                'style'      => [],
                'properties' => ['src' => $level['image'], '#sub_li' => true],
            ];
        }

        $symbols = ['square' => 110, 'circle' => 109, 'disc' => 108];
        if (isset($symbols[$level['style']])) {
            return [
                'tag'        => Node::TEXT,
                'small'      => true,
                // the case of the letter gives the symbol: it must not be changed by the css rules of the document
                'style'      => ['text-transform' => 'lowercase', 'font-family' => 'zapfdingbats'],
                'properties' => ['#txt' => chr($symbols[$level['style']])],
            ];
        }

        return [
            'tag'        => Node::TEXT,
            'small'      => ($level['style'] === 'none'),
            'style'      => ['font-family' => 'helvetica'],
            'properties' => ['#txt' => $this->getNumber($level['style'], $level['index'])],
        ];
    }

    private function getNumber(string $style, int $index): string
    {
        switch ($style) {
            case 'none':
                return ' ';

            case 'lower-alpha':
                return $this->convertToAlpha($index).'.';

            case 'upper-alpha':
                return strtoupper($this->convertToAlpha($index)).'.';

            case 'lower-roman':
                return $this->convertToRoman($index).'.';

            case 'upper-roman':
                return strtoupper($this->convertToRoman($index)).'.';
        }

        return $index.'.';
    }

    private function convertToAlpha(int $number): string
    {
        if ($number < 1) {
            return (string) $number;
        }

        $result = '';
        while ($number > 0) {
            // there is no zero: a = 1, z = 26, aa = 27
            $number--;
            $result = chr(97 + $number % 26).$result;
            $number = intdiv($number, 26);
        }

        return $result;
    }

    private function convertToRoman(int $number): string
    {
        if (($number < 1) || ($number > 3999)) {
            return (string) $number;
        }

        $romans = [
            'm' => 1000,
            'cm' => 900,
            'd' => 500,
            'cd' => 400,
            'c' => 100,
            'xc' => 90,
            'l' => 50,
            'xl' => 40,
            'x' => 10,
            'ix' => 9,
            'v' => 5,
            'iv' => 4,
            'i' => 1,
        ];

        $result = '';
        foreach ($romans as $roman => $value) {
            $result .= str_repeat($roman, intdiv($number, $value));
            $number %= $value;
        }

        return $result;
    }

    private function getStyle(string $tagName, string $style): string
    {
        $styles = [
            'circle',
            'decimal',
            'disc',
            'lower-alpha',
            'lower-roman',
            'none',
            'square',
            'upper-alpha',
            'upper-roman',
        ];
        if (in_array($style, $styles, true)) {
            return $style;
        }

        return (($tagName === 'ol') ? 'decimal' : 'disc');
    }
}

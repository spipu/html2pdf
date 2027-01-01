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

namespace Spipu\Html2Pdf\Parsing;

use Spipu\Html2Pdf\Exception\HtmlParsingException;
use Spipu\Html2Pdf\Exception\RemoteFileException;
use Spipu\Html2Pdf\Exception\SecurityException;
use Spipu\Html2Pdf\Model\CssSelector;

/**
 * CSS rules of a document, read in its style and link tags. They are shared by the document and its sub documents
 */
class Stylesheet
{
    private CssSelectorParser $selectorParser;
    private StylesheetLoader $stylesheetLoader;
    private TagParser $tagParser;

    /**
     * CSS rules, in their order
     *
     * @var array<int, array{selector: CssSelector, properties: array<string, string>}>
     */
    private array $rules = [];

    public function __construct(CssSelectorParser $selectorParser, StylesheetLoader $stylesheetLoader, TagParser $tagParser)
    {
        $this->selectorParser = $selectorParser;
        $this->stylesheetLoader = $stylesheetLoader;
        $this->tagParser = $tagParser;
    }

    /**
     * Read the rules of the style and link tags, and remove these tags from the HTML
     *
     * @throws HtmlParsingException
     * @throws RemoteFileException
     * @throws SecurityException
     */
    public function extract(string $html): string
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

        $this->addRules($style);

        return $html;
    }

    /**
     * Get the CSS properties of a tag. Like in HTML, a rule is replaced by the ones with a higher priority,
     * and by the next ones with the same priority
     *
     * @param array<int, array> $tags styles of the parents of the tag, from the first one to the nearest one, then of the tag, see CssSelector::matches
     *
     * @return array<string, string>
     */
    public function getProperties(array $tags): array
    {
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
     * @throws HtmlParsingException
     */
    private function addRules(string $code): void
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

    private function throwRegexErrorException(): never
    {
        throw new HtmlParsingException('Unable to parse the HTML code: '.preg_last_error_msg());
    }

    /**
     * Keep the line breaks of the tag: the errors give the number of the line
     *
     * @param string[] $match style tag, with its content
     */
    private function removeStyleTag(array $match): string
    {
        $nbLines = count(explode("\n", $match[0]))-1;

        return str_pad('', $nbLines, "\n");
    }
}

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

class Html
{
    const string HTML_TAB = '        ';

    // tags written inside a line of text: a word can continue in them, see getGluedCodes()
    protected const array INLINE_TAGS = [
        'a',
        'b',
        'big',
        'cite',
        'code',
        'del',
        'em',
        'font',
        'i',
        'ins',
        'label',
        's',
        'samp',
        'small',
        'span',
        'strike',
        'strong',
        'sub',
        'sup',
        'u',
    ];

    // tags that are used only in one of these parent tags
    protected const array REQUIRED_PARENTS = [
        'col'            => ['colgroup', 'table'],
        'colgroup'       => ['table'],
        'legend'         => ['fieldset'],
        'li'             => ['ol', 'ul'],
        'option'         => ['select'],
        'page_footer'    => ['page'],
        'page_header'    => ['page'],
        'page_watermark' => ['page'],
        'tbody'          => ['table'],
        'td'             => ['tr'],
        'tfoot'          => ['table'],
        'th'             => ['tr'],
        'thead'          => ['table'],
        'tr'             => ['table', 'tbody', 'tfoot', 'thead'],
    ];

    protected Marker $marker;
    protected TagParser $tagParser;
    protected TextParser $textParser;

    protected bool $tagPreIn = false;

    /**
     * @var Node[]
     */
    public array $code = [];

    public int $position = 0;        // current position in the code
    public int $measurePosition = 0; // current position in the code, while the cells of a table are measured

    public function __construct(TextParser $textParser, Marker $marker)
    {
        $this->textParser = $textParser;
        $this->tagParser = new TagParser($this->textParser);
        $this->marker = $marker;
        $this->code  = [];
    }

    /**
     * @return Node[]
     */
    public function getCloneCodes(): array
    {
        $codes = [];
        foreach ($this->code as $key => $code) {
            $codes[$key] = clone $code;
        }
        return $codes;
    }

    /**
     * Nodes glued to the end of the text at this position, without space between them, like "C<sub>2</sub>SO<sub>4</sub>":
     * the next inline tags and texts, up to the first space; like in HTML, a line is cut only on a space.
     * Their texts are copies marked #glued, which do not look for their own glued nodes.
     *
     * @return Node[] empty when no text is glued
     */
    public function getGluedCodes(int $position): array
    {
        $codes = [];
        $hasText = false;
        $amountCodes = count($this->code);
        for ($index = $position + 1; $index < $amountCodes; $index++) {
            $node = $this->code[$index];
            if (!$node->isText()) {
                if (!in_array($node->getName(), self::INLINE_TAGS, true)) {
                    break;
                }
                $codes[] = $node;
                continue;
            }

            $text = $node->getParam('#txt');
            $spacePosition = strpos($text, ' ');
            if ($spacePosition === 0) {
                break;
            }

            $glued = clone $node;
            $glued->setParam('#glued', true);
            $hasText = true;
            if ($spacePosition === false) {
                $codes[] = $glued;
                continue;
            }

            $glued->setParam('#txt', substr($text, 0, $spacePosition));
            $codes[] = $glued;
            break;
        }

        if (!$hasText) {
            return [];
        }

        return $codes;
    }

    /**
     * @param Token[] $tokens A list of tokens to parse
     *
     * @throws HtmlParsingException
     */
    public function parse(array $tokens): void
    {
        $parents = [];

        // flag : are we in a <pre> Tag ?
        $this->tagPreIn = false;

        /**
         * @var Node[] $actions
         */
        $actionLists = [];
        foreach ($tokens as $token) {
            if ($token->getType() === 'code') {
                $actionLists[] = $this->getTagAction($token, $parents);
            } elseif ($token->getType() === 'txt') {
                $actionLists[] = $this->getTextAction($token);
            }
        }
        $actions = array_merge(...$actionLists);

        // for each identified action, we have to clean up the begin and the end of the text
        // based on tags that surround it

        // list of the tags to clean
        $tagsToClean = [
            'page', 'page_header', 'page_footer', 'page_watermark', 'form',
            'table', 'thead', 'tfoot', 'tr', 'td', 'th', 'br',
            'div', 'hr', 'p', 'ul', 'ol', 'li',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'bookmark', 'fieldset', 'legend',
            'draw', 'circle', 'ellipse', 'path', 'rect', 'line', 'g', 'polygon', 'polyline',
            'option'
        ];

        // list of the tags to move space
        $tagsToSpace = [
            'span', 'font', 'label',
            'strong', 'b',
            'address', 'cite', 'em', 'i', 'samp',
            's',
            'ins', 'u',
            'big', 'small', 'sub', 'sup'
        ];

        $nb = count($actions);
        for ($k = 0; $k < $nb; $k++) {
            if (!$actions[$k]->isText()) {
                continue;
            }

            // if the tag before the text is a tag to clean => ltrim on the text
            if ($k>0) {
                if (in_array($actions[$k - 1]->getName(), $tagsToClean, true)) {
                    $actions[$k]->setParam('#txt', ltrim($actions[$k]->getParam('#txt')));
                }
            }

            if ($k < $nb - 1) {
                // if the tag after the text is a tag to clean => rtrim on the text
                if (in_array($actions[$k + 1]->getName(), $tagsToClean, true)) {
                    $actions[$k]->setParam('#txt', rtrim($actions[$k]->getParam('#txt')));
                }

                // if the tag after the text is a tag with space to move => move the space to the next text
                if (in_array($actions[$k + 1]->getName(), $tagsToSpace, true)) {
                    if (substr($actions[$k]->getParam('#txt'), -1) === ' ') {
                        $actions[$k]->setParam('#txt', rtrim($actions[$k]->getParam('#txt')));
                        for ($subK = $k+2; $subK < $nb; $subK++) {
                            if ($actions[$subK]->isText()) {
                                $actions[$subK]->setParam('#txt', ' '.ltrim($actions[$subK]->getParam('#txt')));
                                break;
                            }
                        }
                    }
                }
            }

            // if the text is empty => remove the action
            if (!strlen($actions[$k]->getParam('#txt'))) {
                unset($actions[$k]);
            }
        }

        // if we are not on the level 0 => HTML validator ERROR
        if (count($parents)) {
            if (count($parents)>1) {
                $errorMsg = 'The following tags have not been closed:';
            } else {
                $errorMsg = 'The following tag has not been closed:';
            }

            $e = new HtmlParsingException($errorMsg.' '.implode(', ', $parents));
            $e->setInvalidTag($parents[0]);
            throw $e;
        }

        $this->verifyMustContain($actions, 'thead', 'tr');
        $this->verifyMustContain($actions, 'tfoot', 'tr');

        $this->code = array_values($actions);
    }

    /**
     * Verify some tags that must contain other tags
     *
     * @param Node[] $actions
     *
     * @throws HtmlParsingException
     */
    protected function verifyMustContain(array $actions, string $mainTag, string $mustTag): void
    {
        $inMainTag = 0;
        $foundMustTag = false;

        foreach ($actions as $action) {
            if ($action->getName() === $mainTag && !$action->isClose()) {
                $inMainTag++;
                $foundMustTag = false;
            }

            if ($action->getName() === $mustTag && $inMainTag > 0) {
                $foundMustTag = true;
            }

            if ($action->getName() === $mainTag && $action->isClose()) {
                if (!$foundMustTag) {
                    $exception = new HtmlParsingException(
                        "The tag [$mainTag] must contain at least one tag [$mustTag]"
                    );
                    $exception->setInvalidTag($action->getName());
                    $exception->setHtmlLine($action->getLine());
                    throw $exception;
                }
                $inMainTag--;
            }
        }
    }

    /**
     * TODO remove the reference on the $parents variable
     *
     * @param Token $token
     * @param string[] $parents
     *
     * @return Node[]
     * @throws HtmlParsingException
     */
    protected function getTagAction(Token $token, array &$parents): array
    {
        // tag that can be not closed
        $tagsNotClosed = [
            'br', 'hr', 'img', 'col',
            'input', 'link', 'option',
            'circle', 'ellipse', 'path', 'rect', 'line', 'polygon', 'polyline'
        ];

        $node = $this->tagParser->analyzeTag($token->getData());

        // save the current position in the HTML code
        $node->setLine($token->getLine());

        $actions = [];
        if (!$node->isClose()) {
            $this->verifyParent($node, $parents, $token->getLine());
        }

        // if the tag must be closed
        if (!in_array($node->getName(), $tagsNotClosed, true)) {
            if ($node->isClose()) {
                // HTML validation
                if (count($parents) < 1) {
                    $e = new HtmlParsingException('Too many tag closures found for ['.$node->getName().']');
                    $e->setInvalidTag($node->getName());
                    $e->setHtmlLine($token->getLine());
                    throw $e;
                } elseif (end($parents) !== $node->getName()) {
                    $e = new HtmlParsingException('Tags are closed in a wrong order for ['.$node->getName().']');
                    $e->setInvalidTag($node->getName());
                    $e->setHtmlLine($token->getLine());
                    throw $e;
                } else {
                    array_pop($parents);
                }
            } else {
                if ($node->isAutoClose()) {
                    // save the opened tag
                    $actions[] = $node;

                    // prepare the closed tag
                    $node = clone $node;
                    $node->setParams([]);
                    $node->setClose(true);
                } else {
                    // else: add a child for validation
                    array_push($parents, $node->getName());
                }
            }

            // if it is a <pre> tag (or <code> tag) not auto-closed => update the flag
            if (($node->getName() === 'pre' || $node->getName() === 'code') && !$node->isAutoClose()) {
                $this->tagPreIn = !$node->isClose();
            }
        }

        $actions[] = $node;

        return $actions;
    }

    /**
     * @param string[] $parents
     * @throws HtmlParsingException
     */
    protected function verifyParent(Node $node, array $parents, int $line): void
    {
        $required = self::REQUIRED_PARENTS[$node->getName()] ?? null;
        if (($required === null) || in_array(end($parents), $required, true)) {
            return;
        }

        $e = new HtmlParsingException(
            'The tag ['.$node->getName().'] must be in a ['.implode('] or [', $required).'] tag'
        );
        $e->setInvalidTag($node->getName());
        $e->setHtmlLine($line);
        throw $e;
    }

    /**
     * @return Node[]
     */
    protected function getTextAction(Token $token): array
    {
        // action to use for each line of the content of a <pre> Tag
        $tagPreBr = new Node('br', ['style' => [], '#num' => 0], false);

        $actions = [];

        if (!$this->tagPreIn) {
            $actions[] = new Node(Node::TEXT, ['#txt' => $this->textParser->prepareTxt($token->getData())], false);
        } else {
            // prepare the text
            $data = str_replace("\r", '', $token->getData());
            $lines = explode("\n", $data);

            foreach ($lines as $k => $txt) {
                $txt = str_replace("\t", self::HTML_TAB, $txt);
                $txt = str_replace(' ', '&nbsp;', $txt);

                if ($k > 0) {
                    $actions[] = clone $tagPreBr;
                }

                $actions[] = new Node(Node::TEXT, ['#txt' => $this->textParser->prepareTxt($txt, false)], false);
            }
        }
        return $actions;
    }

    /**
     * Go to the closing tag of the current tag, without executing its content
     */
    public function moveToClosingTag(): void
    {
        $this->position += count($this->getLevel($this->position)) + 1;
    }

    /**
     * get a full level of HTML, between an opening and closing corresponding
     *
     * @return Node[]
     */
    public function getLevel(int $k): array
    {
        if (!isset($this->code[$k])) {
            return [];
        }

        if ($this->code[$k]->isText()) {
            return [$this->code[$k]];
        }

        $detect = $this->code[$k]->getName();

        $level = 0;      // depth level
        $end = false;    // end of the search
        $code = []; // extract code

        while (!$end) {
            /** @var Node $node */
            $node = $this->code[$k];

            if ($node->isText()) {
                $code[] = $node;
            } else {
                $not = false; // flag for not taking into account the current tag

                // if it is the searched tag
                if ($node->getName() === $detect) {
                    // if we are just at the root level => do not take it
                    if ($level === 0) {
                        $not = true;
                    }

                    $level += ($node->isClose() ? -1 : 1);

                    // if we are now at the root level => it is the end, and do not take it
                    if ($level === 0) {
                        $not = true;
                        $end = true;
                    }
                }

                // if we can take into account the current tag => save it
                if (!$not) {
                    $code[] = $node;
                }
            }

            // it continues as long as there has code to analyze
            if (isset($this->code[$k + 1])) {
                $k++;
            } else {
                $end = true;
            }
        }

        return $code;
    }

    public function prepareHtml(string $html): string
    {
        // if it is a real html page, we have to convert it
        if (preg_match('/<body/isU', $html)) {
            $html = $this->getHtmlFromRealPage($html);
        }

        return $this->marker->replace($html);
    }

    /**
     * convert the HTML of a real page, to a code adapted to Html2Pdf
     */
    protected function getHtmlFromRealPage(string $html): string
    {
        // set body tag to lower case
        $html = str_replace('<BODY', '<body', $html);
        $html = str_replace('</BODY', '</body', $html);

        // explode from the body tag. If no body tag => end
        $res = explode('<body', $html);

        // the html content is between body tag opening and closing
        $content = '<page'.$res[1];
        $content = explode('</body', $content);
        $content = $content[0].'</page>';

        // extract the link tags from the original html
        // and add them before the content
        preg_match_all('/<link ([^>]*)[\/]?>/isU', $html, $match);
        foreach ($match[1] as $src) {
            $content = '<link '.$src.'/>'.$content;
        }

        // extract the css style tags from the original html
        // and add them before the content
        preg_match_all('/<style[^>]*>(.*)<\/style[^>]*>/isU', $html, $match);
        foreach ($match[0] as $src) {
            $content = $src.$content;
        }

        return $content;
    }
}

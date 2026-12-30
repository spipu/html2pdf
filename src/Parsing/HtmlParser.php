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
use Spipu\Html2Pdf\Model\Node;
use Spipu\Html2Pdf\Model\Token;

/**
 * Convert the tokens of the HTML into nodes, verified and with clean spaces
 */
class HtmlParser
{
    private const string TAB = '        ';

    // the spaces and the line breaks of these tags are kept
    private const array PREFORMATTED_TAGS = [
        'code',
        'pre',
    ];

    private HtmlValidator $htmlValidator;
    private SpaceCleaner $spaceCleaner;
    private TagParser $tagParser;
    private TextParser $textParser;

    private bool $isPreformatted = false;

    public function __construct(TextParser $textParser, TagParser $tagParser, HtmlValidator $htmlValidator, SpaceCleaner $spaceCleaner)
    {
        $this->textParser = $textParser;
        $this->tagParser = $tagParser;
        $this->htmlValidator = $htmlValidator;
        $this->spaceCleaner = $spaceCleaner;
    }

    /**
     * @param Token[] $tokens tags and texts of the HTML, see HtmlLexer
     * @return Node[]
     *
     * @throws HtmlParsingException
     */
    public function parse(array $tokens): array
    {
        $this->htmlValidator->start();
        $this->isPreformatted = false;

        $nodeLists = [];
        foreach ($tokens as $token) {
            if ($token->getType() === 'code') {
                $nodeLists[] = $this->getTagNodes($token);
            } elseif ($token->getType() === 'txt') {
                $nodeLists[] = $this->getTextNodes($token->getData());
            }
        }
        $nodes = array_merge(...$nodeLists);

        $this->htmlValidator->finish($nodes);

        return $this->spaceCleaner->clean($nodes);
    }

    /**
     * @return Node[] the tag, and its closing tag if it is auto-closed
     *
     * @throws HtmlParsingException
     */
    private function getTagNodes(Token $token): array
    {
        $node = $this->tagParser->analyzeTag($token->getData());
        $node->setLine($token->getLine());

        if ($node->isClose()) {
            $this->htmlValidator->closeTag($node);
            $this->updatePreformatted($node);
            return [$node];
        }

        $this->htmlValidator->openTag($node);
        if (!$node->isAutoClose() || !$this->htmlValidator->mustBeClosed($node)) {
            $this->updatePreformatted($node);
            return [$node];
        }

        $closingNode = clone $node;
        $closingNode->setParams([]);
        $closingNode->setClose(true);
        $this->htmlValidator->closeTag($closingNode);

        return [$node, $closingNode];
    }

    private function updatePreformatted(Node $node): void
    {
        if (in_array($node->getName(), self::PREFORMATTED_TAGS, true) && !$node->isAutoClose()) {
            $this->isPreformatted = !$node->isClose();
        }
    }

    /**
     * @return Node[] one text, or one text for each line of a preformatted tag, separated by br tags
     *
     * @throws HtmlParsingException
     */
    private function getTextNodes(string $text): array
    {
        if (!$this->isPreformatted) {
            return [$this->createText($this->textParser->prepareTxt($text))];
        }

        $nodes = [];
        foreach (explode("\n", str_replace("\r", '', $text)) as $index => $line) {
            if ($index > 0) {
                $nodes[] = new Node('br', ['style' => [], '#num' => 0], false);
            }

            $line = str_replace(["\t", ' '], [self::TAB, '&nbsp;'], $line);
            $nodes[] = $this->createText($this->textParser->prepareTxt($line, false));
        }

        return $nodes;
    }

    private function createText(string $text): Node
    {
        return new Node(Node::TEXT, ['#txt' => $text], false);
    }
}

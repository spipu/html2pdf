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

/**
 * Clean the spaces of the texts, from the tags that surround them
 */
class SpaceCleaner
{
    // the spaces next to these tags are removed
    private const array TRIMMED_TAGS = [
        'bookmark',
        'br',
        'circle',
        'div',
        'draw',
        'ellipse',
        'fieldset',
        'form',
        'g',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'hr',
        'legend',
        'li',
        'line',
        'ol',
        'option',
        'p',
        'page',
        'page_footer',
        'page_header',
        'page_watermark',
        'path',
        'polygon',
        'polyline',
        'rect',
        'table',
        'td',
        'tfoot',
        'th',
        'thead',
        'tr',
        'ul',
    ];

    // the space before these tags is moved into the next text
    private const array SPACE_MOVED_TAGS = [
        'address',
        'b',
        'big',
        'cite',
        'em',
        'font',
        'i',
        'ins',
        'label',
        's',
        'samp',
        'small',
        'span',
        'strong',
        'sub',
        'sup',
        'u',
    ];

    /**
     * $previousNode last node of the previous content: the first text can continue its line. Null at the start of the document
     *
     * @param Node[] $nodes
     * @param Node|null $previousNode
     * @return Node[] without the empty texts
     */
    public function clean(array $nodes, ?Node $previousNode): array
    {
        $cleanedNodes = [];
        foreach ($nodes as $index => $node) {
            if ($node->isText()) {
                $this->trimText($node, $previousNode, $nodes[$index + 1] ?? null);
                $this->moveFinalSpace($nodes, $index);
            }

            if (!$node->isText() || ($node->getParam('#txt') !== '')) {
                $cleanedNodes[] = $node;
            }
            $previousNode = $node;
        }

        return $cleanedNodes;
    }

    private function trimText(Node $text, ?Node $previousNode, ?Node $nextNode): void
    {
        if (($previousNode === null) || in_array($previousNode->getName(), self::TRIMMED_TAGS, true)) {
            $text->setParam('#txt', ltrim($text->getParam('#txt')));
        }

        if (($nextNode !== null) && in_array($nextNode->getName(), self::TRIMMED_TAGS, true)) {
            $text->setParam('#txt', rtrim($text->getParam('#txt')));
        }
    }

    /**
     * @param Node[] $nodes
     */
    private function moveFinalSpace(array $nodes, int $index): void
    {
        $nextNode = $nodes[$index + 1] ?? null;
        if (($nextNode === null) || !in_array($nextNode->getName(), self::SPACE_MOVED_TAGS, true)) {
            return;
        }

        $text = $nodes[$index]->getParam('#txt');
        if (!str_ends_with($text, ' ')) {
            return;
        }
        $nodes[$index]->setParam('#txt', rtrim($text));

        $nbNodes = count($nodes);
        for ($nextIndex = $index + 2; $nextIndex < $nbNodes; $nextIndex++) {
            if ($nodes[$nextIndex]->isText()) {
                $nodes[$nextIndex]->setParam('#txt', ' '.ltrim($nodes[$nextIndex]->getParam('#txt')));
                return;
            }
        }
    }
}

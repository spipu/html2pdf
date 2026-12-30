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
 * Nodes of the current content, with the current position used to draw them
 */
class HtmlContent
{
    // tags written inside a line of text: they draw nothing, and a word can continue in them
    public const array INLINE_TAGS = [
        'a',
        'address',
        'b',
        'big',
        'bookmark',
        'cite',
        'code',
        'del',
        'em',
        'figure',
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

    /**
     * @var Node[]
     */
    public array $nodes = [];

    public int $position = 0;        // position in the nodes
    public int $measurePosition = 0; // position in the nodes, while the cells of a table are measured

    /**
     * Nodes glued to the end of the text at this position, without space between them, like "C<sub>2</sub>SO<sub>4</sub>":
     * the next inline tags and texts, up to the first space; like in HTML, a line is cut only on a space.
     * Their texts are copies marked #glued, which do not look for their own glued nodes.
     *
     * @return Node[] empty when no text is glued
     */
    public function getGluedNodes(int $position): array
    {
        $nodes = [];
        $hasText = false;
        $amountNodes = count($this->nodes);
        for ($index = $position + 1; $index < $amountNodes; $index++) {
            $node = $this->nodes[$index];
            if (!$node->isText()) {
                if (!in_array($node->getName(), self::INLINE_TAGS, true)) {
                    break;
                }
                $nodes[] = $node;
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
                $nodes[] = $glued;
                continue;
            }

            $glued->setParam('#txt', substr($text, 0, $spacePosition));
            $nodes[] = $glued;
            break;
        }

        if (!$hasText) {
            return [];
        }

        return $nodes;
    }

    /**
     * Like in getGluedNodes(), but backward: the text at this position continues the last word of the previous one
     */
    public function isInWord(int $position): bool
    {
        for ($index = $position - 1; $index >= 0; $index--) {
            $node = $this->nodes[$index];
            if ($node->isText()) {
                return !str_ends_with($node->getParam('#txt'), ' ');
            }
            if (!in_array($node->getName(), self::INLINE_TAGS, true)) {
                return false;
            }
        }

        return false;
    }

    /**
     * Go to the closing tag of the current tag, without executing its content
     */
    public function moveToClosingTag(): void
    {
        $this->position += count($this->getLevel($this->position)) + 1;
    }

    /**
     * Nodes between the tag at this position and its closing tag. For a text, the text itself
     *
     * @return Node[]
     */
    public function getLevel(int $position): array
    {
        if (!isset($this->nodes[$position])) {
            return [];
        }

        if ($this->nodes[$position]->isText()) {
            return [$this->nodes[$position]];
        }

        $name = $this->nodes[$position]->getName();
        $level = (($this->nodes[$position]->isClose()) ? -1 : 1);
        $nodes = [];
        $nbNodes = count($this->nodes);
        for ($index = $position + 1; $index < $nbNodes; $index++) {
            $node = $this->nodes[$index];
            if ($node->getName() === $name) {
                $level += (($node->isClose()) ? -1 : 1);
            }
            if ($level === 0) {
                break;
            }

            $nodes[] = $node;
        }

        return $nodes;
    }
}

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
    // tags written inside a line of text: a word can continue in them, see getGluedCodes()
    private const array INLINE_TAGS = [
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

    /**
     * @var Node[]
     */
    public array $code = [];

    public int $position = 0;        // current position in the code
    public int $measurePosition = 0; // current position in the code, while the cells of a table are measured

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
        if (!isset($this->code[$position])) {
            return [];
        }

        if ($this->code[$position]->isText()) {
            return [$this->code[$position]];
        }

        $name = $this->code[$position]->getName();
        $level = (($this->code[$position]->isClose()) ? -1 : 1);
        $nodes = [];
        $nbCodes = count($this->code);
        for ($index = $position + 1; $index < $nbCodes; $index++) {
            $node = $this->code[$index];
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

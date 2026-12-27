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
class Html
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

    // last node of all the contents: the text of the next content can continue its line
    private ?Node $lastNode = null;

    /**
     * @param Node[] $nodes
     */
    public function setContent(array $nodes): void
    {
        $this->code = $nodes;
        if ($nodes !== []) {
            $this->lastNode = end($nodes);
        }
    }

    public function getLastNode(): ?Node
    {
        return $this->lastNode;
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
}

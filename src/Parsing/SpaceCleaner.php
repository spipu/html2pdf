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

use Spipu\Html2Pdf\Model\HtmlContent;
use Spipu\Html2Pdf\Model\Node;

/**
 * Clean the spaces of the texts, from the tags that surround them
 */
class SpaceCleaner
{
    // the spaces before, in and after these tags follow each other
    private const array CROSSED_TAGS = [
        ...HtmlContent::INLINE_TAGS,
        'nobreak',
    ];

    // the spaces next to these tags are removed
    private const array TRIMMED_TAGS = [
        'blockquote',
        'br',
        'circle',
        'div',
        'draw',
        'ellipse',
        'end_last_page',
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
        'pre',
        'rect',
        'table',
        'td',
        'tfoot',
        'th',
        'thead',
        'tr',
        'ul',
    ];

    /**
     * Like in HTML, several spaces are only one, the first one, even with inline tags between them, and the spaces at the
     * start and at the end of a block or of a line are removed.
     * The given texts are modified directly, they are not copied
     *
     * @param Node[] $nodes nodes to clean
     * @return Node[] without the empty texts
     */
    public function clean(array $nodes): array
    {
        $isAfterSpace = true;
        $lastText = null; // last text of the line, if it is followed only by inline tags
        foreach ($nodes as $node) {
            if ($node->isText()) {
                $this->cleanStart($node, $isAfterSpace);
                if ($node->getParam('#txt') !== '') {
                    $isAfterSpace = str_ends_with($node->getParam('#txt'), ' ');
                    $lastText = $node;
                }
                continue;
            }

            if (in_array($node->getName(), self::CROSSED_TAGS, true)) {
                continue;
            }

            $isAfterSpace = in_array($node->getName(), self::TRIMMED_TAGS, true);
            if ($isAfterSpace) {
                $this->cleanEnd($lastText);
            }
            $lastText = null;
        }

        return array_values(
            array_filter($nodes, static fn (Node $node): bool => !$node->isText() || ($node->getParam('#txt') !== ''))
        );
    }

    private function cleanStart(Node $text, bool $isAfterSpace): void
    {
        if ($isAfterSpace) {
            $text->setParam('#txt', ltrim($text->getParam('#txt')));
        }
    }

    private function cleanEnd(?Node $text): void
    {
        if ($text !== null) {
            $text->setParam('#txt', rtrim($text->getParam('#txt')));
        }
    }
}

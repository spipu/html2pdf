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

/**
 * Verify the structure of the HTML: tags closed in the right order, in the right parent, with the required children
 */
class HtmlValidator
{
    // tags of a full HTML page: Html2Pdf reads only the content of the body, in page tags
    private const array FULL_PAGE_TAGS = [
        'body',
        'head',
        'html',
    ];

    // tags that must contain at least one of these tags
    private const array REQUIRED_CHILDREN = [
        'thead' => 'tr',
        'tfoot' => 'tr',
    ];

    // tags that are used only in one of these parent tags
    private const array REQUIRED_PARENTS = [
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

    // tags that can be left unclosed: their closing tags are ignored
    private const array OPTIONAL_CLOSING_TAGS = [
        'br',
        'circle',
        'col',
        'ellipse',
        'hr',
        'img',
        'input',
        'line',
        'link',
        'option',
        'path',
        'polygon',
        'polyline',
        'rect',
    ];

    /**
     * @var string[] names of the opened tags
     */
    private array $openedTags = [];

    public function start(): void
    {
        $this->openedTags = [];
    }

    public function mustBeClosed(Node $node): bool
    {
        return !in_array($node->getName(), self::OPTIONAL_CLOSING_TAGS, true);
    }

    /**
     * @throws HtmlParsingException
     */
    public function openTag(Node $node): void
    {
        $this->verifyNotFullPage($node);
        $this->verifyParent($node);

        if ($this->mustBeClosed($node)) {
            $this->openedTags[] = $node->getName();
        }
    }

    /**
     * @throws HtmlParsingException
     */
    public function closeTag(Node $node): void
    {
        if (!$this->mustBeClosed($node)) {
            return;
        }

        if ($this->openedTags === []) {
            throw $this->createException('Too many tag closures found for ['.$node->getName().']', $node);
        }

        if (end($this->openedTags) !== $node->getName()) {
            throw $this->createException('Tags are closed in a wrong order for ['.$node->getName().']', $node);
        }

        array_pop($this->openedTags);
    }

    /**
     * To call when all the tags have been opened and closed
     *
     * @param Node[] $nodes all the nodes of the HTML
     *
     * @throws HtmlParsingException
     */
    public function finish(array $nodes): void
    {
        $this->verifyAllClosed();

        foreach (self::REQUIRED_CHILDREN as $tag => $requiredTag) {
            $this->verifyRequiredChild($nodes, $tag, $requiredTag);
        }
    }

    /**
     * @throws HtmlParsingException
     */
    private function verifyNotFullPage(Node $node): void
    {
        if (in_array($node->getName(), self::FULL_PAGE_TAGS, true)) {
            throw $this->createException(
                'The tag ['.$node->getName().'] is not allowed: give only the content of the body, in page tags',
                $node
            );
        }
    }

    /**
     * @throws HtmlParsingException
     */
    private function verifyParent(Node $node): void
    {
        $required = self::REQUIRED_PARENTS[$node->getName()] ?? null;
        if (($required === null) || in_array(end($this->openedTags), $required, true)) {
            return;
        }

        throw $this->createException(
            'The tag ['.$node->getName().'] must be in a ['.implode('] or [', $required).'] tag',
            $node
        );
    }

    /**
     * @throws HtmlParsingException
     */
    private function verifyAllClosed(): void
    {
        if ($this->openedTags === []) {
            return;
        }

        $message = 'The following tag has not been closed:';
        if (count($this->openedTags) > 1) {
            $message = 'The following tags have not been closed:';
        }

        $exception = new HtmlParsingException($message.' '.implode(', ', $this->openedTags));
        $exception->setInvalidTag($this->openedTags[0]);
        throw $exception;
    }

    /**
     * @param Node[] $nodes all the nodes of the HTML
     * @param string $tag tag to verify
     * @param string $requiredTag tag that it must contain
     *
     * @throws HtmlParsingException
     */
    private function verifyRequiredChild(array $nodes, string $tag, string $requiredTag): void
    {
        $level = 0;
        $isFound = false;

        foreach ($nodes as $node) {
            if (($node->getName() === $requiredTag) && ($level > 0)) {
                $isFound = true;
            }

            if ($node->getName() !== $tag) {
                continue;
            }

            if (!$node->isClose()) {
                $level++;
                $isFound = false;
                continue;
            }

            if (!$isFound) {
                throw $this->createException("The tag [$tag] must contain at least one tag [$requiredTag]", $node);
            }
            $level--;
        }
    }

    private function createException(string $message, Node $node): HtmlParsingException
    {
        $exception = new HtmlParsingException($message);
        $exception->setInvalidTag($node->getName());
        $exception->setHtmlLine($node->getLine());

        return $exception;
    }
}

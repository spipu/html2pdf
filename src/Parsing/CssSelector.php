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
 * Selector of a CSS rule: tags, classes, ids and *, combined like in "table.list > tr td.a.b"
 */
class CssSelector
{
    /**
     * From the tag of the rule to its first parent
     *
     * @var array<int, array{tag: string, id: string|null, classes: string[], isChild: bool}>
     */
    private array $parts = [];

    private int $priority = 0;

    /**
     * @return CssSelector|null null if the selector is not supported, like "a:hover" or "a + b"
     */
    public static function create(string $css): ?self
    {
        $selector = new self();
        foreach (explode(' ', preg_replace(['/\s*>\s*/', '/\s+/'], [' >', ' '], strtolower(trim($css)))) as $part) {
            if (!$selector->addPart($part)) {
                return null;
            }
        }

        return $selector;
    }

    /**
     * Like in HTML: an id is stronger than any number of classes, and a class than any number of tags
     */
    public function getPriority(): int
    {
        return $this->priority;
    }

    /**
     * @param array<int, array<string, mixed>> $tags styles of the tags, from the first parent to the current tag
     */
    public function matches(array $tags): bool
    {
        return $this->matchesPart(0, $tags, count($tags) - 1);
    }

    private function addPart(string $css): bool
    {
        if (!preg_match('/^(>?)([\w-]+|\*)?((?:[.#][^.#>+~:*\[\]()"\'=]+)*)$/', $css, $match) || (ltrim($css, '>') === '')) {
            return false;
        }
        if (($match[1] === '>') && ($this->parts === [])) {
            return false;
        }

        $part = ['tag' => ($match[2] ?: '*'), 'id' => null, 'classes' => [], 'isChild' => ($match[1] === '>')];
        if ($part['tag'] !== '*') {
            $this->priority++;
        }

        preg_match_all('/([.#])([^.#]+)/', $match[3], $names, PREG_SET_ORDER);
        foreach ($names as [, $type, $name]) {
            if ($type === '#') {
                $part['id'] = $name;
                $this->priority += 1000000;
                continue;
            }
            $part['classes'][] = $name;
            $this->priority += 1000;
        }

        array_unshift($this->parts, $part);

        return true;
    }

    /**
     * Compare a part of the selector with a tag, then the next parts with its parents
     */
    private function matchesPart(int $index, array $tags, int $level): bool
    {
        if (($level < 0) || !$this->matchesTag($this->parts[$index], $tags[$level])) {
            return false;
        }

        if (!isset($this->parts[$index + 1])) {
            return true;
        }

        if ($this->parts[$index]['isChild']) {
            return $this->matchesPart($index + 1, $tags, $level - 1);
        }

        for ($parent = $level - 1; $parent >= 0; $parent--) {
            if ($this->matchesPart($index + 1, $tags, $parent)) {
                return true;
            }
        }

        return false;
    }

    private function matchesTag(array $part, array $tag): bool
    {
        if (($part['tag'] !== '*') && ($part['tag'] !== $tag['id_tag'])) {
            return false;
        }
        if (($part['id'] !== null) && ($part['id'] !== $tag['id_id'])) {
            return false;
        }

        return (array_diff($part['classes'], $tag['id_class']) === []);
    }
}

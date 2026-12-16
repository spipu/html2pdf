<?php
/**
 * Html2Pdf Library
 *
 * HTML => PDF convertor
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Parsing;

/**
 * Represent an DOM node in the document
 */
class Node
{
    /**
     * Name of the texts. The names that start with # are internal: they can not be used in the HTML,
     * as a tag (#text, #thead...) or as an attribute (#txt, #num...)
     */
    public const string TEXT = '#text';

    private string $name;
    private array $params;
    private bool $close;
    private bool $autoClose;
    private ?int $line = null;

    public function __construct(string $name, array $params, bool $close, bool $autoClose = false)
    {
        $this->setName($name);
        $this->setParams($params);
        $this->setClose($close);
        $this->setAutoClose($autoClose);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isText(): bool
    {
        return ($this->name === self::TEXT);
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getParams(): array
    {
        return $this->params;
    }

    public function getParam(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->params)) {
            return $this->params[$key];
        }
        return $default;
    }

    public function getStyle(string $key, ?string $default = null): ?string
    {
        $styles = $this->getParam('style', []);

        if (array_key_exists($key, $styles)) {
            return $styles[$key];
        }
        return $default;
    }

    public function setParam(string $key, mixed $value): void
    {
        $this->params[$key] = $value;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function isClose(): bool
    {
        return $this->close;
    }

    public function setClose(bool $close): void
    {
        $this->close = $close;
    }

    public function isAutoClose(): bool
    {
        return $this->autoClose;
    }

    public function setAutoClose(bool $autoClose): void
    {
        $this->autoClose = $autoClose;
    }

    public function getLine(): ?int
    {
        return $this->line;
    }

    public function setLine(int $line): void
    {
        $this->line = $line;
    }
}

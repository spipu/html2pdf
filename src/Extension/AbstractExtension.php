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
namespace Spipu\Html2Pdf\Extension;

abstract class AbstractExtension implements ExtensionInterface
{
    protected array $tagDefinitions = [];

    public function getTags(): array
    {
        if (empty($this->tagDefinitions)) {
            $this->tagDefinitions = $this->initTags();
        }

        return $this->tagDefinitions;
    }

    abstract protected function initTags(): array;
}

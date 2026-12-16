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

namespace Spipu\Html2Pdf\Extension;

use Spipu\Html2Pdf\Tag\TagInterface;

abstract class AbstractExtension implements ExtensionInterface
{
    /**
     * @var TagInterface[]
     */
    protected array $tagDefinitions = [];

    /**
     * @return TagInterface[]
     */
    public function getTags(): array
    {
        if (empty($this->tagDefinitions)) {
            $this->tagDefinitions = $this->initTags();
        }

        return $this->tagDefinitions;
    }

    /**
     * @return TagInterface[]
     */
    abstract protected function initTags(): array;
}

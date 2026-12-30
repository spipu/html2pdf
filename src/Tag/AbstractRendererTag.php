<?php
/**
 * Html2Pdf Library - Tag class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tag;

use Spipu\Html2Pdf\Renderer\Renderers;

/**
 * used by all the tags that use the renderers of the document
 */
abstract class AbstractRendererTag extends AbstractTag implements RendererAwareInterface
{
    protected Renderers $renderers;

    public function setRenderersObject(Renderers $renderers): self
    {
        $this->renderers = $renderers;

        return $this;
    }
}

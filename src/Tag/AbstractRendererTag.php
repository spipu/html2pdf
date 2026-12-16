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
 * used by all the tags that use the renderers of the document.
 * A tag that can contain itself must let the renderer do all the work: the same tag object is then used
 * by the main document, and by the sub Html2Pdf that measures its content.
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

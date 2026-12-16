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
namespace Spipu\Html2Pdf\Renderer;

use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Manage the links and the internal anchors. The texts and the images use the current link of the layout
 */
class LinkRenderer
{
    private TcpdfProxy $pdf;
    private ParsingCss $parsingCss;
    private Layout $layout;

    /**
     * Ids of the TCPDF links, by anchor name
     *
     * @var int[]
     */
    private array $anchorIds = [];

    /**
     * Names of the anchors that already have a position in the document
     *
     * @var bool[]
     */
    private array $placedAnchors = [];

    private ?int $currentAnchorId = null;

    public function __construct(TcpdfProxy $pdf, ParsingCss $parsingCss, Layout $layout)
    {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->layout = $layout;
    }

    public function open(array $properties): void
    {
        if (isset($properties['name'])) {
            $this->placeAnchor($properties['name']);
        }

        $url = str_replace('&amp;', '&', $properties['href'] ?? '');
        if (preg_match('/^#([^#]+)$/isU', $url, $match)) {
            $this->currentAnchorId = $this->getAnchorId($match[1]);
        }

        // a tag without href, like <a name="...">, does not stop the internal link that contains it
        $this->layout->link = $this->currentAnchorId ?? $url;

        $this->parsingCss->save();
        $this->parsingCss->value['font-underline'] = true;
        $this->parsingCss->value['color'] = [20, 20, 250];
        $this->parsingCss->analyse('a', $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();
    }

    public function close(): void
    {
        $this->layout->link = '';
        $this->currentAnchorId = null;
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
    }

    /**
     * Put an anchor on the current position. Only the first one is used if several anchors have the same name
     */
    private function placeAnchor(string $name): void
    {
        $anchorId = $this->getAnchorId($name);
        if (isset($this->placedAnchors[$name])) {
            return;
        }

        $this->placedAnchors[$name] = true;
        $this->pdf->SetLink($anchorId, -1, -1);
    }

    /**
     * An anchor can be used by a link before being placed in the document
     */
    private function getAnchorId(string $name): int
    {
        if (!isset($this->anchorIds[$name])) {
            $this->anchorIds[$name] = $this->pdf->AddLink();
        }

        return $this->anchorIds[$name];
    }
}

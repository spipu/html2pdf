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

namespace Spipu\Html2Pdf\Renderer;

use Closure;
use Spipu\Html2Pdf\Debug\DebugInterface;
use Spipu\Html2Pdf\Layout\Layout;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Model\HtmlContent;
use Spipu\Html2Pdf\Model\Node;
use Spipu\Html2Pdf\Parsing\Css as ParsingCss;
use Spipu\Html2Pdf\Parsing\CssConverter;
use Spipu\Html2Pdf\Pdf\TcpdfProxy;

/**
 * Create the pages, with their background, their header and their footer
 */
class PageRenderer
{
    private CssConverter $cssConverter;
    private ImageLoader $imageLoader;
    private Config $config;
    private Layout $layout;
    private ParsingCss $parsingCss;
    private HtmlContent $htmlContent;
    private TcpdfProxy $pdf;
    private ?DebugInterface $debug = null;

    private int $number = 0;
    private bool $isStarted = false;

    /**
     * A4, A3, ... or [width, height] in mm
     *
     * @var string|array{0: float, 1: float}
     */
    private string|array $format;
    private string $orientation;
    private array $background = []; // background and margins of the page

    /**
     * @var Node[]
     */
    private array $headerNodes = [];

    /**
     * @var Node[]
     */
    private array $footerNodes = [];

    /**
     * Numbers of the pages without header
     *
     * @var int[]
     */
    private array $hiddenHeaders = [];

    /**
     * Numbers of the pages without footer
     *
     * @var int[]
     */
    private array $hiddenFooters = [];

    /**
     * Numbers of the pages without watermark
     *
     * @var int[]
     */
    private array $hiddenWatermarks = [];

    /**
     * Watermark of the pages, with its layer (over or under the content), null for none
     *
     * @var array{text: string, family: string, style: string, size: float, color: array, opacity: float, rotate: ?float, layer: string}|null
     */
    private ?array $watermark = null;

    private array $savedState = []; // state of the document, while the header or the footer is drawn

    public function __construct(
        TcpdfProxy $pdf,
        ParsingCss $parsingCss,
        HtmlContent $htmlContent,
        CssConverter $cssConverter,
        Layout $layout,
        ImageLoader $imageLoader,
        Config $config
    ) {
        $this->pdf = $pdf;
        $this->parsingCss = $parsingCss;
        $this->htmlContent = $htmlContent;
        $this->cssConverter = $cssConverter;
        $this->layout = $layout;
        $this->imageLoader = $imageLoader;
        $this->config = $config;

        $this->format = $config->getFormat();
        $this->orientation = $config->getOrientation();
    }

    public function setDebug(?DebugInterface $debug): void
    {
        $this->debug = $debug;
    }

    public function getFormat(): string|array
    {
        return $this->format;
    }

    public function getOrientation(): string
    {
        return $this->orientation;
    }

    public function setNumber(int $number): void
    {
        $this->number = $number;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    /**
     * true if there is already a page in the document
     */
    public function isStarted(): bool
    {
        return $this->isStarted;
    }

    /**
     * Create a new page
     *
     * @param string|array|null $format format of the page, the one of the previous page by default
     * @param string|null $orientation orientation of the page, the one of the previous page by default
     * @param array|null $background background of the page, the one of the previous page by default
     * @param int|null $curr position of the first character of the new page, when a text continues on it, null in the other cases
     * @param bool $resetPageNumber true to start a new group of pages
     */
    public function addPage(
        string|array|null $format = null,
        ?string $orientation = null,
        ?array $background = null,
        ?int $curr = null,
        bool $resetPageNumber = false
    ): void {
        $this->isStarted = true;
        $this->format = ($format ?: $this->format);
        $this->orientation = ($orientation ?: $this->orientation);
        $this->background = $background ?? $this->background;

        $this->layout->resetMax();
        $this->pdf->SetMargins($this->config->getLeftMargin(), $this->config->getTopMargin(), $this->config->getRightMargin());

        if ($resetPageNumber) {
            $this->pdf->startPageGroup();
        }

        $this->pdf->AddPage($this->orientation, $this->format);

        if ($resetPageNumber) {
            $this->pdf->myStartPageGroup();
        }

        $this->number++;

        if (!$this->layout->isMeasuring()) {
            $this->drawBackground();
            $this->drawWatermark();
            $this->drawHeader();
            $this->drawFooter();
        }

        $this->layout->setPageMargins($this->background);
        $this->pdf->SetY($this->layout->marginTop);

        $this->layout->startLine($curr);
        $this->layout->maxH = 0.;
    }

    public function openPage(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->addDebugStep($this->number + 1, true);
        // the page tag creates its own page
        $this->layout->isNewPageNeeded = false;

        $this->hiddenHeaders    = array_merge($this->hiddenHeaders,    $this->getPageNumbers($properties['hideheader']    ?? ''));
        $this->hiddenFooters    = array_merge($this->hiddenFooters,    $this->getPageNumbers($properties['hidefooter']    ?? ''));
        $this->hiddenWatermarks = array_merge($this->hiddenWatermarks, $this->getPageNumbers($properties['hidewatermark'] ?? ''));

        $this->layout->maxH = 0.;

        $resetPageNumber = (($properties['pagegroup'] ?? '') === 'new');

        // keep the format, the background, the header and the footer of the previous page
        if (($properties['pageset'] ?? '') === 'old') {
            $this->openStyle('PAGE', $properties);
            $this->addPage(null, null, null, null, $resetPageNumber);
            return true;
        }

        $this->headerNodes = [];
        $this->footerNodes = [];
        $this->watermark = null;

        $format = $this->convertFormat($properties['format'] ?? null);
        $orientation = $this->convertOrientation($properties['orientation'] ?? '');
        $background = $this->convertBackground($properties);

        $this->openStyle('PAGE', $properties);
        $this->addPage($format, $orientation, $background, null, $resetPageNumber);

        return true;
    }

    public function closePage(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->layout->maxH = 0.;
        $this->closeStyle();
        $this->addDebugStep($this->number, false);

        return true;
    }

    /**
     * Save the content of the header, and draw it on the current page
     */
    public function openHeader(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->headerNodes = $this->extractNodes('page_header');
        $this->drawThenMeasureLine($this->drawHeader(...));

        return true;
    }

    /**
     * Save the content of the footer, and draw it on the current page
     */
    public function openFooter(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->footerNodes = $this->extractNodes('page_footer');
        $this->drawThenMeasureLine($this->drawFooter(...));

        return true;
    }

    /**
     * Save the watermark of the page, and draw it on the current page
     */
    public function openWatermark(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $nodes = $this->extractNodes('page_watermark');
        $texts = [];
        foreach ($nodes as $node) {
            if ($node->isText()) {
                $texts[] = $node->getParam('#txt', '');
            }
        }
        $text = trim((string) preg_replace('/\s+/u', ' ', implode('', $texts)));

        $this->watermark = null;
        if ($text !== '') {
            $this->watermark = $this->convertWatermark($text, $properties);
        }
        $this->drawThenMeasureLine($this->drawWatermark(...));

        return true;
    }

    /**
     * Start to draw the header on the current page
     */
    public function startHeader(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->saveState();
        $this->openStyle('page_header', $properties);
        $this->layout->startLine();

        return true;
    }

    /**
     * Start to draw the footer on the current page
     */
    public function startFooter(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->saveState();

        // the footer is at the bottom of the page
        $size = $this->layout->measure($this->htmlContent->getLevel($this->htmlContent->position));
        $this->pdf->SetY($this->pdf->getH() - $size->height - $this->config->getBottomMargin() - 0.01);

        $this->openStyle('page_footer', $properties);
        $this->layout->startLine();

        return true;
    }

    /**
     * The header or the footer is drawn: go back to the content of the page
     */
    public function stopHeaderOrFooter(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->parsingCss->load();
        $this->loadState();

        return true;
    }

    /**
     * Put the content on a new page if it does not fit on the current one.
     * When only the line is measured, the content is on this line
     */
    public function openNoBreak(): void
    {
        if ($this->layout->isForOneLine) {
            return;
        }

        $size = $this->layout->measure($this->htmlContent->getLevel($this->htmlContent->position));
        $this->layout->newPageIfNeeded($size->height);
    }

    /**
     * Put the content at the bottom of the last page
     */
    public function openEndLastPage(array $properties): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $maxHeight = $this->pdf->getH() - $this->pdf->gettMargin() - $this->pdf->getbMargin();
        $height = (float) $this->cssConverter->convertToMM($properties['end_height'] ?? 0., $maxHeight);

        $this->layout->newPageIfNeeded($height);
        $this->openStyle('end_last_page', $properties);
        $this->pdf->SetY($this->pdf->getH() - $this->pdf->getbMargin() - $height);
        $this->layout->maxH = 0.;

        return true;
    }

    public function closeEndLastPage(): bool
    {
        if ($this->layout->isForOneLine) {
            return false;
        }

        $this->closeStyle();

        return true;
    }

    private function openStyle(string $tagName, array $properties): void
    {
        $this->parsingCss->save();
        $this->parsingCss->analyse($tagName, $properties);
        $this->parsingCss->setPosition();
        $this->parsingCss->fontSet();
    }

    private function closeStyle(): void
    {
        $this->parsingCss->load();
        $this->parsingCss->fontSet();
    }

    private function drawBackground(): void
    {
        $pageWidth = $this->pdf->getW();
        $pageHeight = $this->pdf->getH();

        if (!empty($this->background['color'])) {
            $this->pdf->SetFillColorArray($this->background['color']);
            $this->pdf->Rect(0, 0, $pageWidth, $pageHeight, 'F');
        }

        $image = $this->background['img'] ?? null;
        if ($image === null) {
            return;
        }

        $width = $this->cssConverter->convertToMM($this->background['width'], $pageWidth);
        $height = $width * $image['height'] / $image['width'];
        $posX = $this->cssConverter->convertToMM($this->background['posX'], $pageWidth - $width);
        $posY = $this->cssConverter->convertToMM($this->background['posY'], $pageHeight - $height);

        $file = $this->imageLoader->getImageFile($image['src']);
        if ($file !== null) {
            $this->pdf->Image($file, $posX, $posY, $width);
        }
    }

    private function convertWatermark(string $text, array $properties): array
    {
        $defaults = [
            'color'     => [255, 0, 0],
            'font-size' => $this->cssConverter->convertFontSize('40pt'),
            'opacity'   => 0.3,
        ];

        $this->parsingCss->save();
        $this->parsingCss->analyse('page_watermark', $properties, $defaults);
        $this->parsingCss->fontSet();
        $watermark = [
            'text'    => $text,
            'family'  => $this->pdf->getFontFamily(),
            'style'   => $this->pdf->getFontStyle(),
            'size'    => $this->pdf->getFontSizePt(),
            'color'   => $this->parsingCss->style['color'],
            'opacity' => $this->parsingCss->style['opacity'],
            'rotate'  => null,
            'layer'   => 'over',
        ];
        $this->closeStyle();

        if (is_numeric($properties['rotate'] ?? null)) {
            $watermark['rotate'] = (float) $properties['rotate'];
        }
        if (strtolower((string) ($properties['layer'] ?? '')) === 'under') {
            $watermark['layer'] = 'under';
        }

        return $watermark;
    }

    /**
     * Draw the watermark on the current page if it is under the content, else give it to TCPDF for the end of the page
     */
    private function drawWatermark(): void
    {
        $this->pdf->setWatermark(null);
        if (($this->watermark === null) || in_array($this->pdf->getPage(), $this->hiddenWatermarks, true)) {
            return;
        }

        $watermark = $this->watermark;
        unset($watermark['layer']);
        if ($this->watermark['layer'] === 'over') {
            $this->pdf->setWatermark($watermark);
            return;
        }

        $this->pdf->drawWatermark($watermark);
        $this->parsingCss->fontSet();
    }

    /**
     * The line measured when the page was opened stopped on this tag: once it is drawn, the line that follows must be measured again
     */
    private function drawThenMeasureLine(Closure $draw): void
    {
        $isLineStart = ($this->layout->maxH === 0.);

        $draw();

        if ($isLineStart) {
            $this->layout->startLine();
        }
    }

    private function drawHeader(): void
    {
        if ((count($this->headerNodes) === 0) || in_array($this->pdf->getPage(), $this->hiddenHeaders, true)) {
            return;
        }

        $this->layout->execute($this->headerNodes);
    }

    private function drawFooter(): void
    {
        if ((count($this->footerNodes) === 0) || in_array($this->pdf->getPage(), $this->hiddenFooters, true)) {
            return;
        }

        $this->layout->isInFooter = true;
        $this->layout->execute($this->footerNodes);
        $this->layout->isInFooter = false;
    }

    /**
     * Get the nodes of the current header or footer, and move the parsing after them.
     * The tag is renamed, to be executed only by drawHeader and drawFooter
     *
     * @return Node[]
     */
    private function extractNodes(string $tagName): array
    {
        $nodes = [];
        $nbNodes = count($this->htmlContent->nodes);
        for (; $this->htmlContent->position < $nbNodes; $this->htmlContent->position++) {
            $node = $this->htmlContent->nodes[$this->htmlContent->position];
            $nodes[] = $node;
            if ($node->getName() !== $tagName) {
                continue;
            }
            $node->setName('#'.$tagName);
            if ($node->isClose()) {
                break;
            }
        }

        return $nodes;
    }

    /**
     * Save the state of the document, and use the default margins and style of the page
     */
    private function saveState(): void
    {
        $this->savedState = [
            'x'            => $this->pdf->GetX(),
            'y'            => $this->pdf->GetY(),
            'value'        => $this->parsingCss->style,
            'table'        => $this->parsingCss->parentStyles,
            'marginLeft'   => $this->layout->marginLeft,
            'marginTop'    => $this->layout->marginTop,
            'marginRight'  => $this->layout->marginRight,
            'marginBottom' => $this->layout->marginBottom,
            'pageMargins'  => $this->layout->pageMargins,
        ];

        $this->setMargins(
            $this->config->getLeftMargin(),
            $this->config->getTopMargin(),
            $this->config->getRightMargin(),
            $this->config->getBottomMargin(),
            []
        );
        $this->pdf->SetXY($this->config->getLeftMargin(), $this->config->getTopMargin());

        $this->parsingCss->initStyle();
        $this->parsingCss->style['width'] = $this->pdf->getW() - $this->config->getLeftMargin() - $this->config->getRightMargin();
        $this->parsingCss->parentStyles = [];
    }

    private function loadState(): void
    {
        $this->parsingCss->style = $this->savedState['value'];
        $this->parsingCss->parentStyles = $this->savedState['table'];

        $this->setMargins(
            $this->savedState['marginLeft'],
            $this->savedState['marginTop'],
            $this->savedState['marginRight'],
            $this->savedState['marginBottom'],
            $this->savedState['pageMargins']
        );
        $this->pdf->SetXY($this->savedState['x'], $this->savedState['y']);

        $this->parsingCss->fontSet();
        $this->layout->maxH = 0.;
    }

    private function setMargins(float $left, float $top, float $right, float $bottom, array $pageMargins): void
    {
        $this->layout->marginLeft = $left;
        $this->layout->marginTop = $top;
        $this->layout->marginRight = $right;
        $this->layout->marginBottom = $bottom;
        $this->layout->pageMargins = $pageMargins;

        $this->pdf->SetMargins($left, $top, $right);
        $this->pdf->SetAutoPageBreak(false, $bottom);
    }

    /**
     * Convert a list of page numbers, like "1,3"
     *
     * @return int[]
     */
    private function getPageNumbers(string $numbers): array
    {
        if (empty($numbers) || ($numbers === 'false')) {
            return [];
        }

        return array_map('intval', explode(',', $numbers));
    }

    /**
     * Convert a format, like "A4" or "100x200"
     */
    private function convertFormat(?string $format): string|array|null
    {
        if (($format !== null) && preg_match('/^([0-9]+)x([0-9]+)$/isU', $format, $match)) {
            return [(int) $match[1], (int) $match[2]];
        }

        return $format;
    }

    private function convertOrientation(string $orientation): ?string
    {
        switch (strtolower($orientation)) {
            case 'p':
            case 'portrait':
                return 'P';

            case 'l':
            case 'landscape':
            case 'paysage':
                return 'L';
        }

        return null;
    }

    /**
     * Get the background and the margins of the page
     */
    private function convertBackground(array $properties): array
    {
        $background = $this->convertBackgroundImage($properties);

        $sizes = [
            'top'    => $this->pdf->getH(),
            'bottom' => $this->pdf->getH(),
            'left'   => $this->pdf->getW(),
            'right'  => $this->pdf->getW(),
        ];
        foreach ($sizes as $side => $size) {
            $margin = $properties['back'.$side] ?? '0';
            if (preg_match('/^([0-9]*)$/isU', $margin)) {
                $margin .= 'mm';
            }
            $background[$side] = $this->cssConverter->convertToMM($margin, $size);
        }

        $background['color'] = null;
        if (isset($properties['backcolor'])) {
            $background['color'] = $this->cssConverter->convertBackgroundColor($properties['backcolor'], null);
        }

        return $background;
    }

    private function convertBackgroundImage(array $properties): array
    {
        $source = str_replace('&amp;', '&', $properties['backimg'] ?? '');
        if (!$source) {
            return [];
        }

        $infos = $this->imageLoader->getBackgroundImageSize($source);
        if ($infos === null) {
            return [];
        }

        $positionsX = ['left' => '0%', 'center' => '50%', 'right' => '100%'];
        $positionsY = ['top' => '0%', 'middle' => '50%', 'bottom' => '100%'];
        $posX = $properties['backimgx'] ?? 'center';
        $posY = $properties['backimgy'] ?? 'middle';

        return [
            'img'   => ['src' => $source, 'width' => $infos[0], 'height' => $infos[1]],
            'posX'  => $positionsX[$posX] ?? $posX,
            'posY'  => $positionsY[$posY] ?? $posY,
            'width' => $properties['backimgw'] ?? '100%', // 100% = page width
        ];
    }

    private function addDebugStep(int $number, bool $level): void
    {
        if ($this->debug !== null) {
            $this->debug->addStep('PAGE '.$number, $level);
        }
    }
}

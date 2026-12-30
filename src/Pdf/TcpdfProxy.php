<?php
/**
 * Html2Pdf Library - TcpdfProxy class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Pdf;

use DateTimeImmutable;
use Spipu\Html2Pdf\Exception\HtmlParsingException;
use TCPDF;

class TcpdfProxy extends TCPDF
{
    // used to make a radius with bezier : (4/3 * (sqrt(2) - 1))
    protected const float MY_ARC = 0.5522847498;

    // nb of segment to build an arc with bezier curv
    protected const int ARC_NB_SEGMENT = 8;

    protected DateTimeImmutable $generationDateTime;
    protected array $_transf = [];
    protected ?int $_myLastPageGroup = null;
    protected int $_myLastPageGroupNb = 0;
    // definition file of each font family added with a file, by family name
    protected array $regularFontFiles = [];
    // watermark to draw over the content at the end of the current page
    protected ?array $watermark = null;
    protected float $ws = 0.;

    /**
     * The sizes are always in mm, and the texts in UTF-8
     *
     * @param string $orientation page orientation, same as TCPDF
     * @param string|array $format format of the pages, same as TCPDF
     * @param int|null $pdfa PDF/A version (1 or 3), null for a standard PDF
     */
    public function __construct(
        string $orientation = 'P',
        string|array $format = 'A4',
        ?int $pdfa = null
    ) {
        parent::__construct($orientation, 'mm', $format, true, 'UTF-8', false, $pdfa);

        // init the specific parameters used by Html2Pdf
        $this->SetCreator(PDF_CREATOR);
        $this->SetAutoPageBreak(false, 0);
        $this->linestyleCap = '2 J';
        $this->setPrintHeader(false);
        $this->jpeg_quality = 90;

        // no "Powered by TCPDF" link at the bottom of the last page
        $this->tcpdflink = false;

        $this->setCellPaddings(0, 0, 0, 0);
        $this->setCellMargins(0, 0, 0, 0);
    }

    /**
     * Set the generation date and time of the document,
     * also used for the creation and modification dates of the PDF metadata
     */
    public function setGenerationDateTime(DateTimeImmutable $dateTime): void
    {
        $this->generationDateTime = $dateTime;
        $this->setDocCreationTimestamp($dateTime->getTimestamp());
        $this->setDocModificationTimestamp($dateTime->getTimestamp());
    }

    public function getGenerationDateTime(): DateTimeImmutable
    {
        return $this->generationDateTime;
    }

    /**
     * This function is call automatically by TCPDF at the end of a page
     * It takes no parameters
     */
    public function Footer(): void
    {
        if ($this->watermark !== null) {
            $this->drawWatermark($this->watermark);
        }
    }

    public function setWatermark(?array $watermark): void
    {
        $this->watermark = $watermark;
    }

    /**
     * Draw a watermark centered on the current page
     *
     * @param array{text: string, family: string, style: string, size: float, color: array, opacity: float, rotate: ?float} $watermark
     */
    public function drawWatermark(array $watermark): void
    {
        $positionX = $this->x;
        $positionY = $this->y;
        $centerX = $this->w / 2;
        $centerY = $this->h / 2;
        $angle = $watermark['rotate'] ?? rad2deg(atan($this->h / $this->w));

        $this->SetFont($watermark['family'], $watermark['style'], $watermark['size']);
        $this->SetTextColorArray($watermark['color']);
        $this->SetAlpha($watermark['opacity']);

        $width = $this->GetStringWidth($watermark['text']);
        // the middle of the capital letters on the center of the page: baseline at half of their height under it
        // (700 thousandths of the font size if the font does not give it, the usual value)
        $capHeight = (float) ($this->CurrentFont['desc']['CapHeight'] ?? 700) * $this->FontSize / 1000;
        $baseline = $centerY + $capHeight / 2;

        $this->StartTransform();
        $this->Rotate($angle, $centerX, $centerY);
        $this->Text($centerX - $width / 2, $baseline, $watermark['text'], 0, false, true, 0, 0, '', false, '', 0, false, 'L', 'T');
        $this->StopTransform();
        $this->SetAlpha(1.);

        $this->x = $positionX;
        $this->y = $positionY;
    }

    /**
     * after cloning an object, we do not want to clone all the front information
     * because it takes a lot a time and a lot of memory => we use reference
     */
    public function cloneFontFrom(TcpdfProxy $pdf): void
    {
        $this->n                = &$pdf->getN();
        $this->fonts            = &$pdf->getFonts();
        $this->FontFiles        = &$pdf->getFontFiles();
        $this->diffs            = &$pdf->getDiffs();
        $this->fontlist         = &$pdf->getFontList();
        $this->numfonts         = &$pdf->getNumFonts();
        $this->fontkeys         = &$pdf->getFontKeys();
        $this->font_obj_ids     = &$pdf->getFontObjIds();
        $this->annotation_fonts = &$pdf->getAnnotFonts();
        $this->regularFontFiles = &$pdf->getRegularFontFiles();
    }

    /**
     * multiple public accessor for some private attributes
     * used only by cloneFontFrom
     */
    public function &getFonts(): array
    {
        return $this->fonts;
    }
    public function &getFontFiles(): array
    {
        return $this->FontFiles;
    }
    public function &getDiffs(): array
    {
        return $this->diffs;
    }
    public function &getFontList(): array
    {
        return $this->fontlist;
    }
    public function &getNumFonts(): int
    {
        return $this->numfonts;
    }
    public function &getFontKeys(): array
    {
        return $this->fontkeys;
    }
    public function &getFontObjIds(): array
    {
        return $this->font_obj_ids;
    }
    public function &getAnnotFonts(): array
    {
        return $this->annotation_fonts;
    }
    public function &getN(): int
    {
        return $this->n;
    }
    public function &getRegularFontFiles(): array
    {
        return $this->regularFontFiles;
    }

    public function addFontFile(string $family, string $style, string $file): void
    {
        $this->AddFont($family, $style, $file);
        if (($file !== '') && ($style === '')) {
            $this->regularFontFiles[strtolower($family)] = $file;
        }
    }

    /**
     * Definition file of the regular style of an added font, to use when its bold or italic style was not added
     * (TCPDF looks for the missing style only in its own font directory)
     */
    public function getMissingStyleFontFile(string $family, string $style): string
    {
        if (($style === '') || $this->isLoadedFont($family . $style)) {
            return '';
        }

        return $this->regularFontFiles[$family] ?? '';
    }

    public function isLoadedFont(string $fontKey): bool
    {
        if (isset($this->fonts[$fontKey])) {
            return true;
        }

        if (isset($this->CoreFonts[$fontKey])) {
            return true;
        }

        return false;
    }

    /**
     * Appearance of a text field or of a list, to give to TCPDF in the "ap" option.
     * TCPDF writes the text at the top of the field, without border nor background, and all the options of a
     * drop-down list: the viewers that use the appearance displayed the fields badly.
     * The text is centered vertically on one line if $isOneLine, else it starts at the top. Same template code as TCPDF
     *
     * @param float $width width of the field, in mm
     * @param float $height height of the field, in mm
     * @param string $text text to write, in UTF-8
     * @param array $style style of the field, see Css::getFormStyle
     * @param bool $isOneLine true to center the text vertically on one line
     * @param array $selectedLines lines of the text to highlight: the selected options of a list
     */
    public function getFieldAppearance(
        float $width,
        float $height,
        string $text,
        array $style,
        bool $isOneLine,
        array $selectedLines = []
    ): array {
        $style = array_merge($this->getFormDefaultProp(), $style);
        $fontStyle = sprintf('/F%d %F Tf %s', $this->CurrentFont['i'], $this->FontSizePt, $this->TextColor);
        $lineWidth = $style['lineWidth'] / $this->k;
        $padding = ($style['lineWidth'] + 2.) / $this->k;
        $align = ['center' => 'C', 'right' => 'R'][$style['alignment'] ?? ''] ?? 'L';

        $templateId = $this->startTemplate($width, $height, false);
        $this->Rect(
            $lineWidth / 2.,
            $lineWidth / 2.,
            $width - $lineWidth,
            $height - $lineWidth,
            (($lineWidth > 0.) ? 'DF' : 'F'),
            ['all' => ['width' => $lineWidth, 'color' => $style['strokeColor'], 'dash' => (($style['borderStyle'] === 'dashed') ? 3 : 0)]],
            $style['fillColor']
        );
        $lineHeight = $this->getCellHeight($this->FontSize, false);
        foreach ($selectedLines as $line) {
            $color = array_map(static fn ($fill, $stroke): float => ($fill + $stroke) / 2., $style['fillColor'], $style['strokeColor']);
            $this->Rect($lineWidth, $padding + $line * $lineHeight, $width - 2. * $lineWidth, $lineHeight, 'F', [], $color);
        }
        if ($isOneLine) {
            $this->SetXY($padding, 0.);
            $this->Cell($width - 2. * $padding, $height, $text, 0, 0, $align, false, '', 0, false, 'T', 'M');
        }
        if (!$isOneLine) {
            $this->MultiCell($width - 2. * $padding, $height - 2. * $padding, $text, 0, $align, false, 0, $padding, $padding);
        }
        $this->endTemplate();
        --$this->n;
        $content = $this->xobjects[$templateId]['outdata'];
        unset($this->xobjects[$templateId]);

        return ['n' => '/Tx BMC q '.$fontStyle.' '.$content.'Q EMC'];
    }

    public function getWordSpacing(): float
    {
        return $this->ws;
    }

    public function setWordSpacing(float $ws = 0.): void
    {
        $this->ws = $ws;
        $this->_out(sprintf('%.3F Tw', $ws*$this->k));
    }

    /**
     * start to use a rectangular Cliping Path with radius corners
     *
     * @param float|null $x position of the left side, in mm, null to have no path
     * @param float|null $y position of the top side, in mm
     * @param float|null $w width, in mm
     * @param float|null $h height, in mm
     * @param array|null $cornerTL horizontal and vertical radius of the top left corner, null for a square corner
     * @param array|null $cornerTR the ones of the top right corner
     * @param array|null $cornerBL the ones of the bottom left corner
     * @param array|null $cornerBR the ones of the bottom right corner
     */
    public function clippingPathStart(
        ?float $x = null,
        ?float $y = null,
        ?float $w = null,
        ?float $h = null,
        ?array $cornerTL = null,
        ?array $cornerTR = null,
        ?array $cornerBL = null,
        ?array $cornerBR = null
    ): void {
        $path = '';

        // if we have the position and the size of the rectangle, we can proceed
        if ($x !== null && $y !== null && $w !== null && $h !== null) {
            // the positions of the rectangle's corners
            $x1 = $x*$this->k;
            $y1 = ($this->h-$y)*$this->k;

            $x2 = ($x+$w)*$this->k;
            $y2 = ($this->h-$y)*$this->k;

            $x3 = ($x+$w)*$this->k;
            $y3 = ($this->h-$y-$h)*$this->k;

            $x4 = $x*$this->k;
            $y4 = ($this->h-$y-$h)*$this->k;

            // if we have at least one radius corner, then we proceed to a specific path, else it is just a rectangle
            if ($cornerTL || $cornerTR || $cornerBL || $cornerBR) {
                // prepare the radius values
                if ($cornerTL) {
                    $cornerTL[0] = $cornerTL[0]*$this->k;
                    $cornerTL[1] =-$cornerTL[1]*$this->k;
                }
                if ($cornerTR) {
                    $cornerTR[0] = $cornerTR[0]*$this->k;
                    $cornerTR[1] =-$cornerTR[1]*$this->k;
                }
                if ($cornerBL) {
                    $cornerBL[0] = $cornerBL[0]*$this->k;
                    $cornerBL[1] =-$cornerBL[1]*$this->k;
                }
                if ($cornerBR) {
                    $cornerBR[0] = $cornerBR[0]*$this->k;
                    $cornerBR[1] =-$cornerBR[1]*$this->k;
                }

                // if TL radius then specific start else (X1,Y1)
                if ($cornerTL) {
                    $path.= sprintf('%.2F %.2F m ', $x1+$cornerTL[0], $y1);
                } else {
                    $path.= sprintf('%.2F %.2F m ', $x1, $y1);
                }

                // if TR radius then line + arc, else line to (X2,Y2)
                if ($cornerTR) {
                    $xt1 = ($x2-$cornerTR[0])+$cornerTR[0]*self::MY_ARC;
                    $yt1 = ($y2+$cornerTR[1])-$cornerTR[1];
                    $xt2 = ($x2-$cornerTR[0])+$cornerTR[0];
                    $yt2 = ($y2+$cornerTR[1])-$cornerTR[1]*self::MY_ARC;

                    $path.= sprintf('%.2F %.2F l ', $x2-$cornerTR[0], $y2);
                    $path.= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $xt1, $yt1, $xt2, $yt2, $x2, $y2+$cornerTR[1]);
                } else {
                    $path.= sprintf('%.2F %.2F l ', $x2, $y2);
                }

                // if BR radius then line + arc, else line to (X3, Y3)
                if ($cornerBR) {
                    $xt1 = ($x3-$cornerBR[0])+$cornerBR[0];
                    $yt1 = ($y3-$cornerBR[1])+$cornerBR[1]*self::MY_ARC;
                    $xt2 = ($x3-$cornerBR[0])+$cornerBR[0]*self::MY_ARC;
                    $yt2 = ($y3-$cornerBR[1])+$cornerBR[1];

                    $path.= sprintf('%.2F %.2F l ', $x3, $y3-$cornerBR[1]);
                    $path.= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $xt1, $yt1, $xt2, $yt2, $x3-$cornerBR[0], $y3);
                } else {
                    $path.= sprintf('%.2F %.2F l ', $x3, $y3);
                }

                // if BL radius then line + arc, else line to (X4, Y4)
                if ($cornerBL) {
                    $xt1 = ($x4+$cornerBL[0])-$cornerBL[0]*self::MY_ARC;
                    $yt1 = ($y4-$cornerBL[1])+$cornerBL[1];
                    $xt2 = ($x4+$cornerBL[0])-$cornerBL[0];
                    $yt2 = ($y4-$cornerBL[1])+$cornerBL[1]*self::MY_ARC;

                    $path.= sprintf('%.2F %.2F l ', $x4+$cornerBL[0], $y4);
                    $path.= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $xt1, $yt1, $xt2, $yt2, $x4, $y4-$cornerBL[1]);
                } else {
                    $path.= sprintf('%.2F %.2F l ', $x4, $y4);
                }

                // if RL radius then line + arc
                if ($cornerTL) {
                    $xt1 = ($x1+$cornerTL[0])-$cornerTL[0];
                    $yt1 = ($y1+$cornerTL[1])-$cornerTL[1]*self::MY_ARC;
                    $xt2 = ($x1+$cornerTL[0])-$cornerTL[0]*self::MY_ARC;
                    $yt2 = ($y1+$cornerTL[1])-$cornerTL[1];

                    $path.= sprintf('%.2F %.2F l ', $x1, $y1+$cornerTL[1]);
                    $path.= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $xt1, $yt1, $xt2, $yt2, $x1+$cornerTL[0], $y1);
                }
            } else {
                $path.= sprintf('%.2F %.2F m ', $x1, $y1);
                $path.= sprintf('%.2F %.2F l ', $x2, $y2);
                $path.= sprintf('%.2F %.2F l ', $x3, $y3);
                $path.= sprintf('%.2F %.2F l ', $x4, $y4);
            }

            // close the path
            $path.= ' h W n';
        }

        // using the path as a clipping path
        $this->_out('q '.$path.' ');
    }

    /**
     * stop to use the Clipping Path
     */
    public function clippingPathStop(): void
    {
        $this->_out(' Q');
    }

    /**
     * draw a filled corner of a border with a external and a internal radius
     *         /--------+ ext2
     *        /         |
     *       /  /-------+ int2
     *      /  /
     *      | /
     *      | |
     *      | |
     * ext1 +-+ int1        + cen
     */
    public function drawCurve(
        float $ext1X,
        float $ext1Y,
        float $ext2X,
        float $ext2Y,
        float $int1X,
        float $int1Y,
        float $int2X,
        float $int2Y,
        float $cenX,
        float $cenY
    ): void {
        // prepare the coordinates
        $ext1X = $ext1X*$this->k;
        $ext2X = $ext2X*$this->k;
        $int1X = $int1X*$this->k;
        $int2X = $int2X*$this->k;
        $cenX  = $cenX*$this->k;

        $ext1Y = ($this->h-$ext1Y)*$this->k;
        $ext2Y = ($this->h-$ext2Y)*$this->k;
        $int1Y = ($this->h-$int1Y)*$this->k;
        $int2Y = ($this->h-$int2Y)*$this->k;
        $cenY  = ($this->h-$cenY) *$this->k;

        $path = '';

        if ($ext1X-$cenX !== 0.) {
            $xt1 = $cenX+($ext1X-$cenX);
            $yt1 = $cenY+($ext2Y-$cenY)*self::MY_ARC;
            $xt2 = $cenX+($ext1X-$cenX)*self::MY_ARC;
            $yt2 = $cenY+($ext2Y-$cenY);
        } else {
            $xt1 = $cenX+($ext2X-$cenX)*self::MY_ARC;
            $yt1 = $cenY+($ext1Y-$cenY);
            $xt2 = $cenX+($ext2X-$cenX);
            $yt2 = $cenY+($ext1Y-$cenY)*self::MY_ARC;
        }
        $path.= sprintf('%.2F %.2F m ', $ext1X, $ext1Y);
        $path.= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $xt1, $yt1, $xt2, $yt2, $ext2X, $ext2Y);

        if ($int1X-$cenX !== 0.) {
            $xt1 = $cenX+($int1X-$cenX)*self::MY_ARC;
            $yt1 = $cenY+($int2Y-$cenY);
            $xt2 = $cenX+($int1X-$cenX);
            $yt2 = $cenY+($int2Y-$cenY)*self::MY_ARC;
        } else {
            $xt1 = $cenX+($int2X-$cenX);
            $yt1 = $cenY+($int1Y-$cenY)*self::MY_ARC;
            $xt2 = $cenX+($int2X-$cenX)*self::MY_ARC;
            $yt2 = $cenY+($int1Y-$cenY);
        }
        $path.= sprintf('%.2F %.2F l ', $int2X, $int2Y);
        $path.= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $xt1, $yt1, $xt2, $yt2, $int1X, $int1Y);

        // draw the curve
        $this->_out($path . 'f');
    }

    /**
     * draw a filled corner of a border with only a external radius
     *         /--+ ext2
     *        /   |
     *       /    |
     *      /     |
     *      |     |
     *      |     |
     *      |     |
     * ext1 +-----+ int      + cen
     */
    public function drawCorner(
        float $ext1X,
        float $ext1Y,
        float $ext2X,
        float $ext2Y,
        float $intX,
        float $intY,
        float $cenX,
        float $cenY
    ): void {
        // prepare the coordinates
        $ext1X = $ext1X*$this->k;
        $ext2X = $ext2X*$this->k;
        $intX  = $intX*$this->k;
        $cenX  = $cenX*$this->k;

        $ext1Y = ($this->h-$ext1Y)*$this->k;
        $ext2Y = ($this->h-$ext2Y)*$this->k;
        $intY  = ($this->h-$intY)*$this->k;
        $cenY  = ($this->h-$cenY)*$this->k;

        $path = '';

        if ($ext1X-$cenX !== 0.) {
            $xt1 = $cenX+($ext1X-$cenX);
            $yt1 = $cenY+($ext2Y-$cenY)*self::MY_ARC;
            $xt2 = $cenX+($ext1X-$cenX)*self::MY_ARC;
            $yt2 = $cenY+($ext2Y-$cenY);
        } else {
            $xt1 = $cenX+($ext2X-$cenX)*self::MY_ARC;
            $yt1 = $cenY+($ext1Y-$cenY);
            $xt2 = $cenX+($ext2X-$cenX);
            $yt2 = $cenY+($ext1Y-$cenY)*self::MY_ARC;
        }
        $path.= sprintf('%.2F %.2F m ', $ext1X, $ext1Y);
        $path.= sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $xt1, $yt1, $xt2, $yt2, $ext2X, $ext2Y);
        $path.= sprintf('%.2F %.2F l ', $intX, $intY);
        $path.= sprintf('%.2F %.2F l ', $ext1X, $ext1Y);

        // draw the curve
        $this->_out($path . 'f');
    }

    public function startTransform(): void
    {
        $this->_out('q');
    }

    public function stopTransform(): void
    {
        $this->_out('Q');
    }

    public function setTranslate(float $xT, float $yT): void
    {
        // Matrix for Translate
        $tm[0]=1;
        $tm[1]=0;
        $tm[2]=0;
        $tm[3]=1;
        $tm[4]=$xT*$this->k;
        $tm[5]=-$yT*$this->k;

        // apply the Transform Matric
        $this->_out(sprintf('%.3F %.3F %.3F %.3F %.3F %.3F cm', $tm[0], $tm[1], $tm[2], $tm[3], $tm[4], $tm[5]));
    }

    public function setRotation(float $angle, ?float $xC = null, ?float $yC = null): void
    {
        // if no center, rotate around the current position
        if ($xC === null) {
            $xC = (float) $this->x;
        }
        if ($yC === null) {
            $yC = (float) $this->y;
        }

        // prepare the coordinate
        $yC=($this->h-$yC)*$this->k;
        $xC*=$this->k;

        // Matrix for Rotate
        $tm[0]=cos(deg2rad($angle));
        $tm[1]=sin(deg2rad($angle));
        $tm[2]=-$tm[1];
        $tm[3]=$tm[0];
        $tm[4]=$xC+$tm[1]*$yC-$tm[0]*$xC;
        $tm[5]=$yC-$tm[0]*$yC-$tm[1]*$xC;

        // apply the Transform Matric
        $this->_out(sprintf('%.3F %.3F %.3F %.3F %.3F %.3F cm', $tm[0], $tm[1], $tm[2], $tm[3], $tm[4], $tm[5]));
    }

    /**
     * we redefine the original SetX method, because we don't want the automatic treatment.
     * It is Html2Pdf that make the treatment.
     * If language is RTL direction this method will call to parent (TCPDF class).
     *
     * @param float   $x
     * @param boolean $rtloff
     */
    public function SetX($x, $rtloff = false): void
    {
        if (!$rtloff && $this->rtl) {
            parent::SetX($x, $rtloff);
            return;
        }

        $this->x=$x;
    }

    /**
     * we redefine the original SetY method, because we don't want the automatic treatment.
     * It is Html2Pdf that make the treatment.
     * If language is RTL direction this method will call to parent (TCPDF class).
     *
     * @param float   $y
     * @param boolean $resetx Reset the X position
     * @param boolean $rtloff
     */
    public function SetY($y, $resetx = true, $rtloff = false): void
    {
        if (!$rtloff && $this->rtl) {
            parent::SetY($y, $resetx, $rtloff);
            return;
        }

        if ($resetx) {
            $this->x=$this->lMargin;
        }

        $this->y=$y;
    }

    /**
     * we redefine the original SetXY method, because we don't want the automatic treatment.
     * It is Html2Pdf that make the treatment.
     * If language is RTL direction this method will call to parent (TCPDF class).
     *
     * @param float $x
     * @param float $y
     * @param boolean $rtloff
     */
    public function SetXY($x, $y, $rtloff = false): void
    {
        if (!$rtloff && $this->rtl) {
            parent::SetXY($x, $y, $rtloff);
            return;
        }

        $this->x=$x;
        $this->y=$y;
    }

    /**
     * multiple public accessor because Html2Pdf need to use TCPDF without being a extend of it
     */
    public function getK(): float
    {
        return $this->k;
    }
    public function getW(): float
    {
        return $this->w;
    }
    public function getH(): float
    {
        return $this->h;
    }
    public function getlMargin(): float
    {
        return $this->lMargin;
    }
    public function getrMargin(): float
    {
        return $this->rMargin;
    }
    public function gettMargin(): float
    {
        return $this->tMargin;
    }
    public function getbMargin(): float
    {
        return $this->bMargin;
    }

    /**
     * SVG - Convert a SVG Style in PDF Style
     *
     * @param array $styles SVG style, see Css::getSvgStyle
     *
     * @return string F to fill, D to draw the outline, N to draw nothing, empty if there is no style
     */
    public function svgSetStyle(array $styles): string
    {
        $style = '';

        if (isset($styles['fill'][0])) {
            $this->SetFillColorArray($styles['fill']);
            $style .= 'F';
        }

        if (isset($styles['stroke'][0]) && $styles['stroke-width']) {
            $this->SetDrawColorArray($styles['stroke']);
            $this->SetLineWidth($styles['stroke-width']);
            $style .= 'D';
        }

        // the opacity of the previous shape must not be kept
        $opacity = $styles['fill-opacity'] ?? 1.;
        if ((float) $this->getAlpha()['ca'] !== $opacity) {
            $this->SetAlpha(1., 'Normal', $opacity);
        }

        if (($style === '') && (($styles['fill'] !== null) || ($styles['stroke'] !== null))) {
            return 'N';
        }

        return $style;
    }

    /**
     * SVG - end the current path
     *
     * @param string $style see svgSetStyle
     */
    private function svgEndPath(string $style): void
    {
        $operators = ['F' => 'f', 'FD' => 'B', 'N' => 'n'];

        $this->_out($operators[$style] ?? 'S');
    }

    /**
     * SVG - make a Rectangle
     *
     * @param float $x position of the left side, in mm
     * @param float $y position of the top side, in mm
     * @param float $w width, in mm
     * @param float $h height, in mm
     * @param string $style see svgSetStyle
     */
    public function svgRect(float $x, float $y, float $w, float $h, string $style): void
    {
        // prepare the 4 corners
        $x1=$x;
        $x2=$x+$w;
        $x3=$x+$w;
        $x4=$x;

        $y1=$y;
        $y2=$y;
        $y3=$y+$h;
        $y4=$y+$h;

        $this->_Point($x1, $y1, true);
        $this->_Line($x2, $y2, true);
        $this->_Line($x3, $y3, true);
        $this->_Line($x4, $y4, true);
        $this->_Line($x1, $y1, true);
        $this->svgEndPath($style);
    }

    /**
     * SVG - make a Line
     *
     * @param float $x1 horizontal position of the start, in mm
     * @param float $y1 vertical position of the start, in mm
     * @param float $x2 horizontal position of the end, in mm
     * @param float $y2 vertical position of the end, in mm
     * @param string $style see svgSetStyle
     */
    public function svgLine(float $x1, float $y1, float $x2, float $y2, string $style): void
    {
        $this->_Point($x1, $y1, true);
        $this->_Line($x2, $y2, true);
        $this->svgEndPath($style);
    }

    /**
     * SVG - make a Ellipse
     *
     * @param float $x0 horizontal position of the center, in mm
     * @param float $y0 vertical position of the center, in mm
     * @param float $rx horizontal radius, in mm
     * @param float $ry vertical radius, in mm
     * @param string $style see svgSetStyle
     */
    public function svgEllipse(float $x0, float $y0, float $rx, float $ry, string $style): void
    {
        $this->_Arc($x0, $y0, $rx, $ry, 0., 2*M_PI, 0., true, true);
        $this->svgEndPath($style);
    }

    /**
     * SVG - make an advanced polygon
     *
     * @param array $actions actions to draw, like in the d attribute of a path tag
     * @param string $style see svgSetStyle
     */
    public function svgPolygon(array $actions, string $style): void
    {
        // start of the current path, last point, and direction point of the last curve
        $startX = $startY = 0.;
        $x = $y = 0.;
        $directionX = $directionY = 0.;
        $lastType = '';

        foreach ($actions as $action) {
            // in lower case, the positions start from the last point
            $type = strtoupper($action[0]);
            $isRelative = ($type !== $action[0]);
            $fromX = ($isRelative ? $x : 0.);
            $fromY = ($isRelative ? $y : 0.);

            switch ($type) {
                // start a path
                case 'M':
                    $x = $startX = $fromX + $action[1];
                    $y = $startY = $fromY + $action[2];
                    $this->_Point($x, $y, true);
                    break;

                // close the path
                case 'Z':
                    $x = $startX;
                    $y = $startY;
                    $this->_Line($x, $y, true);
                    break;

                case 'L':
                    $x = $fromX + $action[1];
                    $y = $fromY + $action[2];
                    $this->_Line($x, $y, true);
                    break;

                // horizontal line
                case 'H':
                    $x = $fromX + $action[1];
                    $this->_Line($x, $y, true);
                    break;

                // vertical line
                case 'V':
                    $y = $fromY + $action[1];
                    $this->_Line($x, $y, true);
                    break;

                case 'A':
                    [, $rx, $ry, $angle, $isLarge, $isClockwise] = $action;
                    $endX = $fromX + $action[6];
                    $endY = $fromY + $action[7];
                    $this->svgArc($x, $y, $endX, $endY, $rx, $ry, $angle, (bool) $isLarge, (bool) $isClockwise);
                    $x = $endX;
                    $y = $endY;
                    break;

                // bezier curve
                case 'C':
                    $x1 = $fromX + $action[1];
                    $y1 = $fromY + $action[2];
                    $directionX = $fromX + $action[3];
                    $directionY = $fromY + $action[4];
                    $x = $fromX + $action[5];
                    $y = $fromY + $action[6];
                    $this->_Curve($x1, $y1, $directionX, $directionY, $x, $y, true);
                    break;

                // bezier curve that continues the previous one: its first direction point is the opposite of the last one
                case 'S':
                    $isContinued = in_array($lastType, ['C', 'S'], true);
                    $x1 = ($isContinued ? 2. * $x - $directionX : $x);
                    $y1 = ($isContinued ? 2. * $y - $directionY : $y);
                    $directionX = $fromX + $action[1];
                    $directionY = $fromY + $action[2];
                    $x = $fromX + $action[3];
                    $y = $fromY + $action[4];
                    $this->_Curve($x1, $y1, $directionX, $directionY, $x, $y, true);
                    break;

                // bezier curve with only one direction point
                case 'Q':
                    $directionX = $fromX + $action[1];
                    $directionY = $fromY + $action[2];
                    $this->svgQuadraticCurve($x, $y, $directionX, $directionY, $fromX + $action[3], $fromY + $action[4]);
                    $x = $fromX + $action[3];
                    $y = $fromY + $action[4];
                    break;

                // the same, that continues the previous one
                case 'T':
                    $isContinued = in_array($lastType, ['Q', 'T'], true);
                    $directionX = ($isContinued ? 2. * $x - $directionX : $x);
                    $directionY = ($isContinued ? 2. * $y - $directionY : $y);
                    $this->svgQuadraticCurve($x, $y, $directionX, $directionY, $fromX + $action[1], $fromY + $action[2]);
                    $x = $fromX + $action[1];
                    $y = $fromY + $action[2];
                    break;

                default:
                    $e = new HtmlParsingException('SVG Path Error : ['.$action[0].'] is unknown');
                    $e->setInvalidTag('POLYGON');
                    throw $e;
            }

            $lastType = $type;
        }

        // finish the path
        $this->svgEndPath($style);
    }

    /**
     * SVG - go to a point
     *
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param bool $trans true to apply the current transformation
     */
    protected function _Point(float $x, float $y, bool $trans = false): void
    {
        if ($trans) {
            $this->ptTransform($x, $y);
        }

        $this->_out(sprintf('%.2F %.2F m', $x, $y));
    }

    /**
     * SVG - make a line from the last point to (x,y)
     *
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param bool $trans true to apply the current transformation
     */
    protected function _Line(float $x, float $y, bool $trans = false): void
    {
        if ($trans) {
            $this->ptTransform($x, $y);
        }

        $this->_out(sprintf('%.2F %.2F l', $x, $y));
    }

    /**
     * SVG - make a bezier curve from the last point to (xf,yf), with the 2 direction points (x1,y1) and (x2,y2)
     *
     * @param float $x1 horizontal position of the first direction point
     * @param float $y1 vertical position of the first direction point
     * @param float $x2 horizontal position of the second direction point
     * @param float $y2 vertical position of the second direction point
     * @param float $xf horizontal position of the end
     * @param float $yf vertical position of the end
     * @param bool $trans true to apply the current transformation
     */
    protected function _Curve(float $x1, float $y1, float $x2, float $y2, float $xf, float $yf, bool $trans = false): void
    {
        if ($trans) {
            $this->ptTransform($x1, $y1);
            $this->ptTransform($x2, $y2);
            $this->ptTransform($xf, $yf);
        }
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1, $y1, $x2, $y2, $xf, $yf));
    }

    /**
     * SVG - bezier curve with only one direction point: a PDF needs two of them
     *
     * @param float $startX horizontal position of the start, in mm
     * @param float $startY vertical position of the start, in mm
     * @param float $directionX horizontal position of the direction point, in mm
     * @param float $directionY vertical position of the direction point, in mm
     * @param float $endX horizontal position of the end, in mm
     * @param float $endY vertical position of the end, in mm
     */
    private function svgQuadraticCurve(
        float $startX,
        float $startY,
        float $directionX,
        float $directionY,
        float $endX,
        float $endY
    ): void {
        $this->_Curve(
            $startX + ($directionX - $startX) * 2. / 3.,
            $startY + ($directionY - $startY) * 2. / 3.,
            $endX + ($directionX - $endX) * 2. / 3.,
            $endY + ($directionY - $endY) * 2. / 3.,
            $endX,
            $endY,
            true
        );
    }

    /**
     * SVG - make a arc with Center, Radius, from angleBegin to angleEnd
     *
     * @param float $xc horizontal position of the center
     * @param float $yc vertical position of the center
     * @param float $rx horizontal radius
     * @param float $ry vertical radius
     * @param float $angleBegin angle of the start, in radians
     * @param float $angleEnd angle of the end, in radians
     * @param float $rotation rotation of the ellipse around its center, in radians
     * @param bool $drawFirst true to add the first point
     * @param bool $trans true to apply the current transformation
     */
    protected function _Arc(
        float $xc,
        float $yc,
        float $rx,
        float $ry,
        float $angleBegin,
        float $angleEnd,
        float $rotation = 0.,
        bool $drawFirst = true,
        bool $trans = false
    ): void {
        // cut in segment to convert in berize curv
        $dt = ($angleEnd - $angleBegin)/self::ARC_NB_SEGMENT;
        $dtm = $dt/3;

        $cos = cos($rotation);
        $sin = sin($rotation);

        // position on the arc, and direction of the arc at this position
        $getPoint = static fn (float $angle): array => [
            $xc + $rx * cos($angle) * $cos - $ry * sin($angle) * $sin,
            $yc + $rx * cos($angle) * $sin + $ry * sin($angle) * $cos,
            -$rx * sin($angle) * $cos - $ry * cos($angle) * $sin,
            -$rx * sin($angle) * $sin + $ry * cos($angle) * $cos,
        ];

        [$a0, $b0, $c0, $d0] = $getPoint($angleBegin);

        // if drawFirst => draw the first point
        if ($drawFirst) {
            $this->_Point($a0, $b0, $trans);
        }

        // foreach segment
        for ($i = 1; $i <= self::ARC_NB_SEGMENT; $i++) {
            [$a1, $b1, $c1, $d1] = $getPoint(($i * $dt) + $angleBegin);

            // make the bezier curv
            $this->_Curve(
                $a0 + ($c0 * $dtm),
                $b0 + ($d0 * $dtm),
                $a1 - ($c1 * $dtm),
                $b1 - ($d1 * $dtm),
                $a1,
                $b1,
                $trans
            );

            [$a0, $b0, $c0, $d0] = [$a1, $b1, $c1, $d1];
        }
    }

    /**
     * SVG - arc between two points. The calculation is the one of the SVG specification, appendix "Elliptical arc"
     *
     * @param float $startX horizontal position of the start, in mm
     * @param float $startY vertical position of the start, in mm
     * @param float $endX horizontal position of the end, in mm
     * @param float $endY vertical position of the end, in mm
     * @param float $rx horizontal radius, in mm
     * @param float $ry vertical radius, in mm
     * @param float $angle rotation of the ellipse, in degrees
     * @param bool $isLarge true for the longest of the two arcs of the ellipse
     * @param bool $isClockwise direction of the arc
     */
    private function svgArc(
        float $startX,
        float $startY,
        float $endX,
        float $endY,
        float $rx,
        float $ry,
        float $angle,
        bool $isLarge,
        bool $isClockwise
    ): void {
        $rx = abs($rx);
        $ry = abs($ry);
        if (($rx === 0.) || ($ry === 0.) || (($startX === $endX) && ($startY === $endY))) {
            $this->_Line($endX, $endY, true);
            return;
        }

        $rotation = deg2rad($angle);
        $cos = cos($rotation);
        $sin = sin($rotation);

        // start of the arc, from the middle of the two points and without the rotation, for a circle with a radius of 1
        $middleX = ($startX - $endX) / 2.;
        $middleY = ($startY - $endY) / 2.;
        $x = ($cos * $middleX + $sin * $middleY) / $rx;
        $y = ($cos * $middleY - $sin * $middleX) / $ry;

        // the ellipse is enlarged if it is too small to join the two points
        $distance = $x * $x + $y * $y;
        if ($distance > 1.) {
            $scale = sqrt($distance);
            $rx *= $scale;
            $ry *= $scale;
            $x /= $scale;
            $y /= $scale;
            $distance = 1.;
        }

        $ratio = sqrt((1. - $distance) / $distance);
        if ($isLarge === $isClockwise) {
            $ratio = -$ratio;
        }
        $centerX = $ratio * $y;
        $centerY = -$ratio * $x;

        $angleBegin = atan2($y - $centerY, $x - $centerX);
        $angleEnd = atan2(-$y - $centerY, -$x - $centerX);
        if ($isClockwise && ($angleEnd < $angleBegin)) {
            $angleEnd += 2. * M_PI;
        }
        if (!$isClockwise && ($angleEnd > $angleBegin)) {
            $angleEnd -= 2. * M_PI;
        }

        $this->_Arc(
            $cos * $centerX * $rx - $sin * $centerY * $ry + ($startX + $endX) / 2.,
            $sin * $centerX * $rx + $cos * $centerY * $ry + ($startY + $endY) / 2.,
            $rx,
            $ry,
            $angleBegin,
            $angleEnd,
            $rotation,
            false,
            true
        );
    }

    /**
     * SVG - transform the point (reference)
     *
     * @param float $x horizontal position, replaced by the new one
     * @param float $y vertical position, replaced by the new one
     * @param bool $trans true to convert the position into the unit of the PDF
     */
    public function ptTransform(float &$x, float &$y, bool $trans = true): void
    {
        // load the last Transfomation Matrix
        $nb = count($this->_transf);
        if ($nb) {
            $m = $this->_transf[$nb-1];
        } else {
            $m = [1,0,0,1,0,0];
        }

        // apply the Transformation Matrix
        [$x, $y] = [($x*$m[0]+$y*$m[2]+$m[4]), ($x*$m[1]+$y*$m[3]+$m[5])];

        // if true => convert into PDF unit
        if ($trans) {
            $x = $x*$this->k;
            $y = ($this->h-$y)*$this->k;
        }
    }

    /**
     * SVG - add a transformation Matric
     *
     * @param array|null $n matrix of the transformation, null for no change
     */
    public function doTransform(?array $n = null): void
    {
        // get the last Transformation Matrix
        $nb = count($this->_transf);
        if ($nb) {
            $m = $this->_transf[$nb-1];
        } else {
            $m = [1,0,0,1,0,0];
        }

        // if no transform, get the Identity Matrix
        if (!$n) {
            $n = [1,0,0,1,0,0];
        }

        // create the new Transformation Matrix
        $this->_transf[] = [
            $m[0]*$n[0]+$m[2]*$n[1],
            $m[1]*$n[0]+$m[3]*$n[1],
            $m[0]*$n[2]+$m[2]*$n[3],
            $m[1]*$n[2]+$m[3]*$n[3],
            $m[0]*$n[4]+$m[2]*$n[5]+$m[4],
            $m[1]*$n[4]+$m[3]*$n[5]+$m[5]
        ];
    }

    /**
     * SVG - remove a transformation Matric
     */
    public function undoTransform(): void
    {
        array_pop($this->_transf);
    }

    /**
     * Convert a Html2Pdf barcode in a TCPDF barcode
     *
     * @param string $code code to print
     * @param string $type type of the barcode, see tcpdf/barcodes.php for the supported formats
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param float $w width, in mm
     * @param float $h height, in mm
     * @param float|null $labelFontsize font size of the label, null for no label
     * @param array $color color of the bars
     * @param string $dimension 1D or 2D
     */
    public function myBarcode(
        string $code,
        string $type,
        float $x,
        float $y,
        float $w,
        float $h,
        ?float $labelFontsize,
        array $color,
        string $dimension = '1D'
    ): array {
        $style = [
            'position' => 'S',
            'text' => (bool) $labelFontsize,
            'fgcolor' => $color,
            'bgcolor' => false,
        ];

        // build the barcode
        if ($dimension === '2D') {
            // PDF417, DATAMATRIX ...
            $this->write2DBarcode($code, $type, $x, $y, $w, $h, $style, 'N');
        } else {
            $this->write1DBarcode($code, $type, $x, $y, $w, $h, '', $style, 'N');
        }

        // it Label => add the FontSize to the height
        if ($labelFontsize) {
            $h+= $labelFontsize;
        }

        return [$w, $h];
    }

    /**
     * Get the bookmarks of the document (t: title, l: level, p: page number)
     */
    public function getOutlines(): array
    {
        return $this->outlines;
    }

    /**
     * Returns the string alias used for the total number of pages.
     *
     * @see TCPDF::getAliasNbPages(), TCPDF::getPageGroupAlias()
     */
    public function getMyAliasNbPages(): string
    {
        if ($this->_myLastPageGroupNb === 0) {
            return $this->getAliasNbPages();
        } else {
            $old = $this->currpagegroup;
            $this->currpagegroup = '{nb'.$this->_myLastPageGroupNb.'}';
            $new = $this->getPageGroupAlias();
            $this->currpagegroup = $old;

            return $new;
        }
    }

    /**
     * Returns the current page number.
     */
    public function getMyNumPage(?int $page = null): int
    {
        if ($page === null) {
            $page = $this->page;
        }

        if ($this->_myLastPageGroupNb === 0) {
            return $page;
        } else {
            return $page-$this->_myLastPageGroup;
        }
    }

    /**
     * Start a new group of pages
     *
     * @see tcpdf::startPageGroup
     */
    public function myStartPageGroup(): void
    {
        $this->_myLastPageGroup = $this->page-1;
        $this->_myLastPageGroupNb++;
    }

    public function getMyLastPageGroup(): ?int
    {
        return $this->_myLastPageGroup;
    }

    public function setMyLastPageGroup(?int $myLastPageGroup): void
    {
        $this->_myLastPageGroup = $myLastPageGroup;
    }

    public function getMyLastPageGroupNb(): int
    {
        return $this->_myLastPageGroupNb;
    }

    public function setMyLastPageGroupNb(int $myLastPageGroupNb): void
    {
        $this->_myLastPageGroupNb = $myLastPageGroupNb;
    }
}

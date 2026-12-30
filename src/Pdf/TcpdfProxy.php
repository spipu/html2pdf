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
use TCPDF;

class TcpdfProxy extends TCPDF
{
    // used to make a radius with bezier : (4/3 * (sqrt(2) - 1))
    protected const float MY_ARC = 0.5522847498;

    protected DateTimeImmutable $generationDateTime;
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
     * @param array{text: string, family: string, style: string, size: float, color: array, opacity: float, rotate: ?float} $watermark text to draw, with its style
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
     * @param float $x horizontal position, in mm
     * @param boolean $rtloff true to ignore the right to left mode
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
     * @param float $y vertical position, in mm
     * @param boolean $resetx true to go back to the left margin
     * @param boolean $rtloff true to ignore the right to left mode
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
     * @param float $x horizontal position, in mm
     * @param float $y vertical position, in mm
     * @param boolean $rtloff true to ignore the right to left mode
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
     * Add a drawing command to the current page, in the PDF syntax: "10.00 20.00 m"
     */
    public function addCommand(string $command): void
    {
        $this->_out($command);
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

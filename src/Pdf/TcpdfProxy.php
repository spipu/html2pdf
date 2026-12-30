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
     */
    public function svgSetStyle(array $styles): string
    {
        $style = '';

        // Style : fill
        if ($styles['fill']) {
            $this->SetFillColorArray($styles['fill']);
            $style.= 'F';
        }

        // Style : stroke
        if ($styles['stroke'] && $styles['stroke-width']) {
            $this->SetDrawColorArray($styles['stroke']);
            $this->SetLineWidth($styles['stroke-width']);
            $style.= 'D';
        }

        // Style : opacity
        if ($styles['fill-opacity']) {
            $this->SetAlpha($styles['fill-opacity']);
        }

        return $style;
    }

    /**
     * SVG - make a Rectangle
     *
     * @param float $x position of the left side, in mm
     * @param float $y position of the top side, in mm
     * @param float $w width, in mm
     * @param float $h height, in mm
     * @param string $style PDF style: F to fill, D to draw the outline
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

        // get the Closing operator from the PDF Style
        if ($style === 'F') {
            $op='f';
        } elseif ($style === 'FD' || $style === 'DF') {
            $op='B';
        } else {
            $op='S';
        }

        $this->_Point($x1, $y1, true);
        $this->_Line($x2, $y2, true);
        $this->_Line($x3, $y3, true);
        $this->_Line($x4, $y4, true);
        $this->_Line($x1, $y1, true);
        $this->_out($op);
    }

    /**
     * SVG - make a Line
     */
    public function svgLine(float $x1, float $y1, float $x2, float $y2): void
    {
        // get the Closing operator
        $op='S';

        $this->_Point($x1, $y1, true);
        $this->_Line($x2, $y2, true);
        $this->_out($op);
    }

    /**
     * SVG - make a Ellipse
     *
     * @param float $x0 horizontal position of the center, in mm
     * @param float $y0 vertical position of the center, in mm
     * @param float $rx horizontal radius, in mm
     * @param float $ry vertical radius, in mm
     * @param string $style PDF style: F to fill, D to draw the outline
     */
    public function svgEllipse(float $x0, float $y0, float $rx, float $ry, string $style): void
    {
        // get the Closing operator from the PDF Style
        if ($style === 'F') {
            $op='f';
        } elseif ($style === 'FD' || $style === 'DF') {
            $op='B';
        } else {
            $op='S';
        }

        $this->_Arc($x0, $y0, $rx, $ry, 0., 2*M_PI, true, true, true);
        $this->_out($op);
    }

    /**
     * SVG - make an advanced polygon
     *
     * @param array $actions actions to draw, like in the d attribute of a path tag
     * @param string $style PDF style: F to fill, D to draw the outline
     */
    public function svgPolygon(array $actions, string $style): void
    {
        // get the Closing operator from the PDF Style
        if ($style === 'F') {
            $op='f';
        } elseif ($style === 'FD' || $style === 'DF') {
            $op='B';
        } else {
            $op='S';
        }

        // To save the First action and the last point
        $first = ['', 0, 0];
        $last = [0, 0, 0, 0];

        foreach ($actions as $action) {
            switch ($action[0]) {
                // Start the Path - move - absolute
                case 'M':
                    $first = $action;
                    $x = $action[1];
                    $y = $action[2];
                    $xc = $x;
                    $yc = $y;
                    $this->_Point($x, $y, true);
                    break;

                // Start the Path - move - relative
                case 'm':
                    $first = $action;
                    $x = $last[0]+$action[1];
                    $y = $last[1]+$action[2];
                    $xc = $x;
                    $yc = $y;
                    $this->_Point($x, $y, true);
                    break;

                // Close the Path
                case 'Z':
                case 'z':
                    $x = $first[1];
                    $y = $first[2];
                    $xc = $x;
                    $yc = $y;
                    $this->_Line($x, $y, true);
                    break;

                // Make a Line (new point)
                case 'L':
                    $x = $action[1];
                    $y = $action[2];
                    $xc = $x;
                    $yc = $y;
                    $this->_Line($x, $y, true);
                    break;

                // Make a Line (vector from last point)
                case 'l':
                    $x = $last[0]+$action[1];
                    $y = $last[1]+$action[2];
                    $xc = $x;
                    $yc = $y;
                    $this->_Line($x, $y, true);
                    break;

                // Make a Horizontal Line (new point)
                case 'H':
                    $x = $action[1];
                    $y = $last[1];
                    $xc = $x;
                    $yc = $y;
                    $this->_Line($x, $y, true);
                    break;

                // Make a Horisontal Line (vector from last point)
                case 'h':
                    $x = $last[0]+$action[1];
                    $y = $last[1];
                    $xc = $x;
                    $yc = $y;
                    $this->_Line($x, $y, true);
                    break;

                // Make a Vertical Line (new point)
                case 'V':
                    $x = $last[0];
                    $y = $action[1];
                    $xc = $x;
                    $yc = $y;
                    $this->_Line($x, $y, true);
                    break;

                // Make a Vertical Line (vector from last point)
                case 'v':
                    $x = $last[0];
                    $y = $last[1]+$action[1];
                    $xc = $x;
                    $yc = $y;
                    $this->_Line($x, $y, true);
                    break;

                // Make a Arc (new point)
                case 'A':
                    $rx = $action[1];   // rx
                    $ry = $action[2];   // ry
                    $a = $action[3];    // deviation angle of the axis X
                    $l = $action[4];    // large-arc-flag
                    $s = $action[5];    // sweep-flag
                    $x1 = $last[0];     // begin x
                    $y1 = $last[1];     // begin y
                    $x2 = $action[6];   // final x
                    $y2 = $action[7];   // final y

                    $this->_Arc2($x1, $y1, $x2, $y2, $rx, $ry, $a, $l, $s, true);
                    $x = $x2;
                    $y = $y2;
                    $xc = $x;
                    $yc = $y;
                    break;

                // Make a Arc (vector from last point)
                case 'a':
                    $rx = $action[1];   // rx
                    $ry = $action[2];   // ry
                    $a = $action[3];    // deviation angle of the axis X
                    $l = $action[4];    // large-arc-flag
                    $s = $action[5];    // sweep-flag
                    $x1 = $last[0];     // begin x
                    $y1 = $last[1];     // begin y
                    $x2 = $last[0]+$action[6]; // final x
                    $y2 = $last[1]+$action[7]; // final y

                    $this->_Arc2($x1, $y1, $x2, $y2, $rx, $ry, $a, $l, $s, true);
                    $x = $x2;
                    $y = $y2;
                    $xc = $x;
                    $yc = $y;
                    break;

                // Make a Bezier Curve (new point)
                case 'C':
                    $x1 = $action[1];
                    $y1 = $action[2];
                    $x2 = $action[3];
                    $y2 = $action[4];
                    $xf = $action[5];
                    $yf = $action[6];
                    $this->_Curve($x1, $y1, $x2, $y2, $xf, $yf, true);
                    $x = $xf;
                    $y = $yf;
                    $xc = $x2;
                    $yc = $y2;
                    break;

                // Make a Bezier Curve (vector from last point)
                case 'c':
                    $x1 = $last[0]+$action[1];
                    $y1 = $last[1]+$action[2];
                    $x2 = $last[0]+$action[3];
                    $y2 = $last[1]+$action[4];
                    $xf = $last[0]+$action[5];
                    $yf = $last[1]+$action[6];
                    $this->_Curve($x1, $y1, $x2, $y2, $xf, $yf, true);
                    $x = $xf;
                    $y = $yf;
                    $xc = $x2;
                    $yc = $y2;
                    break;

                // Unknown Path
                default:
                    $e = new HtmlParsingException('SVG Path Error : ['.$action[0].'] is unknown');
                    $e->setInvalidTag('POLYGON');
                    throw $e;
            }

            // save the last point
            $last = [$x, $y, $xc, $yc];
        }

        // finish the path
        $this->_out($op);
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
     * SVG - make a arc with Center, Radius, from angleBegin to angleEnd
     *
     * @param float $xc horizontal position of the center
     * @param float $yc vertical position of the center
     * @param float $rx horizontal radius
     * @param float $ry vertical radius
     * @param float $angleBegin angle of the start, in radians
     * @param float $angleEnd angle of the end, in radians
     * @param bool $direction direction of the arc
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
        bool $direction = true,
        bool $drawFirst = true,
        bool $trans = false
    ): void {
        // if we want the no trigo direction : add 2PI to the begin angle, to invert the direction
        if (!$direction) {
            $angleBegin+= M_PI*2.;
        }

        // cut in segment to convert in berize curv
        $dt = ($angleEnd - $angleBegin)/self::ARC_NB_SEGMENT;
        $dtm = $dt/3;

        // center of the arc
        $x0 = $xc;
        $y0 = $yc;

        // calculing the first point
        $t1 = $angleBegin;
        $a0 = $x0 + ($rx * cos($t1));
        $b0 = $y0 + ($ry * sin($t1));
        $c0 = -$rx * sin($t1);
        $d0 = $ry * cos($t1);

        // if drawFirst => draw the first point
        if ($drawFirst) {
            $this->_Point($a0, $b0, $trans);
        }

        // foreach segment
        for ($i = 1; $i <= self::ARC_NB_SEGMENT; $i++) {
            // calculing the next point
            $t1 = ($i * $dt)+$angleBegin;
            $a1 = $x0 + ($rx * cos($t1));
            $b1 = $y0 + ($ry * sin($t1));
            $c1 = -$rx * sin($t1);
            $d1 = $ry * cos($t1);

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

            // save the point
            $a0 = $a1;
            $b0 = $b1;
            $c0 = $c1;
            $d0 = $d1;
        }
    }

    /**
     * SVG - make a arc from Pt1 to Pt2, with Radius
     *
     * @param float $x1 horizontal position of the start
     * @param float $y1 vertical position of the start
     * @param float $x2 horizontal position of the end
     * @param float $y2 vertical position of the end
     * @param float $rx horizontal radius
     * @param float $ry vertical radius
     * @param float $angle deviation angle of the horizontal axis
     * @param int $l large-arc-flag of SVG
     * @param int $s sweep-flag of SVG
     * @param bool $trans true to apply the current transformation
     */
    protected function _Arc2(
        float $x1,
        float $y1,
        float $x2,
        float $y2,
        float $rx,
        float $ry,
        float $angle = 0.,
        int $l = 0,
        int $s = 0,
        bool $trans = false
    ): void {
        $v = [];

        $v['x1'] = $x1;
        $v['y1'] = $y1;
        $v['x2'] = $x2;
        $v['y2'] = $y2;
        $v['rx'] = $rx;
        $v['ry'] = $ry;

        // rotate with the deviation angle of the axis X
        $v['xr1'] = $v['x1']*cos($angle) - $v['y1']*sin($angle);
        $v['yr1'] = $v['x1']*sin($angle) + $v['y1']*cos($angle);
        $v['xr2'] = $v['x2']*cos($angle) - $v['y2']*sin($angle);
        $v['yr2'] = $v['x2']*sin($angle) + $v['y2']*cos($angle);

        // the normalized vector
        $v['Xr1'] = $v['xr1']/$v['rx'];
        $v['Yr1'] = $v['yr1']/$v['ry'];
        $v['Xr2'] = $v['xr2']/$v['rx'];
        $v['Yr2'] = $v['yr2']/$v['ry'];
        $v['dXr'] = $v['Xr2']-$v['Xr1'];
        $v['dYr'] = $v['Yr2']-$v['Yr1'];
        $v['D'] = $v['dXr']*$v['dXr'] + $v['dYr']*$v['dYr'];

        // if |vector| is Null, or if |vector| > 2 : impossible to make a arc => Line
        if ($v['D'] === 0. || $v['D']>4) {
            $this->_Line($x2, $y2, $trans);
            return;
        }

        // convert paramters for make a arc with Center, Radius, from angleBegin to angleEnd
        $v['s1'] = [];
        $v['s1']['t'] = sqrt((4.-$v['D'])/$v['D']);
        $v['s1']['Xr'] = ($v['Xr1']+$v['Xr2'])/2. + $v['s1']['t']*($v['Yr2']-$v['Yr1'])/2.;
        $v['s1']['Yr'] = ($v['Yr1']+$v['Yr2'])/2. + $v['s1']['t']*($v['Xr1']-$v['Xr2'])/2.;
        $v['s1']['xr'] = $v['s1']['Xr']*$v['rx'];
        $v['s1']['yr'] = $v['s1']['Yr']*$v['ry'];
        $v['s1']['x'] = $v['s1']['xr']*cos($angle)+$v['s1']['yr']*sin($angle);
        $v['s1']['y'] =-$v['s1']['xr']*sin($angle)+$v['s1']['yr']*cos($angle);
        $v['s1']['a1'] = atan2($v['y1']-$v['s1']['y'], $v['x1']-$v['s1']['x']);
        $v['s1']['a2'] = atan2($v['y2']-$v['s1']['y'], $v['x2']-$v['s1']['x']);
        if ($v['s1']['a1']>$v['s1']['a2']) {
            $v['s1']['a1']-=2*M_PI;
        }

        $v['s2'] = [];
        $v['s2']['t'] = -$v['s1']['t'];
        $v['s2']['Xr'] = ($v['Xr1']+$v['Xr2'])/2. + $v['s2']['t']*($v['Yr2']-$v['Yr1'])/2.;
        $v['s2']['Yr'] = ($v['Yr1']+$v['Yr2'])/2. + $v['s2']['t']*($v['Xr1']-$v['Xr2'])/2.;
        $v['s2']['xr'] = $v['s2']['Xr']*$v['rx'];
        $v['s2']['yr'] = $v['s2']['Yr']*$v['ry'];
        $v['s2']['x'] = $v['s2']['xr']*cos($angle)+$v['s2']['yr']*sin($angle);
        $v['s2']['y'] =-$v['s2']['xr']*sin($angle)+$v['s2']['yr']*cos($angle);
        $v['s2']['a1'] = atan2($v['y1']-$v['s2']['y'], $v['x1']-$v['s2']['x']);
        $v['s2']['a2'] = atan2($v['y2']-$v['s2']['y'], $v['x2']-$v['s2']['x']);
        if ($v['s2']['a1']>$v['s2']['a2']) {
            $v['s2']['a1']-=2*M_PI;
        }

        if (!$l) {
            if ($s) {
                $xc = $v['s2']['x'];
                $yc = $v['s2']['y'];
                $a1 = $v['s2']['a1'];
                $a2 = $v['s2']['a2'];
                $this->_Arc($xc, $yc, $rx, $ry, $a1, $a2, true, false, $trans);
            } else {
                $xc = $v['s1']['x'];
                $yc = $v['s1']['y'];
                $a1 = $v['s1']['a1'];
                $a2 = $v['s1']['a2'];
                $this->_Arc($xc, $yc, $rx, $ry, $a1, $a2, false, false, $trans);
            }
        } else {
            if ($s) {
                $xc = $v['s1']['x'];
                $yc = $v['s1']['y'];
                $a1 = $v['s1']['a1'];
                $a2 = $v['s1']['a2'];
                $this->_Arc($xc, $yc, $rx, $ry, $a1, $a2, true, false, $trans);
            } else {
                $xc = $v['s2']['x'];
                $yc = $v['s2']['y'];
                $a1 = $v['s2']['a1'];
                $a2 = $v['s2']['a2'];
                $this->_Arc($xc, $yc, $rx, $ry, $a1, $a2, false, false, $trans);
            }
        }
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

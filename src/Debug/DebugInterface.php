<?php
/**
 * Html2Pdf Library - Debug
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Debug;

interface DebugInterface
{
    public function start(): self;

    public function stop(): self;

    /**
     * add a debug step, the level goes up (true), down (false) or does not change (null)
     */
    public function addStep(string $name, ?bool $level = null): self;
}

<?php
/**
 * Html2Pdf Library - main class
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf;

use Spipu\Html2Pdf\Extension\ExtensionInterface;
use Spipu\Html2Pdf\Model\Config;
use Spipu\Html2Pdf\Security\SecurityInterface;

/**
 * Create the documents
 */
interface Html2PdfFactoryInterface
{
    /**
     * Add an extension to the next documents. It replaces the one that has the same name
     */
    public function addExtension(ExtensionInterface $extension): self;

    /**
     * Get the security service, to change its rules. It is shared by all the documents, even the ones already created
     */
    public function getSecurityService(): SecurityInterface;

    /**
     * @param Config|null $config settings of the document, the default ones if null. They are copied: changing them later has no effect
     */
    public function create(?Config $config = null): Html2PdfInterface;
}

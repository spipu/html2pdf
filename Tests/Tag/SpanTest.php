<?php
/**
 * Html2Pdf Library - Tests
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

declare(strict_types=1);

namespace Spipu\Html2Pdf\Tests\Tag;

use Spipu\Html2Pdf\Tests\AbstractTest;

class SpanTest extends AbstractTest
{
    /**
     * The line is measured from inside the span, that starts the document
     */
    public function testSpanAtStartOfDocument(): void
    {
        $object = $this->getObject();
        $object->writeHTML('<span>x</span> y');

        $this->assertStringStartsWith('%PDF-', $object->output('test.pdf', 'S'));
    }
}

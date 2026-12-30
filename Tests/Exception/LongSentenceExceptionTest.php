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

namespace Spipu\Html2Pdf\Tests\Exception;

use Spipu\Html2Pdf\Exception\LongSentenceException;
use Spipu\Html2Pdf\Tests\AbstractTest;

class LongSentenceExceptionTest extends AbstractTest
{
    /**
     * test LongSentence Exception
     */
    public function testBug(): void
    {
        $this->expectException(LongSentenceException::class);

        $sentence = 'This is a sentence.';
        $bigSentence = $sentence;
        for ($k=0; $k<110; $k++) {
            $bigSentence.= ' '.$sentence;
        }
        $html = '<page backleft="0" backright="200mm"style="font-size: 1mm">'.$bigSentence.'</page>';

        $object = $this->startDocument($this->createConfig()->setSentenceMaxLines(100));
        $object->writeHTML($html);
        $object->output('test.pdf', 'S');
    }
}

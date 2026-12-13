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

namespace Spipu\Html2Pdf\Tests\Parsing;

use PHPUnit\Framework\TestCase;
use Spipu\Html2Pdf\Parsing\Token;

/**
 * Class TokenTest
 */
class TokenTest extends TestCase
{

    /**
     * Test if it works
     */
    public function testOk(): void
    {
        $token = new Token('hello', 'world', 45);
        $this->assertSame('hello', $token->getType());
        $this->assertSame('world', $token->getData());
        $this->assertSame(45, $token->getLine());
    }
}

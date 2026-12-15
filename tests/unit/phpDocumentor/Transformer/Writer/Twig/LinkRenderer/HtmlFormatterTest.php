<?php

declare(strict_types=1);

/**
 * This file is part of phpDocumentor.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @link https://phpdoc.org
 */

namespace phpDocumentor\Transformer\Writer\Twig\LinkRenderer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtmlFormatter::class)]
final class HtmlFormatterTest extends TestCase
{
    public function testEscapesLiteralSyntaxForHtmlOutput(): void
    {
        self::assertSame('&lt;App&amp;User&gt;', (new HtmlFormatter())->formatLiteral('<App&User>', 'normal'));
    }

    public function testPreservesLiteralSyntaxForUrlOutput(): void
    {
        self::assertSame('<App&User>', (new HtmlFormatter())->formatLiteral('<App&User>', 'url'));
    }
}

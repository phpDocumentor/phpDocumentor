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

    public function testEscapesOpaqueTextAndUrlWhenFormattingHtml(): void
    {
        $target = new Target('<script>alert(1)</script>', 'https://example.test/?a=1&b=2');

        self::assertSame(
            '<a href="https://example.test/?a=1&amp;b=2">&lt;script&gt;alert(1)&lt;/script&gt;</a>',
            (new HtmlFormatter())->format($target),
        );
    }
}

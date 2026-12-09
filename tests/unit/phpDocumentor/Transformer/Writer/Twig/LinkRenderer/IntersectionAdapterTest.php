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

use InvalidArgumentException;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Intersection;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Reflection\Types\String_;
use phpDocumentor\Transformer\Writer\Twig\LinkRenderer;
use phpDocumentor\Transformer\Writer\Twig\LinkRendererInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

#[CoversClass(IntersectionAdapter::class)]
final class IntersectionAdapterTest extends TestCase
{
    use ProphecyTrait;

    /** @var LinkRendererInterface|ObjectProphecy */
    private ObjectProphecy $linkRenderer;

    private IntersectionAdapter $adapter;

    protected function setUp(): void
    {
        $this->linkRenderer = $this->prophesize(LinkRendererInterface::class);
        $this->adapter = new IntersectionAdapter($this->linkRenderer->reveal());
    }

    public function testSupportsOnlyIntersectionTypes(): void
    {
        self::assertTrue(
            $this->adapter->supports(
                new Intersection([new Object_(new Fqsen('\Foo')), new Object_(new Fqsen('\Bar'))]),
            ),
        );
        self::assertFalse($this->adapter->supports(new Compound([new String_()])));
        self::assertFalse($this->adapter->supports('string'));
    }

    public function testRenderThrowsOnUnsupportedValue(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->adapter->render(new String_(), LinkRenderer::PRESENTATION_CLASS_SHORT);
    }

    public function testRenderJoinsPartsWithAmpersand(): void
    {
        $foo = new Object_(new Fqsen('\Foo'));
        $bar = new Object_(new Fqsen('\Bar'));
        $this->linkRenderer->render($foo, LinkRenderer::PRESENTATION_CLASS_SHORT)->willReturn('Foo');
        $this->linkRenderer->render($bar, LinkRenderer::PRESENTATION_CLASS_SHORT)->willReturn('Bar');

        self::assertSame(
            'Foo&Bar',
            $this->adapter->render(new Intersection([$foo, $bar]), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
    }
}

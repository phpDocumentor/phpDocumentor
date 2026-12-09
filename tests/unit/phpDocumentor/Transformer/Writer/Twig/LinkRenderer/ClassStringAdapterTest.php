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
use phpDocumentor\Descriptor\ValueObjects\TemplateType;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\ClassString;
use phpDocumentor\Reflection\PseudoTypes\EnumString;
use phpDocumentor\Reflection\PseudoTypes\InterfaceString;
use phpDocumentor\Reflection\PseudoTypes\TraitString;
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

#[CoversClass(ClassStringAdapter::class)]
final class ClassStringAdapterTest extends TestCase
{
    use ProphecyTrait;

    /** @var LinkRendererInterface|ObjectProphecy */
    private ObjectProphecy $linkRenderer;

    private ClassStringAdapter $adapter;

    protected function setUp(): void
    {
        $this->linkRenderer = $this->prophesize(LinkRendererInterface::class);
        $this->adapter = new ClassStringAdapter($this->linkRenderer->reveal());
    }

    public function testSupportsClassStringVariants(): void
    {
        self::assertTrue($this->adapter->supports(new ClassString()));
        self::assertTrue($this->adapter->supports(new InterfaceString()));
        self::assertTrue($this->adapter->supports(new EnumString()));
        self::assertTrue($this->adapter->supports(new TraitString()));
        self::assertFalse($this->adapter->supports(new String_()));
        self::assertFalse($this->adapter->supports('class-string'));
    }

    public function testRenderThrowsOnUnsupportedValue(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->adapter->render(new String_(), LinkRenderer::PRESENTATION_CLASS_SHORT);
    }

    public function testRenderWithoutGenericType(): void
    {
        self::assertSame(
            'class-string',
            $this->adapter->render(new ClassString(), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
        self::assertSame(
            'interface-string',
            $this->adapter->render(new InterfaceString(), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
        self::assertSame(
            'enum-string',
            $this->adapter->render(new EnumString(), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
        self::assertSame(
            'trait-string',
            $this->adapter->render(new TraitString(), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
    }

    public function testRenderWithGenericTypeDelegatesToRendererChain(): void
    {
        $inner = new Object_(new Fqsen('\Foo\Bar'));
        $this->linkRenderer->render($inner, LinkRenderer::PRESENTATION_CLASS_SHORT)->willReturn('Bar link');

        self::assertSame(
            'class-string&lt;Bar link&gt;',
            $this->adapter->render(new ClassString($inner), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
        self::assertSame(
            'interface-string&lt;Bar link&gt;',
            $this->adapter->render(new InterfaceString($inner), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
        self::assertSame(
            'enum-string&lt;Bar link&gt;',
            $this->adapter->render(new EnumString($inner), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
        self::assertSame(
            'trait-string&lt;Bar link&gt;',
            $this->adapter->render(new TraitString($inner), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
    }

    public function testRenderWithTemplateType(): void
    {
        $template = new TemplateType('T');
        $this->linkRenderer->render($template, LinkRenderer::PRESENTATION_CLASS_SHORT)->willReturn('T');

        self::assertSame(
            'class-string&lt;T&gt;',
            $this->adapter->render(new ClassString($template), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
    }

    public function testRenderJoinsUnionIntersectionAndDnfGenericTypes(): void
    {
        $foo = new Object_(new Fqsen('\Foo'));
        $bar = new Object_(new Fqsen('\Bar'));
        $baz = new Object_(new Fqsen('\Baz'));

        $this->linkRenderer->render($foo, LinkRenderer::PRESENTATION_CLASS_SHORT)->willReturn('Foo');
        $this->linkRenderer->render($bar, LinkRenderer::PRESENTATION_CLASS_SHORT)->willReturn('Bar');
        $this->linkRenderer->render($baz, LinkRenderer::PRESENTATION_CLASS_SHORT)->willReturn('Baz');

        $union = new Compound([$foo, $bar]);
        self::assertSame(
            'class-string&lt;Foo|Bar&gt;',
            $this->adapter->render(new ClassString($union), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );

        $intersection = new Intersection([$foo, $bar]);
        self::assertSame(
            'class-string&lt;Foo&Bar&gt;',
            $this->adapter->render(new ClassString($intersection), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );

        $dnf = new Compound([$intersection, $baz]);
        self::assertSame(
            'class-string&lt;(Foo&Bar)|Baz&gt;',
            $this->adapter->render(new ClassString($dnf), LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
    }
}

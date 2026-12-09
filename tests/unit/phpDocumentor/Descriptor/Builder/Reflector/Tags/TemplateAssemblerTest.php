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

namespace phpDocumentor\Descriptor\Builder\Reflector\Tags;

use phpDocumentor\Descriptor\Builder\AssemblerFactory;
use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\ProjectDescriptorBuilder;
use phpDocumentor\Reflection\DocBlock\Description;
use phpDocumentor\Reflection\DocBlock\ExampleFinder;
use phpDocumentor\Reflection\DocBlock\Tags\Template;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Types\Mixed_;
use phpDocumentor\Reflection\Types\Object_;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

#[CoversClass(TemplateAssembler::class)]
final class TemplateAssemblerTest extends TestCase
{
    use ProphecyTrait;

    private TemplateAssembler $fixture;

    /** @var ProjectDescriptorBuilder|ObjectProphecy */
    private ObjectProphecy $builder;

    protected function setUp(): void
    {
        $this->builder = $this->prophesize(ProjectDescriptorBuilder::class);
        $this->fixture = new TemplateAssembler();
        $this->fixture->setBuilder($this->builder->reveal());
    }

    public function testCreatingTemplateDescriptorWithBoundAndDefault(): void
    {
        $bound = new Object_();
        $default = new Object_(new Fqsen('\stdClass'));
        $reflector = new Template('T', $bound, $default, new Description('Instance type'));

        $descriptor = $this->fixture->create($reflector);

        self::assertSame('template', $descriptor->getName());
        self::assertSame('T', $descriptor->getTemplateName());
        self::assertEquals($bound, $descriptor->getBound());
        self::assertEquals($default, $descriptor->getDefault());
        self::assertSame('Instance type', (string) $descriptor->getDescription());
    }

    public function testCreatingTemplateDescriptorIgnoresImplicitMixedBoundAndDefault(): void
    {
        $reflector = new Template('T', new Mixed_(), new Mixed_(), new Description(''));

        $descriptor = $this->fixture->create($reflector);

        self::assertSame('T', $descriptor->getTemplateName());
        self::assertNull($descriptor->getBound());
        self::assertNull($descriptor->getDefault());
        self::assertSame('T', (string) $descriptor);
    }

    public function testCreatingTemplateDescriptorWithNullBoundAndDefault(): void
    {
        $reflector = new Template('T', null, null, new Description(''));

        $descriptor = $this->fixture->create($reflector);

        self::assertSame('T', $descriptor->getTemplateName());
        self::assertNull($descriptor->getBound());
        self::assertNull($descriptor->getDefault());
        self::assertSame('T', (string) $descriptor);
    }

    public function testAssemblerFactoryRegistersTemplateAssembler(): void
    {
        $factory = AssemblerFactory::createDefault(new ExampleFinder());
        $reflector = new Template('T', new Object_(), null, new Description(''));

        $assembler = $factory->get($reflector, TemplateDescriptor::class);

        self::assertInstanceOf(TemplateAssembler::class, $assembler);
        $assembler->setBuilder($this->builder->reveal());
        $descriptor = $assembler->create($reflector);
        self::assertInstanceOf(TemplateDescriptor::class, $descriptor);
        self::assertSame('T of object', (string) $descriptor);
    }
}

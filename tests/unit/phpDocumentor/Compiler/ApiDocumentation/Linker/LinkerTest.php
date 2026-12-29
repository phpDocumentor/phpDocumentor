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

namespace phpDocumentor\Compiler\ApiDocumentation\Linker;

use phpDocumentor\Descriptor\ApiSetDescriptor;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Descriptor\FileDescriptor;
use phpDocumentor\Descriptor\InterfaceDescriptor;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Reflection\Fqsen;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

/**
 * Tests the functionality for the Linker class.
 */
#[CoversClass(Linker::class)]
final class LinkerTest extends TestCase
{
    use Faker;
    use ProphecyTrait;

    /** @var ObjectProphecy|DescriptorRepository */
    private ObjectProphecy $descriptorRepository;

    private Linker $linker;

    protected function setUp(): void
    {
        $this->descriptorRepository = $this->prophesize(DescriptorRepository::class);
        $this->linker = new Linker([], $this->descriptorRepository->reveal());
    }

    public function testSetFieldsToSubstitute(): void
    {
        $elementList = [
            ApiSetDescriptor::class => 'files',
            FileDescriptor::class => 'classes',
            ClassDescriptor::class => 'parent',
        ];
        $linker = new Linker($elementList, new DescriptorRepository());

        $this->assertSame($elementList, $linker->getSubstitutions());
    }

    public function testSubstituteReturnsNullWhenPassingAnUnsupportedItemType(): void
    {
        $this->descriptorRepository->findAlias(Argument::cetera())->shouldNotBeCalled();

        // for example, integers cannot be substituted
        $result = $this->linker->substitute(1);

        $this->assertSame(null, $result);
    }

    public function testSubstituteReturnsDescriptorBasedOnFqsenString(): void
    {
        $fqsenString = '\My\Class';
        $container = null;

        $this->descriptorRepository->findAlias($fqsenString, $container)
            ->willReturn($this->givenAnExampleClassDescriptor($fqsenString));

        $result = $this->linker->substitute($fqsenString, $container);

        $this->assertInstanceOf(ClassDescriptor::class, $result);
        $this->assertSame($fqsenString, (string) $result->getFullyQualifiedStructuralElementName());
    }

    public function testSubstituteReturnsDescriptorBasedOnFqsenObject(): void
    {
        $fqsenString = '\My\Class';
        $container = null;
        $fqsen = new Fqsen($fqsenString);

        $this->descriptorRepository->findAlias($fqsenString, $container)
            ->willReturn($this->givenAnExampleClassDescriptor($fqsenString));

        $result = $this->linker->substitute($fqsen, $container);

        $this->assertInstanceOf(ClassDescriptor::class, $result);
        $this->assertSame($fqsenString, (string) $result->getFullyQualifiedStructuralElementName());
    }

    public function testSubstituteReturnsNullIfFqsenCannotBeFound(): void
    {
        $container = null;
        $this->descriptorRepository->findAlias('\My\Class', $container)->willReturn(null);

        $result = $this->linker->substitute('\My\Class', $container);

        $this->assertNull($result);
    }

    public function testSubstitutingAnArrayReplacesAllElementsWithTheirDescriptors(): void
    {
        $fqsenString1 = '\My\Class1';
        $fqsenString2 = '\My\Class2';
        $fqsenString3 = '\My\Class3';
        $container = null;
        $class1 = $this->givenAnExampleClassDescriptor($fqsenString1);

        $this->descriptorRepository->findAlias($fqsenString1, $container)->willReturn($class1);
        $this->descriptorRepository->findAlias($fqsenString2, $container)->willReturn(null);
        $this->descriptorRepository->findAlias($fqsenString3, $container)->willReturn('\My\Class3');

        $result = $this->linker->substitute(
            [
                new Fqsen($fqsenString1), // Will be resolved to a ClassDescriptor
                new Fqsen($fqsenString2), // Won't be resolved and stays like this
                new Fqsen($fqsenString3), // Will be resolved to a string
            ],
            $container,
        );

        $this->assertIsArray($result);
        $this->assertInstanceOf(ClassDescriptor::class, $result[0]);
        $this->assertInstanceOf(Fqsen::class, $result[1]);
        $this->assertIsString($result[2]);
        $this->assertSame($fqsenString1, (string) $result[0]->getFullyQualifiedStructuralElementName());
        $this->assertEquals(new Fqsen($fqsenString2), $result[1]);
        $this->assertSame($fqsenString3, $result[2]);
    }

    public function testSubstitutingAnArrayWorksRecursively(): void
    {
        $fqsenString1 = '\My\Class1';
        $fqsenString2 = '\My\Class2';
        $fqsenString3 = '\My\Class3';
        $container = null;
        $class1 = $this->givenAnExampleClassDescriptor($fqsenString1);

        $this->descriptorRepository->findAlias($fqsenString1, $container)->willReturn($class1);
        $this->descriptorRepository->findAlias($fqsenString2, $container)->willReturn(null);
        $this->descriptorRepository->findAlias($fqsenString3, $container)->willReturn('\My\Class3');

        $result = $this->linker->substitute(
            [
                [
                    new Fqsen($fqsenString1), // Will be resolved to a ClassDescriptor
                    [
                        new Fqsen($fqsenString2), // Won't be resolved and stays like this
                    ],
                ],
                new Fqsen($fqsenString3), // Will be resolved to a string
            ],
            $container,
        );

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertCount(2, $result[0]);
        $this->assertCount(1, $result[0][1]);
        $this->assertInstanceOf(ClassDescriptor::class, $result[0][0]);
        $this->assertInstanceOf(Fqsen::class, $result[0][1][0]);
        $this->assertIsString($result[1]);
        $this->assertSame($fqsenString1, (string) $result[0][0]->getFullyQualifiedStructuralElementName());
        $this->assertEquals(new Fqsen($fqsenString2), $result[0][1][0]);
        $this->assertSame($fqsenString3, $result[1]);
    }

    public function testSubstitutingWillReplaceFieldsIndicatedInSubstitutionsProperty(): void
    {
        $this->linker = new Linker([ClassDescriptor::class => ['parent']], $this->descriptorRepository->reveal());

        $class = $this->givenAnExampleClassDescriptor('\My\Class');
        $parentFqsenString = '\My\Parent\Class';
        $parentFqsenObject = new Fqsen($parentFqsenString);
        $class->setParent($parentFqsenObject); // Set FQSEN that should be replaced

        $parentClass = $this->givenAnExampleClassDescriptor($parentFqsenString);

        $this->descriptorRepository->findAlias($parentFqsenString, $class)->willReturn($parentClass);

        $result = $this->linker->substitute($class);

        // Classes are modified and this method returns null to indicate that the calling location does not need
        // to be replaced.
        $this->assertNull($result);

        // The parent field value should be replaced with the given class
        $this->assertEquals($parentClass, $class->getParent());
    }

    public function testSubstitutingWontReplaceFieldsWhenTheyReturnNull(): void
    {
        $class = $this->prophesize(ClassDescriptor::class);
        $class->getFullyQualifiedStructuralElementName()->willReturn(new Fqsen('\My\Class'));

        $this->linker = new Linker([$class->reveal()::class => ['parent']], $this->descriptorRepository->reveal());

        // Only when field returns null, no update happens
        $class->getParent()->willReturn(null)->shouldBeCalledOnce();
        $class->setParent(Argument::any())->shouldNotBeCalled();

        // include it twice; should only have its parent set once (see above)
        $this->linker->substitute($class->reveal());
    }

    public function testSubstitutingWillReplaceFieldsOnceForEachObject(): void
    {
        $class = $this->prophesize(ClassDescriptor::class);
        $class->getFullyQualifiedStructuralElementName()->willReturn(new Fqsen('\My\Class'));

        $this->linker = new Linker([$class->reveal()::class => ['parent']], $this->descriptorRepository->reveal());

        $parentFqsenString = '\My\Parent\Class';
        $parentFqsenObject = new Fqsen($parentFqsenString);

        $parentClass = $this->givenAnExampleClassDescriptor($parentFqsenString);

        // Only ONCE, even though it is present multiple times
        $class->getParent()->willReturn($parentFqsenObject)->shouldBeCalledOnce();
        $class->setParent($parentClass)->shouldBeCalledOnce();

        $this->descriptorRepository->findAlias($parentFqsenString, $class)->willReturn($parentClass);

        // include it twice; should only have its parent set once (see above)
        $this->linker->substitute([$class->reveal(), $class->reveal()]);
    }

    public function testClassesThatExtendEachOtherAreNotLinkedInACycle(): void
    {
        $class1 = $this->givenAnExampleClassDescriptor('\My\Class1');
        $class2 = $this->givenAnExampleClassDescriptor('\My\Class2');
        $class3 = $this->givenAnExampleClassDescriptor('\My\Class3');
        $class1->setParent(new Fqsen('\My\Class2'));
        $class2->setParent(new Fqsen('\My\Class3'));
        $class3->setParent(new Fqsen('\My\Class1'));

        $this->givenALinkerForParentsOf($class1, $class2, $class3)->substitute([$class1, $class2, $class3]);

        $this->assertSame($class2, $class1->getParent());
        $this->assertSame($class3, $class2->getParent());
        $this->assertEquals(new Fqsen('\My\Class1'), $class3->getParent());
    }

    public function testInterfacesThatExtendEachOtherAreNotLinkedInACycle(): void
    {
        $interface1 = $this->givenAnExampleInterfaceDescriptor('\My\Interface1', ['\My\Interface2']);
        $interface2 = $this->givenAnExampleInterfaceDescriptor(
            '\My\Interface2',
            ['\My\Interface1', '\My\Interface3'],
        );
        $interface3 = $this->givenAnExampleInterfaceDescriptor('\My\Interface3', ['\My\Interface3']);

        $this->givenALinkerForParentsOf($interface1, $interface2, $interface3)
            ->substitute([$interface1, $interface2, $interface3]);

        $this->assertSame(['\My\Interface2' => $interface2], $interface1->getParent()->getAll());
        $this->assertEquals(
            ['\My\Interface1' => new Fqsen('\My\Interface1'), '\My\Interface3' => $interface3],
            $interface2->getParent()->getAll(),
        );
        $this->assertEquals(
            ['\My\Interface3' => new Fqsen('\My\Interface3')],
            $interface3->getParent()->getAll(),
        );
    }

    public function testInterfacesThatShareAnAncestorAreAllLinked(): void
    {
        $base = $this->givenAnExampleInterfaceDescriptor('\My\Base', []);
        $left = $this->givenAnExampleInterfaceDescriptor('\My\Left', ['\My\Base']);
        $right = $this->givenAnExampleInterfaceDescriptor('\My\Right', ['\My\Base']);
        $child = $this->givenAnExampleInterfaceDescriptor('\My\Child', ['\My\Left', '\My\Right', '\My\Base']);

        $this->givenALinkerForParentsOf($base, $left, $right, $child)->substitute([$child, $left, $right, $base]);

        $this->assertSame(['\My\Base' => $base], $left->getParent()->getAll());
        $this->assertSame(['\My\Base' => $base], $right->getParent()->getAll());
        $this->assertSame(
            ['\My\Left' => $left, '\My\Right' => $right, '\My\Base' => $base],
            $child->getParent()->getAll(),
        );
    }

    public function testGetDescription(): void
    {
        $linker = new Linker([], new DescriptorRepository());
        $expected = 'Replace textual FQCNs with object aliases';
        $this->assertSame($expected, $linker->getDescription());
    }

    public function testExecute(): void
    {
        $result = new ClassDescriptor();
        $object = $this->prophesize(ClassDescriptor::class);
        $fqsen = $object::class;

        $apiSetDescriptor = self::faker()->apiSetDescriptor();
        $apiSetDescriptor->getIndex('elements')->set($fqsen, $result);

        // prepare linker
        $repository = $this->prophesize(DescriptorRepository::class);
        $repository->setObjectAliasesList([$fqsen => $result])->shouldBeCalledOnce();
        $linker = new Linker([$fqsen => ['field']], $repository->reveal());

        // execute test.
        $linker->__invoke($apiSetDescriptor);
    }

    private function givenAnExampleClassDescriptor(string $fqsenString): ClassDescriptor
    {
        $exampleDescriptor = new ClassDescriptor();
        $exampleDescriptor->setFullyQualifiedStructuralElementName(new Fqsen($fqsenString));

        return $exampleDescriptor;
    }

    /** @param string[] $parents */
    private function givenAnExampleInterfaceDescriptor(string $fqsenString, array $parents): InterfaceDescriptor
    {
        $exampleDescriptor = new InterfaceDescriptor();
        $exampleDescriptor->setFullyQualifiedStructuralElementName(new Fqsen($fqsenString));
        foreach ($parents as $parent) {
            $exampleDescriptor->getParent()->set($parent, new Fqsen($parent));
        }

        return $exampleDescriptor;
    }

    private function givenALinkerForParentsOf(ClassDescriptor|InterfaceDescriptor ...$descriptors): Linker
    {
        $elements = [];
        foreach ($descriptors as $descriptor) {
            $elements[(string) $descriptor->getFullyQualifiedStructuralElementName()] = $descriptor;
        }

        $descriptorRepository = new DescriptorRepository();
        $descriptorRepository->setObjectAliasesList($elements);

        return new Linker(
            [ClassDescriptor::class => ['parent'], InterfaceDescriptor::class => ['parent']],
            $descriptorRepository,
        );
    }
}

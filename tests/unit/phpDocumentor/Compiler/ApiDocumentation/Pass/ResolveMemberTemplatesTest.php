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

namespace phpDocumentor\Compiler\ApiDocumentation\Pass;

use phpDocumentor\Descriptor\ArgumentDescriptor;
use phpDocumentor\Descriptor\Collection;
use phpDocumentor\Descriptor\MethodDescriptor;
use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Object_;
use PHPUnit\Framework\TestCase;

final class ResolveMemberTemplatesTest extends TestCase
{
    use Faker;

    public function testBoundIsAppliedToAPropertyAndNotToAnUnscopedSibling(): void
    {
        $property = self::faker()->propertyDescriptor(new Fqsen('\\Menu::$pizza'));
        $property->setType($this->templateType('T'));
        $property->getTags()->set('template', new Collection([$this->template('T', '\\Marios\\Pizza')]));

        $sibling = self::faker()->propertyDescriptor(new Fqsen('\\Menu::$topping'));
        $sibling->setType($this->templateType('T'));

        $class = self::faker()->classDescriptor(new Fqsen('\\Menu'));
        $class->setProperties(new Collection([$property, $sibling]));
        $this->runPass($class);

        self::assertSame('\\Marios\\Pizza', (string) $property->getType());
        self::assertInstanceOf(Object_::class, $sibling->getType());
        self::assertSame('\\Marios\\T', (string) $sibling->getType());
    }

    public function testTemplateBoundFromOneMemberDoesNotResolveTheSameNameOnAnotherMember(): void
    {
        $property = self::faker()->propertyDescriptor(new Fqsen('\\Menu::$pizza'));
        $property->getTags()->set('template', new Collection([$this->template('T', '\\Marios\\Pizza')]));

        $method = new MethodDescriptor();
        $method->setName('serve');
        $method->setFullyQualifiedStructuralElementName(new Fqsen('\\Menu::serve()'));
        $argument = new ArgumentDescriptor();
        $argument->setName('value');
        $argument->setType($this->templateType('T'));
        $method->addArgument('value', $argument);

        $class = self::faker()->classDescriptor(new Fqsen('\\Menu'));
        $class->setProperties(new Collection([$property]));
        $class->setMethods(new Collection([$method]));
        $this->runPass($class);

        self::assertInstanceOf(Object_::class, $argument->getType());
        self::assertSame('\\Marios\\T', (string) $argument->getType());
    }

    public function testBoundIsAppliedInsideNestedGenericMethodArgument(): void
    {
        $method = new MethodDescriptor();
        $method->setName('find');
        $method->setFullyQualifiedStructuralElementName(new Fqsen('\\Menu::find()'));
        $method->getTags()->set('template', new Collection([$this->template('T', '\\Marios\\Pizza')]));

        $argument = new ArgumentDescriptor();
        $argument->setName('pizzas');
        $argument->setType(new Generic(
            new Fqsen('\\Marios\\Collection'),
            [$this->templateType('T')],
        ));
        $method->addArgument('pizzas', $argument);

        $class = self::faker()->classDescriptor(new Fqsen('\\Menu'));
        $class->setMethods(new Collection([$method]));
        $this->runPass($class);

        self::assertSame('\\Marios\\Collection<\\Marios\\Pizza>', (string) $argument->getType());
    }

    public function testMemberTemplateScopesWithTheSameNameRemainIndependent(): void
    {
        $pizzaMethod = $this->methodWithBound('pizza', 'T', '\\Marios\\Pizza');
        $toppingMethod = $this->methodWithBound('topping', 'T', '\\Marios\\Topping');

        $pizzaMethod->getArguments()->first()->setType($this->templateType('T'));
        $toppingMethod->getArguments()->first()->setType($this->templateType('T'));

        $class = self::faker()->classDescriptor(new Fqsen('\\Menu'));
        $class->setMethods(new Collection([$pizzaMethod, $toppingMethod]));
        $this->runPass($class);

        self::assertSame('\\Marios\\Pizza', (string) $pizzaMethod->getArguments()->first()->getType());
        self::assertSame('\\Marios\\Topping', (string) $toppingMethod->getArguments()->first()->getType());
    }

    private function runPass(object $class): void
    {
        $apiSet = self::faker()->apiSetDescriptor();
        $apiSet->getIndex('classes')->set('\\Menu', $class);

        (new ResolveMemberTemplates())($apiSet);
    }

    private function methodWithBound(string $name, string $templateName, string $bound): MethodDescriptor
    {
        $method = new MethodDescriptor();
        $method->setName($name);
        $method->setFullyQualifiedStructuralElementName(new Fqsen('\\Menu::' . $name . '()'));
        $method->getTags()->set('template', new Collection([$this->template($templateName, $bound)]));

        $argument = new ArgumentDescriptor();
        $argument->setName('value');
        $method->addArgument('value', $argument);

        return $method;
    }

    private function template(string $name, string $bound): TemplateDescriptor
    {
        return new TemplateDescriptor($name, new Object_(new Fqsen($bound)), null, $name . ' of ' . $bound);
    }

    private function templateType(string $name): Type
    {
        return new Object_(new Fqsen('\\Marios\\' . $name));
    }
}

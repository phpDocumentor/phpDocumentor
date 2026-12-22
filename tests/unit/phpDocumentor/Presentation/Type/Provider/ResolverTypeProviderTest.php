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

namespace phpDocumentor\Presentation\Type\Provider;

use phpDocumentor\Descriptor\ApiSetDescriptor;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Presentation\Type\CompositeTypeNode;
use phpDocumentor\Presentation\Type\LiteralPart;
use phpDocumentor\Presentation\Type\NamedTypeNode;
use phpDocumentor\Presentation\Type\OpaqueTypeNode;
use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\PseudoTypes\List_;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\CallableParameter;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Integer;
use phpDocumentor\Reflection\Types\Iterable_;
use phpDocumentor\Reflection\Types\Mixed_;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Reflection\Types\String_;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ResolverTypeProviderTest extends TestCase
{
    private ApiSetDescriptor $apiSet;
    private ResolverTypeProvider $provider;

    protected function setUp(): void
    {
        $this->apiSet = Faker::faker()->apiSetDescriptor();
        $this->provider = new ResolverTypeProvider($this->apiSet);
    }

    public function testProvidesNullForNoType(): void
    {
        self::assertNull($this->provider->provide(null));
    }

    public function testProvidesAResolvableNamedTarget(): void
    {
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName(new Fqsen('\\App\\User'));
        $this->apiSet->getIndexes()->get('elements')->set('\\App\\User', $descriptor);

        $presentation = $this->provider->provide(new Object_(new Fqsen('\\App\\User')));

        self::assertNotNull($presentation);
        self::assertInstanceOf(NamedTypeNode::class, $presentation);
        self::assertSame('\\App\\User', $presentation->text());
        self::assertNotNull($presentation->target());
        self::assertSame('\\App\\User', $presentation->target()?->identifier());
    }

    public function testProvidesIndependentTargetsForCompositeLeaves(): void
    {
        foreach (['\\App\\User', '\\App\\Group'] as $name) {
            $descriptor = new ClassDescriptor();
            $descriptor->setFullyQualifiedStructuralElementName(new Fqsen($name));
            $this->apiSet->getIndexes()->get('elements')->set($name, $descriptor);
        }

        $presentation = $this->provider->provide(new Compound([
            new Object_(new Fqsen('\\App\\User')),
            new Object_(new Fqsen('\\App\\Group')),
        ]));

        self::assertNotNull($presentation);
        self::assertInstanceOf(CompositeTypeNode::class, $presentation);
        self::assertCount(2, $presentation->children());
        self::assertSame('\\App\\User', $presentation->children()[0]->target()?->identifier());
        self::assertSame('\\App\\Group', $presentation->children()[1]->target()?->identifier());
    }

    public function testPreservesScalarText(): void
    {
        $presentation = $this->provider->provide(new String_());

        self::assertNotNull($presentation);
        self::assertInstanceOf(NamedTypeNode::class, $presentation);
        self::assertSame('string', $presentation->text());
    }

    public function testPreservesTheLegacyShortFormForUntypedArrays(): void
    {
        $presentation = $this->provider->provide(new Array_());

        self::assertNotNull($presentation);
        self::assertInstanceOf(NamedTypeNode::class, $presentation);
        self::assertSame('array', $presentation->text());
    }

    public function testPreservesKeyedArraySyntaxWithUnionKeysAndMixedValues(): void
    {
        $presentation = $this->provider->provide(new Array_(
            new Mixed_(),
            new Compound([new String_(), new Integer()]),
        ));

        self::assertNotNull($presentation);
        self::assertInstanceOf(CompositeTypeNode::class, $presentation);
        self::assertSame('array<string|int, mixed>', $presentation->text());
    }

    public function testRecursivelyRepresentsNullableGenericAndArrayTypes(): void
    {
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName(new Fqsen('\\App\\User'));
        $this->apiSet->getIndexes()->get('elements')->set('\\App\\User', $descriptor);

        $type = new Nullable(new Generic(
            new Fqsen('\\Collection'),
            [new Array_(new Object_(new Fqsen('\\App\\User')))],
        ));
        $presentation = $this->provider->provide($type);

        self::assertNotNull($presentation);
        self::assertInstanceOf(CompositeTypeNode::class, $presentation);
        self::assertCount(2, $presentation->children());
        self::assertCount(2, $presentation->children()[0]->children());
        self::assertSame(
            '\\App\\User',
            $presentation->children()[0]->children()[1]->children()[0]->target()?->identifier(),
        );
    }

    public function testUsesOpaqueNodesForUnknownResolverTypes(): void
    {
        $type = new class implements Type {
            public function __toString(): string
            {
                return 'unknown-type-form';
            }
        };

        $presentation = $this->provider->provide($type);

        self::assertNotNull($presentation);
        self::assertInstanceOf(OpaqueTypeNode::class, $presentation);
        self::assertSame('unknown-type-form', $presentation->text());
    }

    #[DataProvider('iterableAndListTypeProvider')]
    public function testRecursivelyRepresentsIterableAndListTypes(Type $type, string $expectedLiteral): void
    {
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName(new Fqsen('\\App\\User'));
        $this->apiSet->getIndexes()->get('elements')->set('\\App\\User', $descriptor);

        $presentation = $this->provider->provide($type);

        self::assertNotNull($presentation);
        self::assertInstanceOf(CompositeTypeNode::class, $presentation);
        self::assertNotNull($presentation->syntax());
        self::assertSame('\\App\\User', self::findTargetIdentifier($presentation));
        $literal = $presentation->syntax()?->parts()[0];
        self::assertInstanceOf(LiteralPart::class, $literal);
        self::assertSame($expectedLiteral, $literal->text());
    }

    /** @return array<string, array{Type, string}> */
    public static function iterableAndListTypeProvider(): array
    {
        return [
            'iterable' => [new Iterable_(new Object_(new Fqsen('\\App\\User'))), 'iterable<'],
            'list' => [new List_(new Object_(new Fqsen('\\App\\User'))), 'list<'],
        ];
    }

    public function testCallableParametersAndReturnTypesRemainStructured(): void
    {
        foreach (['\\App\\User', '\\App\\Response'] as $name) {
            $descriptor = new ClassDescriptor();
            $descriptor->setFullyQualifiedStructuralElementName(new Fqsen($name));
            $this->apiSet->getIndexes()->get('elements')->set($name, $descriptor);
        }

        $presentation = $this->provider->provide(new Callable_(
            parameters: [new CallableParameter(new Object_(new Fqsen('\\App\\User')), 'user')],
            returnType: new Object_(new Fqsen('\\App\\Response')),
        ));

        self::assertNotNull($presentation);
        self::assertCount(2, $presentation->children());
        self::assertNotNull($presentation->children()[0]->syntax());
        self::assertSame(
            '\\App\\User',
            self::findTargetIdentifier($presentation->children()[0]),
        );
        self::assertSame(
            '\\App\\Response',
            $presentation->children()[1]->target()?->identifier(),
        );
    }

    public function testEmptyCallablePreservesItsLegacyText(): void
    {
        $presentation = $this->provider->provide(new Callable_());

        self::assertNotNull($presentation);
        self::assertInstanceOf(NamedTypeNode::class, $presentation);
        self::assertSame('callable', $presentation->text());
    }

    public function testCallableParameterSyntaxPreservesReferenceVariadicAndNameMarkers(): void
    {
        $presentation = $this->provider->provide(new Callable_(
            parameters: [new CallableParameter(new String_(), 'value', true, true, true)],
        ));

        self::assertNotNull($presentation);
        $parameter = $presentation->children()[0];
        $parts = $parameter->syntax()?->parts();
        self::assertNotNull($parts);
        $suffix = $parts[1];
        self::assertInstanceOf(LiteralPart::class, $suffix);
        self::assertSame(' ...&$value=', $suffix->text());
    }

    private static function findTargetIdentifier(TypePresentation $presentation): string|null
    {
        if ($presentation->target() !== null) {
            return $presentation->target()->identifier();
        }

        foreach ($presentation->children() as $child) {
            $target = self::findTargetIdentifier($child);
            if ($target !== null) {
                return $target;
            }
        }

        return null;
    }
}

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

namespace phpDocumentor\Transformer\Writer\Twig\Type;

use phpDocumentor\Descriptor\ApiSetDescriptor;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Presentation\Type\TypePresentationKind;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Reflection\Types\String_;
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
        self::assertSame(TypePresentationKind::Named, $presentation->kind());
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
        self::assertSame(TypePresentationKind::Composite, $presentation->kind());
        self::assertCount(2, $presentation->children());
        self::assertSame('\\App\\User', $presentation->children()[0]->target()?->identifier());
        self::assertSame('\\App\\Group', $presentation->children()[1]->target()?->identifier());
    }

    public function testPreservesScalarText(): void
    {
        $presentation = $this->provider->provide(new String_());

        self::assertNotNull($presentation);
        self::assertSame(TypePresentationKind::Named, $presentation->kind());
        self::assertSame('string', $presentation->text());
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
        self::assertSame(TypePresentationKind::Composite, $presentation->kind());
        self::assertCount(1, $presentation->children());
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
        self::assertSame(TypePresentationKind::Opaque, $presentation->kind());
        self::assertSame('unknown-type-form', $presentation->text());
    }
}

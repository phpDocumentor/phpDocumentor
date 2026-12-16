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

namespace phpDocumentor\Presentation\Type\Mapper;

use phpDocumentor\Presentation\Type\ChildPart;
use phpDocumentor\Presentation\Type\LiteralPart;
use phpDocumentor\Presentation\Type\Syntax;
use phpDocumentor\Presentation\Type\TypeNode;
use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Presentation\Type\TypePresentationKind;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Mixed_;

use function assert;

final class ArrayTypeMapper implements TypePresentationMapper
{
    public function supports(Type $type): bool
    {
        return $type instanceof Array_;
    }

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation
    {
        assert($type instanceof Array_);
        if ($type->getOriginalKeyType() === null && $type->getValueType() instanceof Mixed_) {
            return new TypeNode(TypePresentationKind::Named, 'array');
        }

        if ($type->getOriginalKeyType() === null) {
            $value = $context->map($type->getValueType());
            $parts = $type->getValueType() instanceof Compound
                ? [new LiteralPart('('), new ChildPart(0), new LiteralPart(')[]')]
                : [new ChildPart(0), new LiteralPart('[]')];

            return new TypeNode(TypePresentationKind::Composite, (string) $type, null, [$value], new Syntax($parts));
        }

        return new TypeNode(
            TypePresentationKind::Composite,
            (string) $type,
            null,
            [$context->map($type->getKeyType()), $context->map($type->getValueType())],
            new Syntax([
                new LiteralPart('array<'),
                new ChildPart(0),
                new LiteralPart(', '),
                new ChildPart(1),
                new LiteralPart('>'),
            ]),
        );
    }
}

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
use phpDocumentor\Reflection\Types\Iterable_;

use function assert;
use function count;

final class IterableTypeMapper implements TypePresentationMapper
{
    public function supports(Type $type): bool
    {
        return $type instanceof Iterable_;
    }

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation
    {
        assert($type instanceof Iterable_);
        if ($type->getOriginalValueType() === null) {
            return new TypeNode(TypePresentationKind::Named, (string) $type);
        }

        $children = [];
        $parts = [new LiteralPart('iterable<')];
        if ($type->getOriginalKeyType() !== null) {
            $children[] = $context->map($type->getOriginalKeyType());
            $parts[] = new ChildPart(0);
            $parts[] = new LiteralPart(', ');
        }

        $children[] = $context->map($type->getOriginalValueType());
        $parts[] = new ChildPart(count($children) - 1);
        $parts[] = new LiteralPart('>');

        return new TypeNode(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
    }
}

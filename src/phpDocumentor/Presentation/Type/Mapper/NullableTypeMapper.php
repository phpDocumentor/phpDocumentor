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
use phpDocumentor\Presentation\Type\CompositeTypeNode;
use phpDocumentor\Presentation\Type\LiteralPart;
use phpDocumentor\Presentation\Type\NamedTypeNode;
use phpDocumentor\Presentation\Type\Syntax;
use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Nullable;

use function assert;

final class NullableTypeMapper implements TypePresentationMapper
{
    public function supports(Type $type): bool
    {
        return $type instanceof Nullable;
    }

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation
    {
        assert($type instanceof Nullable);

        return new CompositeTypeNode(
            (string) $type,
            [$context->map($type->getActualType()), new NamedTypeNode('null')],
            new Syntax([new ChildPart(0), new LiteralPart('|'), new ChildPart(1)]),
        );
    }
}

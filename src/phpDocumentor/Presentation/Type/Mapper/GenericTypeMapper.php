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
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Type;

use function assert;
use function count;

final class GenericTypeMapper implements TypePresentationMapper
{
    public function supports(Type $type): bool
    {
        return $type instanceof Generic;
    }

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation
    {
        assert($type instanceof Generic);
        $children = [
            $context->presentObjectName(
                $type->getFqsen() === null ? 'object' : (string) $type->getFqsen(),
                $type->getFqsen(),
            ),
        ];
        $parts = [new ChildPart(0), new LiteralPart('<')];
        foreach ($type->getTypes() as $index => $childType) {
            if ($index !== 0) {
                $parts[] = new LiteralPart(', ');
            }

            $parts[] = new ChildPart(count($children));
            $children[] = $context->map($childType);
        }

        $parts[] = new LiteralPart('>');

        return new TypeNode(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
    }
}

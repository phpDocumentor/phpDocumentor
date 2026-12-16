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
use phpDocumentor\Reflection\Types\AggregatedType;
use phpDocumentor\Reflection\Types\Intersection;

use function array_map;
use function assert;
use function iterator_to_array;

final class AggregatedTypeMapper implements TypePresentationMapper
{
    public function supports(Type $type): bool
    {
        return $type instanceof AggregatedType;
    }

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation
    {
        assert($type instanceof AggregatedType);
        $children = array_map(
            static fn (Type $child): TypePresentation => $context->map($child),
            iterator_to_array($type),
        );
        $separator = $type instanceof Intersection ? '&' : '|';
        $parts = [];
        foreach ($children as $index => $_child) {
            if ($index !== 0) {
                $parts[] = new LiteralPart($separator);
            }

            $parts[] = new ChildPart($index);
        }

        return new TypeNode(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
    }
}

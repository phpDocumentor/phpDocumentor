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

use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Object_;

use function assert;

final class ObjectTypeMapper implements TypePresentationMapper
{
    public function supports(Type $type): bool
    {
        return $type instanceof Object_ && $type->getFqsen() !== null;
    }

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation
    {
        assert($type instanceof Object_);
        assert($type->getFqsen() !== null);

        return $context->presentObjectName((string) $type->getFqsen(), $type->getFqsen());
    }
}

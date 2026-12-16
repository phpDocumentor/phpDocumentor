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

interface TypePresentationMapper
{
    public function supports(Type $type): bool;

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation;
}

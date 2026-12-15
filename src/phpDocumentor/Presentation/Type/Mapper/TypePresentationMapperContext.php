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
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Type;

interface TypePresentationMapperContext
{
    public function map(Type $type): TypePresentation;

    public function presentObjectName(string $text, Fqsen|null $fqsen): TypePresentation;
}

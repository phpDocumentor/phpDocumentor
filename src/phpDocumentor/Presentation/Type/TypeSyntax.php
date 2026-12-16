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

namespace phpDocumentor\Presentation\Type;

/**
 * Describes the ordered syntax parts used to render a composite type node.
 *
 * @api
 * @package phpDocumentor/presentation
 */
interface TypeSyntax
{
    /** @return list<TypeSyntaxPart> */
    public function parts(): array;
}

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

final readonly class Syntax implements TypeSyntax
{
    /** @param list<TypeSyntaxPart> $parts */
    public function __construct(private array $parts)
    {
    }

    /** @return list<TypeSyntaxPart> */
    public function parts(): array
    {
        return $this->parts;
    }
}

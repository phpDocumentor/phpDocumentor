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

final readonly class NamedTypeNode extends TypeNode
{
    public function __construct(
        string $text,
        private TypeTarget|null $target = null,
    ) {
        parent::__construct($text);
    }

    public function target(): TypeTarget|null
    {
        return $this->target;
    }

    /** @return list<TypePresentation> */
    public function children(): array
    {
        return [];
    }

    public function syntax(): TypeSyntax|null
    {
        return null;
    }
}

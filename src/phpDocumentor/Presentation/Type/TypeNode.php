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

final readonly class TypeNode implements TypePresentation
{
    /** @param list<TypePresentation> $children */
    public function __construct(
        private TypePresentationKind $kind,
        private string $text,
        private TypeTarget|null $target = null,
        private array $children = [],
        private TypeSyntax|null $syntax = null,
    ) {
    }

    public function kind(): TypePresentationKind
    {
        return $this->kind;
    }

    public function text(): string
    {
        return $this->text;
    }

    public function target(): TypeTarget|null
    {
        return $this->target;
    }

    /** @return list<TypePresentation> */
    public function children(): array
    {
        return $this->children;
    }

    public function syntax(): TypeSyntax|null
    {
        return $this->syntax;
    }
}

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

final readonly class CompositeTypeNode extends TypeNode
{
    /** @param list<TypePresentation> $children */
    public function __construct(
        string $text,
        private array $children,
        private TypeSyntax $syntax,
    ) {
        parent::__construct($text);
    }

    public function target(): TypeTarget|null
    {
        return null;
    }

    /** @return list<TypePresentation> */
    public function children(): array
    {
        return $this->children;
    }

    public function syntax(): TypeSyntax
    {
        return $this->syntax;
    }
}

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
 * A reference to a child type to be rendered at this position in the syntax of a type node.
 *
 * Refers to the index of the {@see TypePresentation::children()} array of child presentations.
 */
final readonly class ChildPart implements TypeSyntaxPart
{
    public function __construct(private int $index)
    {
    }

    public function index(): int
    {
        return $this->index;
    }
}

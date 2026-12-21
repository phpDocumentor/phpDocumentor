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
 * A format-neutral presentation tree node consumed by renderers.
 *
 * @api
 * @package phpDocumentor/presentation
 */
interface TypePresentation
{
    public function text(): string;

    public function target(): TypeTarget|null;

    /** @return list<TypePresentation> */
    public function children(): array;

    public function syntax(): TypeSyntax|null;
}

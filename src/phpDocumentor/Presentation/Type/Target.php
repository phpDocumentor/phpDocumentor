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

final readonly class Target implements TypeTarget
{
    public function __construct(
        private string $identifier,
        private TypeTargetOrigin $origin = TypeTargetOrigin::Local,
    ) {
    }

    public function identifier(): string
    {
        return $this->identifier;
    }

    public function origin(): TypeTargetOrigin
    {
        return $this->origin;
    }
}

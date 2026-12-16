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
 * An abstract target associated with a named type presentation node.
 *
 * @api
 * @package phpDocumentor/presentation
 */
interface TypeTarget
{
    public function identifier(): string;

    public function origin(): TypeTargetOrigin;
}

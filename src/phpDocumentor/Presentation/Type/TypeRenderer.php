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

interface TypeRenderer
{
    /** @return string|list<string> */
    public function render(TypePresentation $type, string $presentation): string|array;
}

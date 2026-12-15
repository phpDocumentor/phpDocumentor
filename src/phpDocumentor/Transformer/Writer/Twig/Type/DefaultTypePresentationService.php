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

namespace phpDocumentor\Transformer\Writer\Twig\Type;

use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Presentation\Type\TypePresentationService;
use phpDocumentor\Presentation\Type\TypeProvider;
use phpDocumentor\Presentation\Type\TypeRenderer;
use phpDocumentor\Reflection\Type;

final class DefaultTypePresentationService implements TypePresentationService
{
    public function __construct(
        private readonly TypeProvider $provider,
        private readonly TypeRenderer $renderer,
    ) {
    }

    public function provide(Type|null $type): TypePresentation|null
    {
        return $this->provider->provide($type);
    }

    public function withRenderer(TypeRenderer $renderer): self
    {
        return new self($this->provider, $renderer);
    }

    /** @return string|list<string> */
    public function render(TypePresentation $type, string $presentation): string|array
    {
        return $this->renderer->render($type, $presentation);
    }
}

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

namespace phpDocumentor\Transformer\Writer\Twig\LinkRenderer;

use phpDocumentor\Transformer\Writer\Twig\LinkRenderer;
use Twig\Runtime\EscaperRuntime;

use function sprintf;

class HtmlFormatter
{
    public function __construct(
        private readonly EscaperRuntime $escaper = new EscaperRuntime(),
    ) {
    }

    public function formatLiteral(string $literal, string $presentation): string
    {
        if ($presentation === LinkRenderer::PRESENTATION_URL) {
            return $literal;
        }

        return $this->escaper->escape($literal, 'html');
    }

    public function format(Target $target): string
    {
        // plain text presentation of the url of the target, or if that is null for some reason: the title.
        if ($target->getPresentation() === LinkRenderer::PRESENTATION_URL) {
            return $target->getUrl() ?? $target->getTitle();
        }

        return $this->decorateWithAnchor(
            $this->decorateWithAbbreviation($target->getTitle(), $target),
            $target,
        );
    }

    private function decorateWithAbbreviation(string $caption, Target $target): string
    {
        if ($target->getAbbreviation() === null) {
            return $caption;
        }

        return sprintf('<abbr title="%s">%s</abbr>', $caption, $target->getAbbreviation());
    }

    private function decorateWithAnchor(string $caption, Target $target): string
    {
        if ($target->getUrl() === null) {
            return $caption;
        }

        return sprintf('<a href="%s">%s</a>', $target->getUrl(), $caption);
    }
}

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

namespace phpDocumentor\Descriptor\Tag;

use phpDocumentor\Descriptor\DocBlock\DescriptionDescriptor;
use phpDocumentor\Descriptor\TagDescriptor;
use phpDocumentor\Reflection\DocBlock\Description;
use phpDocumentor\Reflection\Type;

final class TemplateDescriptor extends TagDescriptor
{
    public function __construct(
        private readonly string $templateName,
        private readonly Type|null $bound,
        private readonly Type|null $default,
        private readonly string $display,
    ) {
        parent::__construct('template');
    }

    public function getTemplateName(): string
    {
        return $this->templateName;
    }

    public function getBound(): Type|null
    {
        return $this->bound;
    }

    public function getDefault(): Type|null
    {
        return $this->default;
    }

    public function getDescription(): DescriptionDescriptor
    {
        return new DescriptionDescriptor(new Description($this->display), []);
    }

    public function __toString(): string
    {
        return $this->display;
    }
}

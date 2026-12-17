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
use phpDocumentor\Reflection\Type;

/**
 * Descriptor representing a `@template` tag on a structural element.
 *
 * @api
 * @package phpDocumentor\AST\Tags
 */
class TemplateDescriptor extends TagDescriptor
{
    private Type|null $bound = null;

    private Type|null $default = null;

    public function __construct(
        string $name,
        private readonly string $templateName,
        DescriptionDescriptor|null $description = null,
    ) {
        parent::__construct($name, $description);
    }

    public function getTemplateName(): string
    {
        return $this->templateName;
    }

    public function getBound(): Type|null
    {
        return $this->bound;
    }

    public function setBound(Type|null $bound): void
    {
        $this->bound = $bound;
    }

    public function getDefault(): Type|null
    {
        return $this->default;
    }

    public function setDefault(Type|null $default): void
    {
        $this->default = $default;
    }

    public function __toString(): string
    {
        $result = $this->templateName;

        if ($this->bound !== null) {
            $result .= ' of ' . $this->bound;
        }

        if ($this->default !== null) {
            $result .= ' = ' . $this->default;
        }

        $description = (string) $this->description;
        if ($description !== '') {
            $result .= ' ' . $description;
        }

        return $result;
    }
}

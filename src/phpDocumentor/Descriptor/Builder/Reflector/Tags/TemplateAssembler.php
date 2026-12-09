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

namespace phpDocumentor\Descriptor\Builder\Reflector\Tags;

use phpDocumentor\Descriptor\Builder\Reflector\AssemblerAbstract;
use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\Reflection\DocBlock\Tags\Template;
use phpDocumentor\Reflection\Types\Mixed_;

/**
 * Constructs a new descriptor from the Reflector for a `@template` tag.
 *
 * @extends BaseTagAssembler<TemplateDescriptor, Template>
 */
class TemplateAssembler extends BaseTagAssembler
{
    /**
     * Creates a new Descriptor from the given Reflector.
     *
     * @param Template $data
     */
    public function buildDescriptor(object $data): TemplateDescriptor
    {
        $descriptor = new TemplateDescriptor($data->getName(), $data->getTemplateName());

        $bound = $data->getBound();
        if ($bound !== null && ! $bound instanceof Mixed_) {
            $descriptor->setBound(AssemblerAbstract::deduplicateTypes($bound));
        }

        $default = $data->getDefault();
        if ($default !== null && ! $default instanceof Mixed_) {
            $descriptor->setDefault(AssemblerAbstract::deduplicateTypes($default));
        }

        return $descriptor;
    }
}

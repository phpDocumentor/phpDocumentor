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

use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\Reflection\DocBlock\Tags\Template;

/** @extends BaseTagAssembler<TemplateDescriptor, Template> */
final class TemplateAssembler extends BaseTagAssembler
{
    /** @param Template $data */
    public function buildDescriptor(object $data): TemplateDescriptor
    {
        return new TemplateDescriptor($data->getTemplateName(), $data->getBound(), $data->getDefault(), (string) $data);
    }
}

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

namespace phpDocumentor\Compiler\ApiDocumentation\Pass;

use phpDocumentor\Compiler\ApiDocumentation\ApiDocumentationPass;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Descriptor\Collection;
use phpDocumentor\Descriptor\EnumDescriptor;
use phpDocumentor\Descriptor\InterfaceDescriptor;
use phpDocumentor\Descriptor\Interfaces\ApiDocumentationSet;
use phpDocumentor\Descriptor\Interfaces\MethodInterface;
use phpDocumentor\Descriptor\IsTyped;
use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\Descriptor\TraitDescriptor;
use phpDocumentor\Descriptor\Type\Template as TemplateType;
use phpDocumentor\Pipeline\Attribute\Stage;
use phpDocumentor\Reflection\PseudoTypes\ClassString;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\PseudoTypes\List_;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;

use function array_key_exists;
use function array_map;
use function array_replace;
use function iterator_to_array;
use function method_exists;

#[Stage('phpdoc.pipeline.api_documentation.compile', 8000, 'Resolve member-level generic templates')]
final class ResolveMemberTemplates extends ApiDocumentationPass
{
    protected function process(ApiDocumentationSet $subject): ApiDocumentationSet
    {
        foreach (['classes', 'interfaces', 'traits', 'enums'] as $index) {
            foreach ($subject->getIndex($index) as $type) {
                if (
                    ! ($type instanceof ClassDescriptor)
                    && ! ($type instanceof InterfaceDescriptor)
                    && ! ($type instanceof TraitDescriptor)
                    && ! ($type instanceof EnumDescriptor)
                ) {
                    continue;
                }

                $this->resolveTypeMembers($type);
            }
        }

        return $subject;
    }

    private function resolveTypeMembers(ClassDescriptor|InterfaceDescriptor|TraitDescriptor|EnumDescriptor $type): void
    {
        if (
            $type instanceof ClassDescriptor
            || $type instanceof InterfaceDescriptor
            || $type instanceof TraitDescriptor
        ) {
            foreach ($type->getProperties() as $property) {
                $this->resolveTyped($property);
            }
        }

        foreach ($type->getConstants() as $constant) {
            $this->resolveTyped($constant);
        }

        foreach ($type->getMethods() as $method) {
            $this->resolveMethod($method);
        }
    }

    private function resolveMethod(MethodInterface $method): void
    {
        $templates = $this->templates($method);
        if ($templates === []) {
            return;
        }

        foreach ($method->getTags() as $tagCollection) {
            foreach ($tagCollection as $tag) {
                $this->resolveTyped($tag, $templates);
            }
        }

        foreach ($method->getArguments() as $argument) {
            $argument->setType($this->replace($argument->getType(), $templates));
        }
    }

    /** @param array<string, Type|null>|null $templates */
    private function resolveTyped(object $descriptor, array|null $templates = null): void
    {
        if (! $descriptor instanceof IsTyped) {
            return;
        }

        $templates = $templates === null
            ? $this->templates($descriptor)
            : array_replace($templates, $this->templates($descriptor));
        if ($templates === []) {
            return;
        }

        $descriptor->setType($this->replace($descriptor->getType(), $templates));
    }

    /** @return array<string, Type|null> */
    private function templates(object $descriptor): array
    {
        if (! method_exists($descriptor, 'getTags')) {
            return [];
        }

        $templates = [];
        foreach ($descriptor->getTags()->fetch('template', new Collection()) as $tag) {
            if (! $tag instanceof TemplateDescriptor) {
                continue;
            }

            $bound = $tag->getBound();
            $templates[$tag->getTemplateName()] = $bound !== null && (string) $bound !== 'mixed'
                ? $bound
                : null;
        }

        return $templates;
    }

    /** @param array<string, Type|null> $templates */
    private function replace(Type|null $type, array $templates): Type|null
    {
        if ($type === null) {
            return null;
        }

        if ($type instanceof Generic) {
            $types = array_map(fn (Type $child): Type => $this->replace($child, $templates), $type->getTypes());

            return new Generic($type->getFqsen(), $types);
        }

        if ($type instanceof List_) {
            return new List_($this->replace($type->getOriginalValueType(), $templates));
        }

        if ($type instanceof Array_) {
            return new Array_(
                $this->replace($type->getOriginalValueType(), $templates),
                $this->replace($type->getOriginalKeyType(), $templates),
            );
        }

        if ($type instanceof ClassString) {
            return $type;
        }

        if ($type instanceof Compound) {
            $types = array_map(
                fn (Type $child): Type => $this->replace($child, $templates),
                iterator_to_array($type->getIterator()),
            );

            return new Compound($types);
        }

        if ($type instanceof Nullable) {
            return new Nullable($this->replace($type->getActualType(), $templates));
        }

        if ($type instanceof Object_ && $type->getFqsen() !== null) {
            $name = $type->getFqsen()->getName();

            if (! array_key_exists($name, $templates)) {
                return $type;
            }

            return $templates[$name] ?? new TemplateType($name);
        }

        return $type;
    }
}

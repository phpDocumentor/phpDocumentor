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
use phpDocumentor\Descriptor\FunctionDescriptor;
use phpDocumentor\Descriptor\InterfaceDescriptor;
use phpDocumentor\Descriptor\Interfaces\ApiDocumentationSet;
use phpDocumentor\Descriptor\Interfaces\ClassInterface;
use phpDocumentor\Descriptor\Interfaces\ConstantInterface;
use phpDocumentor\Descriptor\Interfaces\DocBlock\TagInterface;
use phpDocumentor\Descriptor\Interfaces\ElementInterface;
use phpDocumentor\Descriptor\Interfaces\FunctionInterface;
use phpDocumentor\Descriptor\Interfaces\InterfaceInterface;
use phpDocumentor\Descriptor\Interfaces\MethodInterface;
use phpDocumentor\Descriptor\Interfaces\NamespaceInterface;
use phpDocumentor\Descriptor\Interfaces\PropertyInterface;
use phpDocumentor\Descriptor\Interfaces\TraitInterface;
use phpDocumentor\Descriptor\Tag\BaseTypes\TypedAbstract;
use phpDocumentor\Descriptor\Tag\MethodDescriptor as MethodTagDescriptor;
use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\Descriptor\TraitDescriptor;
use phpDocumentor\Descriptor\ValueObjects\TemplateType;
use phpDocumentor\Pipeline\Attribute\Stage;
use phpDocumentor\Reflection\PseudoTypes\ArrayShape;
use phpDocumentor\Reflection\PseudoTypes\ArrayShapeItem;
use phpDocumentor\Reflection\PseudoTypes\ClassString;
use phpDocumentor\Reflection\PseudoTypes\Conditional;
use phpDocumentor\Reflection\PseudoTypes\ConditionalForParameter;
use phpDocumentor\Reflection\PseudoTypes\ConstExpression;
use phpDocumentor\Reflection\PseudoTypes\EnumString;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\PseudoTypes\InterfaceString;
use phpDocumentor\Reflection\PseudoTypes\IntMask;
use phpDocumentor\Reflection\PseudoTypes\IntMaskOf;
use phpDocumentor\Reflection\PseudoTypes\KeyOf;
use phpDocumentor\Reflection\PseudoTypes\List_;
use phpDocumentor\Reflection\PseudoTypes\ListShape;
use phpDocumentor\Reflection\PseudoTypes\ListShapeItem;
use phpDocumentor\Reflection\PseudoTypes\NonEmptyArray;
use phpDocumentor\Reflection\PseudoTypes\NonEmptyList;
use phpDocumentor\Reflection\PseudoTypes\ObjectShape;
use phpDocumentor\Reflection\PseudoTypes\ObjectShapeItem;
use phpDocumentor\Reflection\PseudoTypes\OffsetAccess;
use phpDocumentor\Reflection\PseudoTypes\PrivatePropertiesOf;
use phpDocumentor\Reflection\PseudoTypes\PropertiesOf;
use phpDocumentor\Reflection\PseudoTypes\ProtectedPropertiesOf;
use phpDocumentor\Reflection\PseudoTypes\PublicPropertiesOf;
use phpDocumentor\Reflection\PseudoTypes\TraitString;
use phpDocumentor\Reflection\PseudoTypes\ValueOf;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\CallableParameter;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Intersection;
use phpDocumentor\Reflection\Types\Iterable_;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;

use function array_map;
use function iterator_to_array;
use function trim;

#[Stage(
    'phpdoc.pipeline.api_documentation.compile',
    12000,
    'Resolve template type references',
)]
final class ResolveTemplateTypes extends ApiDocumentationPass
{
    protected function process(ApiDocumentationSet $subject): ApiDocumentationSet
    {
        foreach ($subject->getIndex('classes')->filter(ClassDescriptor::class) as $class) {
            $this->processStructuralContainer($class);
        }

        foreach ($subject->getIndex('interfaces')->filter(InterfaceDescriptor::class) as $interface) {
            $this->processStructuralContainer($interface);
        }

        foreach ($subject->getIndex('traits')->filter(TraitDescriptor::class) as $trait) {
            $this->processStructuralContainer($trait);
        }

        foreach ($subject->getIndex('enums')->filter(EnumDescriptor::class) as $enum) {
            $namespace = $this->normalizeNamespace($enum);
            foreach ($enum->getMethods() as $method) {
                $this->processMethod($method, [], $namespace);
            }
        }

        foreach ($subject->getIndex('functions')->filter(FunctionDescriptor::class) as $function) {
            $this->processFunction($function);
        }

        return $subject;
    }

    private function processStructuralContainer(
        ClassInterface|InterfaceInterface|TraitInterface $container,
    ): void {
        $namespace = $this->normalizeNamespace($container);
        $containerTemplates = $this->collectTemplateMap($container, $namespace);

        if ($containerTemplates !== []) {
            $this->rewriteTags($container->getTags(), $containerTemplates);

            foreach ($container->getConstants() as $constant) {
                $this->processConstant($constant, $containerTemplates);
            }

            foreach ($container->getProperties() as $property) {
                $this->processProperty($property, $containerTemplates);
            }
        }

        foreach ($container->getMethods() as $method) {
            $this->processMethod($method, $containerTemplates, $namespace);
        }
    }

    /** @param array<string, string> $templates */
    private function processConstant(ConstantInterface $constant, array $templates): void
    {
        $type = $constant->getType();
        if ($type !== null) {
            $constant->setType($this->rewriteType($type, $templates));
        }

        $this->rewriteTags($constant->getTags(), $templates);
    }

    /** @param array<string, string> $templates */
    private function processProperty(PropertyInterface $property, array $templates): void
    {
        $type = $property->getType();
        if ($type !== null) {
            $property->setType($this->rewriteType($type, $templates));
        }

        $this->rewriteTags($property->getTags(), $templates);

        foreach ($property->getHooks() as $hook) {
            foreach ($hook->getArguments() as $argument) {
                $argType = $argument->getType();
                if ($argType === null) {
                    continue;
                }

                $argument->setType($this->rewriteType($argType, $templates));
            }

            $this->rewriteTags($hook->getTags(), $templates);
        }
    }

    /** @param array<string, string> $parentTemplates */
    private function processMethod(
        MethodInterface $method,
        array $parentTemplates,
        string $namespace,
    ): void {
        $templates = $parentTemplates + $this->collectTemplateMap($method, $namespace);
        if ($templates === []) {
            return;
        }

        foreach ($method->getArguments() as $argument) {
            $type = $argument->getType();
            if ($type === null) {
                continue;
            }

            $argument->setType($this->rewriteType($type, $templates));
        }

        $this->rewriteTags($method->getTags(), $templates);
    }

    private function processFunction(FunctionInterface $function): void
    {
        $namespace = $this->normalizeNamespace($function);
        $templates = $this->collectTemplateMap($function, $namespace);
        if ($templates === []) {
            return;
        }

        foreach ($function->getArguments() as $argument) {
            $type = $argument->getType();
            if ($type === null) {
                continue;
            }

            $argument->setType($this->rewriteType($type, $templates));
        }

        $this->rewriteTags($function->getTags(), $templates);
    }

    /**
     * @param Collection<Collection<TagInterface>> $tagCollections
     * @param array<string, string> $templates
     */
    private function rewriteTags(Collection $tagCollections, array $templates): void
    {
        foreach ($tagCollections as $tags) {
            foreach ($tags as $tag) {
                if ($tag instanceof TypedAbstract) {
                    $type = $tag->getType();
                    if ($type !== null) {
                        $tag->setType($this->rewriteType($type, $templates));
                    }

                    continue;
                }

                if ($tag instanceof TemplateDescriptor) {
                    $bound = $tag->getBound();
                    if ($bound !== null) {
                        $tag->setBound($this->rewriteType($bound, $templates));
                    }

                    $default = $tag->getDefault();
                    if ($default !== null) {
                        $tag->setDefault($this->rewriteType($default, $templates));
                    }

                    continue;
                }

                if (! $tag instanceof MethodTagDescriptor) {
                    continue;
                }

                $response = $tag->getResponse();
                $responseType = $response?->getType();
                if ($response !== null && $responseType !== null) {
                    $response->setType($this->rewriteType($responseType, $templates));
                }

                foreach ($tag->getArguments() as $argument) {
                    $argType = $argument->getType();
                    if ($argType === null) {
                        continue;
                    }

                    $argument->setType($this->rewriteType($argType, $templates));
                }
            }
        }
    }

    /** @return array<string, string> Map of namespace-qualified FQSEN => template name */
    private function collectTemplateMap(ElementInterface $element, string $namespace): array
    {
        $templateTags = $element->getTags()->fetch(
            'template',
            Collection::fromInterfaceString(TagInterface::class),
        );

        $map = [];
        foreach ($templateTags->filter(TemplateDescriptor::class) as $tag) {
            $templateName = $tag->getTemplateName();
            $fqsen = ($namespace === '' ? '' : '\\' . $namespace) . '\\' . $templateName;
            $map[$fqsen] = $templateName;
        }

        return $map;
    }

    private function normalizeNamespace(ElementInterface $element): string
    {
        $namespace = $element->getNamespace();
        if ($namespace instanceof NamespaceInterface) {
            $namespace = (string) $namespace->getFullyQualifiedStructuralElementName();
        }

        return trim((string) $namespace, '\\');
    }

    /** @param array<string, string> $templates */
    private function rewriteType(Type $type, array $templates): Type
    {
        if ($type::class === Object_::class) {
            $fqsen = $type->getFqsen();
            if ($fqsen !== null && isset($templates[(string) $fqsen])) {
                return new TemplateType($templates[(string) $fqsen]);
            }

            return $type;
        }

        if ($type instanceof Generic) {
            return new Generic(
                $type->getFqsen(),
                array_map(
                    fn (Type $inner): Type => $this->rewriteType($inner, $templates),
                    $type->getTypes(),
                ),
            );
        }

        if ($type instanceof ClassString) {
            $inner = $type->getGenericType();

            return $inner !== null ? new ClassString($this->rewriteType($inner, $templates)) : $type;
        }

        if ($type instanceof InterfaceString) {
            $inner = $type->getGenericType();

            return $inner !== null ? new InterfaceString($this->rewriteType($inner, $templates)) : $type;
        }

        if ($type instanceof EnumString) {
            $inner = $type->getGenericType();

            return $inner !== null ? new EnumString($this->rewriteType($inner, $templates)) : $type;
        }

        if ($type instanceof TraitString) {
            $inner = $type->getGenericType();

            return $inner !== null ? new TraitString($this->rewriteType($inner, $templates)) : $type;
        }

        if ($type instanceof Nullable) {
            return new Nullable($this->rewriteType($type->getActualType(), $templates));
        }

        if ($type instanceof Compound) {
            return new Compound(
                array_map(
                    fn (Type $inner): Type => $this->rewriteType($inner, $templates),
                    iterator_to_array($type, false),
                ),
            );
        }

        if ($type instanceof Intersection) {
            return new Intersection(
                array_map(
                    fn (Type $inner): Type => $this->rewriteType($inner, $templates),
                    iterator_to_array($type, false),
                ),
            );
        }

        if ($type instanceof NonEmptyList) {
            $valueType = $type->getOriginalValueType();

            return new NonEmptyList($valueType !== null ? $this->rewriteType($valueType, $templates) : null);
        }

        if ($type instanceof List_) {
            $valueType = $type->getOriginalValueType();

            return new List_($valueType !== null ? $this->rewriteType($valueType, $templates) : null);
        }

        if ($type instanceof NonEmptyArray) {
            $valueType = $type->getOriginalValueType();
            $keyType = $type->getOriginalKeyType();

            return new NonEmptyArray(
                $valueType !== null ? $this->rewriteType($valueType, $templates) : null,
                $keyType !== null ? $this->rewriteType($keyType, $templates) : null,
            );
        }

        if ($type instanceof ListShape) {
            return new ListShape(
                ...array_map(
                    fn (ArrayShapeItem $item): ListShapeItem => new ListShapeItem(
                        $item->getKey(),
                        $this->rewriteType($item->getValue(), $templates),
                        $item->isOptional(),
                    ),
                    $type->getItems(),
                ),
            );
        }

        if ($type instanceof ArrayShape) {
            return new ArrayShape(
                ...array_map(
                    fn (ArrayShapeItem $item): ArrayShapeItem => new ArrayShapeItem(
                        $item->getKey(),
                        $this->rewriteType($item->getValue(), $templates),
                        $item->isOptional(),
                    ),
                    $type->getItems(),
                ),
            );
        }

        if ($type instanceof ObjectShape) {
            return new ObjectShape(
                ...array_map(
                    fn (ObjectShapeItem $item): ObjectShapeItem => new ObjectShapeItem(
                        $item->getKey(),
                        $this->rewriteType($item->getValue(), $templates),
                        $item->isOptional(),
                    ),
                    $type->getItems(),
                ),
            );
        }

        if ($type::class === Array_::class) {
            $valueType = $type->getOriginalValueType();
            $keyType = $type->getOriginalKeyType();

            return new Array_(
                $valueType !== null ? $this->rewriteType($valueType, $templates) : null,
                $keyType !== null ? $this->rewriteType($keyType, $templates) : null,
            );
        }

        if ($type instanceof Iterable_) {
            $valueType = $type->getOriginalValueType();
            $keyType = $type->getOriginalKeyType();

            return new Iterable_(
                $valueType !== null ? $this->rewriteType($valueType, $templates) : null,
                $keyType !== null ? $this->rewriteType($keyType, $templates) : null,
            );
        }

        if ($type instanceof Callable_) {
            $parameters = array_map(
                fn (CallableParameter $param): CallableParameter => new CallableParameter(
                    $this->rewriteType($param->getType(), $templates),
                    $param->getName(),
                    $param->isReference(),
                    $param->isVariadic(),
                    $param->isOptional(),
                ),
                $type->getParameters(),
            );
            $returnType = $type->getReturnType();

            return new Callable_(
                $type->getIdentifier(),
                $parameters,
                $returnType !== null ? $this->rewriteType($returnType, $templates) : null,
            );
        }

        if ($type instanceof KeyOf) {
            return new KeyOf($this->rewriteType($type->getType(), $templates));
        }

        if ($type instanceof ValueOf) {
            return new ValueOf($this->rewriteType($type->getType(), $templates));
        }

        if ($type instanceof PublicPropertiesOf) {
            return new PublicPropertiesOf($this->rewriteType($type->getType(), $templates));
        }

        if ($type instanceof ProtectedPropertiesOf) {
            return new ProtectedPropertiesOf($this->rewriteType($type->getType(), $templates));
        }

        if ($type instanceof PrivatePropertiesOf) {
            return new PrivatePropertiesOf($this->rewriteType($type->getType(), $templates));
        }

        if ($type::class === PropertiesOf::class) {
            return new PropertiesOf($this->rewriteType($type->getType(), $templates));
        }

        if ($type instanceof IntMaskOf) {
            return new IntMaskOf($this->rewriteType($type->getType(), $templates));
        }

        if ($type instanceof IntMask) {
            return new IntMask(
                ...array_map(
                    fn (Type $inner): Type => $this->rewriteType($inner, $templates),
                    $type->getTypes(),
                ),
            );
        }

        if ($type instanceof OffsetAccess) {
            return new OffsetAccess(
                $this->rewriteType($type->getType(), $templates),
                $this->rewriteType($type->getOffset(), $templates),
            );
        }

        if ($type instanceof Conditional) {
            return new Conditional(
                $type->isNegated(),
                $this->rewriteType($type->getSubjectType(), $templates),
                $this->rewriteType($type->getTargetType(), $templates),
                $this->rewriteType($type->getIf(), $templates),
                $this->rewriteType($type->getElse(), $templates),
            );
        }

        if ($type instanceof ConditionalForParameter) {
            return new ConditionalForParameter(
                $type->isNegated(),
                $type->getParameterName(),
                $this->rewriteType($type->getTargetType(), $templates),
                $this->rewriteType($type->getIf(), $templates),
                $this->rewriteType($type->getElse(), $templates),
            );
        }

        if ($type instanceof ConstExpression) {
            return new ConstExpression(
                $this->rewriteType($type->getOwner(), $templates),
                $type->getExpression(),
            );
        }

        return $type;
    }
}

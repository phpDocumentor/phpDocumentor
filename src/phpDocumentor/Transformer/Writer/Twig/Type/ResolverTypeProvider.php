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

use phpDocumentor\Descriptor\Interfaces\ApiDocumentationSet;
use phpDocumentor\Presentation\Type\ChildPart;
use phpDocumentor\Presentation\Type\LiteralPart;
use phpDocumentor\Presentation\Type\Node;
use phpDocumentor\Presentation\Type\Syntax;
use phpDocumentor\Presentation\Type\Target;
use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Presentation\Type\TypePresentationKind;
use phpDocumentor\Presentation\Type\TypeProvider;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\PseudoTypes\List_;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\AggregatedType;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\CallableParameter;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Intersection;
use phpDocumentor\Reflection\Types\Iterable_;
use phpDocumentor\Reflection\Types\Mixed_;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;

use function array_map;
use function count;
use function iterator_to_array;
use function str_starts_with;

final class ResolverTypeProvider implements TypeProvider
{
    public function __construct(private readonly ApiDocumentationSet $apiSet)
    {
    }

    public function provide(Type|null $type): TypePresentation|null
    {
        return $type === null ? null : $this->present($type);
    }

    private function present(Type $type): TypePresentation
    {
        if ($type instanceof Nullable) {
            $child = $this->present($type->getActualType());

            return new Node(
                TypePresentationKind::Composite,
                (string) $type,
                null,
                [$child, new Node(TypePresentationKind::Named, 'null')],
                new Syntax([new ChildPart(0), new LiteralPart('|'), new ChildPart(1)]),
            );
        }

        if ($type instanceof Generic) {
            $children = [];
            $parts = [];
            $name = $type->getFqsen() === null ? 'object' : (string) $type->getFqsen();
            $children[] = $this->presentObjectName($name, $type->getFqsen());
            $parts[] = new ChildPart(0);
            $parts[] = new LiteralPart('<');
            foreach ($type->getTypes() as $index => $childType) {
                if ($index !== 0) {
                    $parts[] = new LiteralPart(', ');
                }

                $parts[] = new ChildPart(count($children));
                $children[] = $this->present($childType);
            }

            $parts[] = new LiteralPart('>');

            return new Node(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
        }

        if ($type instanceof List_) {
            if ($type->getOriginalValueType() === null) {
                return new Node(TypePresentationKind::Named, (string) $type);
            }

            return new Node(
                TypePresentationKind::Composite,
                (string) $type,
                null,
                [$this->present($type->getOriginalValueType())],
                new Syntax([new LiteralPart('list<'), new ChildPart(0), new LiteralPart('>')]),
            );
        }

        if ($type instanceof Iterable_) {
            if ($type->getOriginalValueType() === null) {
                return new Node(TypePresentationKind::Named, (string) $type);
            }

            $children = [];
            $parts = [new LiteralPart('iterable<')];
            if ($type->getOriginalKeyType() !== null) {
                $children[] = $this->present($type->getOriginalKeyType());
                $parts[] = new ChildPart(0);
                $parts[] = new LiteralPart(', ');
            }

            $children[] = $this->present($type->getOriginalValueType());
            $parts[] = new ChildPart(count($children) - 1);
            $parts[] = new LiteralPart('>');

            return new Node(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
        }

        if ($type instanceof Array_) {
            $children = [];
            $parts = [];
            if ($type->getOriginalKeyType() === null) {
                if ($type->getValueType() instanceof Mixed_) {
                    return new Node(TypePresentationKind::Named, 'array');
                }

                $children[] = $this->present($type->getValueType());
                $parts = [new LiteralPart('('), new ChildPart(0), new LiteralPart(')[]')];
                if (! $type->getValueType() instanceof Compound) {
                    $parts = [new ChildPart(0), new LiteralPart('[]')];
                }
            } else {
                $children[] = $this->present($type->getKeyType());
                $children[] = $this->present($type->getValueType());
                $parts = [
                    new LiteralPart('array<'),
                    new ChildPart(0),
                    new LiteralPart(', '),
                    new ChildPart(1),
                    new LiteralPart('>'),
                ];
            }

            return new Node(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
        }

        if ($type instanceof Callable_) {
            if ($type->getParameters() === [] && $type->getReturnType() === null) {
                return new Node(TypePresentationKind::Named, (string) $type);
            }

            $children = [];
            $parts = [new LiteralPart($type->getIdentifier() . '(')];
            foreach ($type->getParameters() as $index => $parameter) {
                if ($index !== 0) {
                    $parts[] = new LiteralPart(', ');
                }

                $parts[] = new ChildPart(count($children));
                $children[] = $this->presentCallableParameter($parameter);
            }

            $parts[] = new LiteralPart(')');
            if ($type->getReturnType() !== null) {
                $parts[] = new LiteralPart(': ');
                $parts[] = new ChildPart(count($children));
                $children[] = $this->present($type->getReturnType());
            }

            return new Node(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
        }

        if ($type instanceof AggregatedType) {
            $children = array_map(
                fn (Type $child): TypePresentation => $this->present($child),
                iterator_to_array($type),
            );
            $separator = $type instanceof Intersection ? '&' : '|';
            $parts = [];
            foreach ($children as $index => $child) {
                if ($index !== 0) {
                    $parts[] = new LiteralPart($separator);
                }

                $parts[] = new ChildPart($index);
            }

            return new Node(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
        }

        if ($type instanceof Object_ && $type->getFqsen() !== null) {
            return $this->presentObjectName((string) $type->getFqsen(), $type->getFqsen());
        }

        return new Node(
            str_starts_with($type::class, 'phpDocumentor\\Reflection\\Types\\')
                ? TypePresentationKind::Named
                : TypePresentationKind::Opaque,
            (string) $type,
        );
    }

    private function presentObjectName(string $text, Fqsen|null $fqsen): TypePresentation
    {
        $target = $fqsen !== null && $this->apiSet->findElement($fqsen) !== null
            ? new Target((string) $fqsen)
            : null;

        return new Node(TypePresentationKind::Named, $text, $target);
    }

    private function presentCallableParameter(CallableParameter $parameter): TypePresentation
    {
        $suffix = '';
        if ($parameter->getName() !== null) {
            $suffix = ' ';
        }

        if ($parameter->isVariadic()) {
            $suffix .= '...';
        }

        if ($parameter->isReference()) {
            $suffix .= '&';
        }

        if ($parameter->getName() !== null) {
            $suffix .= '$' . $parameter->getName();
        }

        if ($parameter->isOptional()) {
            $suffix .= '=';
        }

        $parts = [new ChildPart(0)];
        if ($suffix !== '') {
            $parts[] = new LiteralPart($suffix);
        }

        return new Node(
            TypePresentationKind::Composite,
            (string) $parameter,
            null,
            [$this->present($parameter->getType())],
            new Syntax($parts),
        );
    }
}

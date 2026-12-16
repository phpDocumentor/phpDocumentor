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

namespace phpDocumentor\Presentation\Type\Mapper;

use phpDocumentor\Presentation\Type\ChildPart;
use phpDocumentor\Presentation\Type\LiteralPart;
use phpDocumentor\Presentation\Type\Syntax;
use phpDocumentor\Presentation\Type\TypeNode;
use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Presentation\Type\TypePresentationKind;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\CallableParameter;

use function assert;
use function count;

final class CallableTypeMapper implements TypePresentationMapper
{
    public function supports(Type $type): bool
    {
        return $type instanceof Callable_;
    }

    public function map(Type $type, TypePresentationMapperContext $context): TypePresentation
    {
        assert($type instanceof Callable_);
        if ($type->getParameters() === [] && $type->getReturnType() === null) {
            return new TypeNode(TypePresentationKind::Named, (string) $type);
        }

        $children = [];
        $parts = [new LiteralPart($type->getIdentifier() . '(')];
        foreach ($type->getParameters() as $index => $parameter) {
            if ($index !== 0) {
                $parts[] = new LiteralPart(', ');
            }

            $parts[] = new ChildPart(count($children));
            $children[] = $this->presentParameter($parameter, $context);
        }

        $parts[] = new LiteralPart(')');
        if ($type->getReturnType() !== null) {
            $parts[] = new LiteralPart(': ');
            $parts[] = new ChildPart(count($children));
            $children[] = $context->map($type->getReturnType());
        }

        return new TypeNode(TypePresentationKind::Composite, (string) $type, null, $children, new Syntax($parts));
    }

    private function presentParameter(
        CallableParameter $parameter,
        TypePresentationMapperContext $context,
    ): TypePresentation {
        $suffix = $parameter->getName() === null ? '' : ' ';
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

        return new TypeNode(
            TypePresentationKind::Composite,
            (string) $parameter,
            null,
            [$context->map($parameter->getType())],
            new Syntax($parts),
        );
    }
}

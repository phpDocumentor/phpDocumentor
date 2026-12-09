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

use InvalidArgumentException;
use phpDocumentor\Reflection\PseudoTypes\ClassString;
use phpDocumentor\Reflection\PseudoTypes\EnumString;
use phpDocumentor\Reflection\PseudoTypes\InterfaceString;
use phpDocumentor\Reflection\PseudoTypes\TraitString;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Intersection;
use phpDocumentor\Transformer\Writer\Twig\LinkRendererInterface;

use function assert;
use function implode;
use function is_array;

final class ClassStringAdapter implements LinkRendererInterface
{
    public function __construct(private readonly LinkRendererInterface $rendererChain)
    {
    }

    /** @param mixed $value */
    public function supports($value): bool
    {
        return $value instanceof ClassString
            || $value instanceof InterfaceString
            || $value instanceof EnumString
            || $value instanceof TraitString;
    }

    /** @param mixed $value */
    public function render($value, string $presentation): string
    {
        if ($this->supports($value) === false) {
            throw new InvalidArgumentException('The given value is not supported by this adapter');
        }

        assert(
            $value instanceof ClassString
            || $value instanceof InterfaceString
            || $value instanceof EnumString
            || $value instanceof TraitString,
        );

        $keyword = match (true) {
            $value instanceof ClassString => 'class-string',
            $value instanceof InterfaceString => 'interface-string',
            $value instanceof EnumString => 'enum-string',
            $value instanceof TraitString => 'trait-string',
        };

        $genericType = $value->getGenericType();
        if ($genericType === null) {
            return $keyword;
        }

        return $keyword . '&lt;' . $this->renderType($genericType, $presentation) . '&gt;';
    }

    private function renderType(Type $type, string $presentation): string
    {
        if ($type instanceof Compound) {
            $parts = [];
            foreach ($type as $inner) {
                $renderedInner = $this->renderType($inner, $presentation);
                $parts[] = $inner instanceof Intersection ? '(' . $renderedInner . ')' : $renderedInner;
            }

            return implode('|', $parts);
        }

        if ($type instanceof Intersection) {
            $parts = [];
            foreach ($type as $inner) {
                $parts[] = $this->renderType($inner, $presentation);
            }

            return implode('&', $parts);
        }

        $rendered = $this->rendererChain->render($type, $presentation);
        if (! is_array($rendered)) {
            return $rendered;
        }

        return implode('|', $rendered);
    }
}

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

namespace phpDocumentor\Presentation\Type\Provider;

use phpDocumentor\Descriptor\Interfaces\ApiDocumentationSet;
use phpDocumentor\Presentation\Type\Mapper\AggregatedTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\ArrayTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\CallableTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\GenericTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\IterableTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\ListTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\NullableTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\ObjectTypeMapper;
use phpDocumentor\Presentation\Type\Mapper\TypePresentationMapper;
use phpDocumentor\Presentation\Type\Mapper\TypePresentationMapperContext;
use phpDocumentor\Presentation\Type\Target;
use phpDocumentor\Presentation\Type\TypeNode;
use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Presentation\Type\TypePresentationKind;
use phpDocumentor\Presentation\Type\TypeProvider;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Type;

use function str_starts_with;

/**
 * Adapts resolver types to the format-neutral presentation tree.
 *
 * The type-specific syntax is delegated to strategies so that this class only
 * owns recursion, strategy selection, and local symbol target resolution.
 */
final class ResolverTypeProvider implements TypeProvider, TypePresentationMapperContext
{
    /** @var list<TypePresentationMapper> */
    private readonly array $strategies;

    /** @param list<TypePresentationMapper>|null $strategies */
    public function __construct(
        private readonly ApiDocumentationSet $apiSet,
        array|null $strategies = null,
    ) {
        $this->strategies = $strategies ?? [
            new NullableTypeMapper(),
            new GenericTypeMapper(),
            new ListTypeMapper(),
            new IterableTypeMapper(),
            new ArrayTypeMapper(),
            new CallableTypeMapper(),
            new AggregatedTypeMapper(),
            new ObjectTypeMapper(),
        ];
    }

    public function provide(Type|null $type): TypePresentation|null
    {
        return $type === null ? null : $this->map($type);
    }

    public function map(Type $type): TypePresentation
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($type)) {
                return $strategy->map($type, $this);
            }
        }

        return new TypeNode(
            str_starts_with($type::class, 'phpDocumentor\\Reflection\\Types\\')
                ? TypePresentationKind::Named
                : TypePresentationKind::Opaque,
            (string) $type,
        );
    }

    public function presentObjectName(string $text, Fqsen|null $fqsen): TypePresentation
    {
        $target = $fqsen !== null && $this->apiSet->findElement($fqsen) !== null
            ? new Target((string) $fqsen)
            : null;

        return new TypeNode(TypePresentationKind::Named, $text, $target);
    }
}

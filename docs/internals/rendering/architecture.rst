Presentation architecture
#########################

.. include:: include.rst.txt

This page describes the technical composition of the presentation boundary.
For the high-level purpose and motivation, see :doc:`presentation`.

Architectural flow
==================

The intended rendering flow is::

    Internal descriptors and resolver values
                    |
                    v
              TypeProvider
                    |
                    v
          TypePresentation tree
                    |
                    v
              TypeRenderer
                    |
                    v
          Templates and output formats

The provider owns conversion from internal values to presentation values. The
renderer consumes only presentation values and applies rendering-context
concerns such as presentation modes, URL generation, escaping, and HTML
formatting.

Responsibilities and boundaries
===============================

Presentation values must remain independent of:

* Twig and template implementation details;
* HTML markup and escaping rules;
* router services and generated URLs;
* concrete descriptor instances;
* concrete resolver implementation classes.

Targets carry identity and origin, not URLs. URL generation belongs to the
renderer because routes depend on the output context.

The renderer must not accept a resolver value as an alternative input and must
not perform a second target lookup. A provider performs the mapping once, and
the renderer renders the resulting presentation tree.

Application seam
================

:php:class:`phpDocumentor\Presentation\Type\TypePresentationService` is the
application-facing composition seam. It exposes the configured provider and
renderer as one service:

* ``provide(Type|null)`` returns a presentation tree or ``null``;
* ``withRenderer(TypeRenderer)`` returns a renderer-context-bound copy;
* ``render(TypePresentation, string)`` renders a presentation value.

Consumers should depend on this service or on the public presentation
contracts rather than on a concrete provider, mapper, or renderer.

Providers and mappers
=====================

:php:class:`phpDocumentor\Presentation\Type\Provider\ResolverTypeProvider`
is the provider implementation for resolver types. It selects a type-specific
mapper and supplies the recursive mapping context.

The mapper implementations are internal composition components. Each mapper
handles one resolver family, such as arrays, callables, generics, aggregates,
iterables, lists, nullable values, or object names. Mappers may use resolver
details internally, but only presentation nodes leave the provider boundary.

Current scope
=============

The first presentation boundary is focused on typed values. It preserves
existing visible type text, local links, unresolved type text, and rendering
modes while allowing nested named types to have independent targets.

The presentation layer does not currently own external documentation catalog
loading, catalog validation, or external symbol resolution. Those concerns may
provide additional targets later, but they must continue to enter through the
provider boundary rather than through renderer-specific lookups.

Related documents
=================

* :doc:`presentation` introduces the purpose of the presentation layer.
* :doc:`template-migration` describes the migration path for templates.
* :doc:`type-presentation` documents the detailed type-presentation tree.

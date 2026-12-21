Template migration
##################

.. include:: include.rst.txt

This document describes how rendering consumers should move from the legacy
resolver and descriptor objects to the presentation layer.

For the component responsibilities and boundaries, see
:doc:`architecture`.

Legacy consumption
==================

Existing consumers may continue to use
:php:meth:`phpDocumentor\Descriptor\Interfaces\IsTyped::getType` during the
migration. That method returns the original resolver object and remains
available for compatibility.

New rendering integrations must not make the resolver object their rendering
contract. Resolver and descriptor classes are internal models and may change
independently of templates.

Migrating a template
====================

When migrating a template or rendering helper:

1. Identify the resolver or descriptor value currently passed to the template.
2. Request a :php:class:`phpDocumentor\Presentation\Type\TypePresentation`
   before entering the template boundary.
3. Pass the presentation value to the configured
   :php:class:`phpDocumentor\Presentation\Type\TypeRenderer`.
4. Keep HTML escaping, URL generation, and presentation modes in the renderer.
5. Only inspect the tree directly when the template genuinely needs
   structure that the standard renderer does not expose.

The legacy pattern is conceptually equivalent to::

    value = typed.getType()
    output = legacyTypeRenderer.render(value)

The presentation pattern is::

    presentation = typePresentationService.provide(typed.getType())
    output = typePresentationService.render(presentation, mode)

The concrete Twig integration may expose this through an existing route or
helper rather than these exact calls. The important boundary is that the
renderer receives a :php:class:`phpDocumentor\Presentation\Type\TypePresentation`,
not a resolver object.

Compatibility rules
===================

The migration must preserve:

* visible type text;
* local links;
* unresolved type rendering;
* URL and normal presentation modes;
* legacy short-array and callable formatting.

The presentation layer is not a second resolver. It must not perform symbol
resolution independently of the configured provider, and a renderer must not
repeat provider work after receiving a presentation tree.

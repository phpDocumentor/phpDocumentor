Presentation layer
##################

.. include:: include.rst.txt

The presentation layer is the boundary between phpDocumentor's internal model
and rendering consumers. It gives templates and renderers a stable,
format-neutral representation without requiring them to depend on concrete
descriptor or resolver classes.

Purpose
=======

The internal compiler and resolver model is optimized for understanding and
building documentation. Rendering consumers have different needs: they need
displayable values, independently linkable leaves, preserved syntax, and
enough structure to render the result in a particular output format.

The presentation layer provides that shared language between the internal
model and the rendering system. It allows the internal model and rendering
formats to evolve independently while keeping the information needed by
templates and renderers.

The technical composition of this boundary is described in
:doc:`architecture`.

What the layer provides
=======================

The initial presentation layer focuses on typed values. It preserves visible
type text, local links, unresolved type text, and rendering modes while
allowing nested named types to have independent targets.

It deliberately does not turn the internal resolver model into a rendering
API. Templates and renderers consume presentation values rather than concrete
resolver or descriptor objects.

Migration
=========

Existing consumers may continue using
:php:meth:`phpDocumentor\Descriptor\Interfaces\IsTyped::getType` during the
migration. New rendering consumers must use
:php:class:`phpDocumentor\Presentation\Type\TypePresentation` values.

See :doc:`template-migration` for the migration path and
:doc:`type-presentation` for the detailed type-tree structure.

Reading guide
=============

* :doc:`architecture` describes the technical composition and responsibilities
  of each component.
* :doc:`template-migration` describes how existing templates move to the new
  boundary.
* :doc:`type-presentation` describes the detailed type-presentation tree.

External documentation catalogs and external symbol resolution are not part of
the current presentation-layer scope. They may provide additional targets in
the future, but must enter through the same presentation boundary.

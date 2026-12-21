Type presentation
##################

.. include:: include.rst.txt

The type presentation model is a format-neutral tree used between resolver
values and rendering consumers. It preserves the structure needed to render
links and syntax without exposing resolver implementation details to
templates.

Public boundary
===============

:php:class:`phpDocumentor\Presentation\Type\TypePresentation` is the common
contract for presentation nodes. It exposes the original text, an optional
target, ordered child presentations, and optional syntax information.

The concrete node hierarchy is:

.. code-block:: text

    TypePresentation
    └── TypeNode
        ├── NamedTypeNode
        ├── CompositeTypeNode
        └── OpaqueTypeNode

The node classes are in the
``phpDocumentor\Presentation\Type`` namespace and are format-neutral. They do
not contain HTML, URLs, router services, Twig objects, or descriptor objects.

Named nodes
===========

:php:class:`phpDocumentor\Presentation\Type\NamedTypeNode` represents a
single named type expression. It may have a
:php:class:`phpDocumentor\Presentation\Type\TypeTarget` when the name is
known to refer to a local documented element.

Examples include:

* ``string``;
* ``mixed``;
* ``\\App\\User``;
* ``null``;
* ``array``;
* ``callable`` for an empty callable expression.

The target contains identity and origin only. It does not contain a generated
URL. URL generation remains a renderer responsibility.

Composite nodes
===============

:php:class:`phpDocumentor\Presentation\Type\CompositeTypeNode` represents
an expression made from multiple parts. It requires:

* an ordered list of child :php:class:`phpDocumentor\Presentation\Type\TypePresentation`
  values;
* a :php:class:`phpDocumentor\Presentation\Type\TypeSyntax` describing how
  those children and literal text are combined.

Examples include:

* ``string|int``;
* ``array<string, \\App\\User>``;
* ``list<\\App\\User>``;
* ``callable(\\App\\Request): \\App\\Response``;
* ``\\App\\User|null``.

Nullable expressions use the ordinary composite representation. They contain
the actual type as one child, a literal ``|``, and a named ``null`` child.
There is no nullable-specific presentation node.

Opaque nodes
============

:php:class:`phpDocumentor\Presentation\Type\OpaqueTypeNode` preserves the
text of a resolver type whose internal structure is not modeled by the
presentation layer. It deliberately exposes no child structure or target.

Opaque nodes ensure that unsupported resolver forms remain visible without
requiring templates or renderers to understand every resolver class.

Syntax parts
============

:php:class:`phpDocumentor\Presentation\Type\TypeSyntax` contains an ordered
list of :php:class:`phpDocumentor\Presentation\Type\TypeSyntaxPart` values.
Each part describes one position in a composite expression.

:php:class:`phpDocumentor\Presentation\Type\LiteralPart` contains fixed text
such as ``<``, ``>``, ``|``, ``, ``, or ``: ``. Literal text remains
format-neutral and is escaped by the HTML renderer at the output boundary.

:php:class:`phpDocumentor\Presentation\Type\ChildPart` contains a zero-based
index into the parent presentation's
:php:meth:`phpDocumentor\Presentation\Type\TypePresentation::children`
result. It tells the renderer which child belongs at that position.

For ``array<string, \\App\\User>``, the syntax is conceptually::

    LiteralPart('array<')
    ChildPart(0)
    LiteralPart(', ')
    ChildPart(1)
    LiteralPart('>')

This separates structure from output formatting and allows each child to be
rendered independently.

Mapping resolver types
======================

:php:class:`phpDocumentor\Presentation\Type\Provider\ResolverTypeProvider`
is the public provider implementation for resolver types. It selects a
type-specific mapper and supplies the recursive mapping context.

The mapper implementations are internal composition components. Each mapper
handles one resolver family, such as arrays, callables, generics, aggregates,
iterables, lists, nullable values, or object names. Mappers may use resolver
details internally, but only presentation nodes leave the provider boundary.

Rendering the tree
==================

:php:class:`phpDocumentor\Presentation\Type\TypeRenderer` consumes the
presentation tree. A renderer:

* traverses composite children according to their syntax parts;
* renders literal parts in the requested output format;
* turns abstract targets into context-specific links;
* applies presentation modes;
* performs output-specific escaping and formatting.

The renderer must not resolve descriptors or resolver types again. The
provider owns the mapping and local target lookup; the renderer owns the
representation of the already-mapped target.

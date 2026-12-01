Select among multiple FQSEN-scoped catalogs
============================================

:Status: Needs review

Initiative
----------

External documentation catalogs

Problem
-------

A project may depend on several libraries whose external symbols are documented
by different catalog providers. Requiring project owners to merge those
catalogs manually makes updates difficult and prevents providers from
maintaining independent catalog artifacts.

Users
-----

* **Project owners** configure multiple local catalogs for one documentation
  build.
* **Documentation readers** follow each external symbol to the catalog that
  documents it.
* **Catalog providers** maintain independent catalogs without coordinating a
  combined file.

Feature
-------

As a project owner, I want to configure multiple FQSEN-scoped local catalogs,
so that each external type or API member can be resolved from the appropriate
catalog without merging catalog files.

User-visible outcome
~~~~~~~~~~~~~~~~~~~~

Given multiple configured catalogs, phpDocumentor searches catalogs whose
optional FQSEN selectors match a requested symbol. It searches them in
configuration order and uses the first matching catalog that contains the
symbol.

Example:

.. code-block:: xml

   <external-type-links>
       <catalog source="php.json"/>
       <catalog
           source="symfony.json"
           fqsen="Symfony\\Component"/>
   </external-type-links>

If the PHP catalog does not contain
``Symfony\Component\HttpFoundation\Response``, phpDocumentor continues to
the Symfony catalog.

In scope
--------

* Multiple ``<catalog>`` declarations.
* Local catalog sources.
* Optional ``fqsen`` selectors.
* FQSEN-prefix matching with symbol-boundary awareness.
* Catalogs without an ``fqsen`` selector as general fallbacks.
* Configuration-order search precedence.
* Searching later matching catalogs when an earlier matching catalog does not
  contain the requested symbol.
* Selection for external types.
* Selection for external API member symbols.
* Existing project-local precedence.
* Existing unresolved-symbol behavior when no catalog contains the symbol.

Out of scope
------------

* HTTP(S) catalog sources.
* Catalog downloading.
* Catalog caching.
* Catalog merging into a new artifact.
* Version selection.
* Guide member linking.
* Changes to the catalog JSON format.
* External summaries or signatures.

Constraints and dependencies
----------------------------

* Part 1 must define the catalog symbol and URL contract.
* Part 2 must provide local catalog configuration and external type linking.
* Part 3 must provide external API member linking where member selection is
  required.
* FQSEN matching must respect symbol boundaries. For example, ``DateTime``
  matches ``DateTime::add()`` but not ``DateTimeImmutable``.
* Existing project-local links must take precedence over external catalogs.
* Catalogs are searched in declaration order; no implicit specificity sorting
  is applied.

Acceptance criteria
-------------------

* [AC-1] A project can configure multiple local catalog declarations.
* [AC-2] A catalog without an ``fqsen`` selector can match any requested symbol.
* [AC-3] An ``fqsen`` selector matches symbols with that FQSEN prefix.
* [AC-4] FQSEN matching respects symbol boundaries.
* [AC-5] When multiple catalog declarations match a symbol, catalogs are
  searched in configuration order and the first catalog containing that symbol
  supplies the external link.
* [AC-6] A later matching catalog is searched when an earlier matching catalog
  does not contain the requested symbol.
* [AC-7] Different external types can resolve from different selected catalogs.
* [AC-8] External API member symbols can resolve from their selected catalog.
* [AC-9] Project-local types and members continue to take precedence over all
  external catalogs.
* [AC-10] A symbol absent from every matching catalog retains its existing
  unresolved rendering.
* [AC-11] Existing behavior remains unchanged when external linking is
  disabled.

Initial test strategy
---------------------

Coverage should include multiple local catalogs, empty and populated FQSEN
selectors, symbol-boundary matching, overlapping selectors, configuration-order
precedence, later-catalog fallback, type and member resolution, project-local
precedence, missing symbols, and disabled external linking.

Decisions
---------

* Multiple local catalog declarations are part of this feature.
* Catalog declarations are searched in configuration order.
* The first matching catalog containing the symbol supplies the link.
* Later matching catalogs are searched when an earlier matching catalog lacks
  the symbol.
* A catalog without an ``fqsen`` is a general fallback.
* Remote sources and caching are deferred to a later feature.

Open questions
-------------

* Should an invalid matching catalog be skipped so later matching catalogs can
  be searched, or should its validation state prevent lookup from continuing?

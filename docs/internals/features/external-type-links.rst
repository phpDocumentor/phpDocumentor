External documentation catalogs
================================

:Status: In progress

Problem
-------

Generated API documentation is only useful when readers can continue following
the symbols they encounter. phpDocumentor can resolve and link a symbol when
that symbol is part of the project being documented. It cannot provide the same
link when the symbol belongs to the PHP runtime or to an external library whose
API documentation is published elsewhere.

For example, a project may contain:

.. code-block:: php

   use Symfony\Component\HttpFoundation\Response;

   final class Controller
   {
       public function index(): Response
       {
           // ...
       }
   }

The generated documentation can display ``Response`` as a type, but the reader
may have no link to the Symfony documentation for
``Symfony\\Component\\HttpFoundation\\Response``. The reader must leave the
project documentation, search for the library manually, find the correct
version of its API documentation, and locate the matching class or member.

The same problem occurs for methods, properties, constants, scalar types, and
types nested inside PHPDoc expressions. It is particularly visible in library
documentation, where much of the public API intentionally refers to symbols
owned by another package or by PHP itself.

The destination does not have to be an API reference page. A catalog entry may
link a symbol to a tutorial, guide, or technical explanation that helps the
reader use it correctly. For example, an attribute could link to a document
that explains:

* when the attribute should be used;
* what its parameters mean;
* which parameter values are available; and
* how those options affect the runtime behavior.

This makes the catalog a way to connect a PHP symbol with the most useful
authoritative documentation, rather than only with a generated class or method
page.

There is currently no shared catalog contract that lets a documentation
provider publish mappings such as:

.. code-block:: text

   Symfony\Component\HttpFoundation\Response
   → https://symfony.example/docs/Response.html

   DateTime::add()
   → https://www.php.net/manual/en/datetime.add.php

Without a common contract:

* library authors must maintain provider-specific or undocumented mappings;
* documentation tools cannot consume catalogs consistently;
* links become difficult to maintain when APIs contain many symbols;
* large catalogs cannot be safely shared, sliced, cached, or updated; and
* readers lose direct navigation from one API documentation set to another.

The initiative solves this producer-and-consumer problem by defining a reusable
catalog contract, providing tooling for library authors to generate and
validate catalogs, and extending phpDocumentor to consume those catalogs while
preserving its existing local-symbol linking behavior.

Initiative
----------

As a catalog provider, I want to produce a validated external PHP symbol
catalog artifact, so that documentation tools can consume links to authoritative
external documentation without each provider inventing its own format.

As a documentation project owner, I want to configure those catalogs, so that
readers can follow PHP symbols and API members into the documentation that
defines them.

Users and stakeholders
----------------------

* **Catalog providers** maintain external documentation mappings for PHP
  libraries and runtimes.
* **Tool authors** consume the catalog contract in documentation generators and
  other developer tools.
* **Documentation readers** ultimately follow links from generated documentation
  to the authoritative external pages.

Approved initiative part
------------------------

**Part 1: Validate external symbol catalogs with a standalone library**

A reusable library, independent of phpDocumentor, defines and validates a
publishable catalog artifact. Catalog providers can integrate the library into
their own repositories and CI workflows. The library produces or validates the
artifact; providers remain responsible for hosting and publishing it.

The approved feature definition is:

``validate-external-symbol-catalogs.rst``

**Part 2: Link external types during type resolution**

phpDocumentor consumes one local catalog and uses it wherever its existing type
resolution and linking process resolves a supported type. This includes native
reflected declarations and PHPDoc type expressions. The feature establishes the
global configuration foundation needed by later catalog sources and selection
features.

The feature definition is:

``link-external-types.rst``

**Part 3: Link external class members in API documentation**

phpDocumentor links external methods, properties, and class constants from
generated API documentation using catalog FQSEN entries. Guide references and
guide rendering are explicitly excluded.

The feature definition is:

``link-external-class-members.rst``

**Part 4: Select among multiple FQSEN-scoped catalogs**

Projects can configure multiple local catalogs. For each requested symbol,
phpDocumentor searches matching catalogs in configuration order and uses the
first catalog that contains the symbol.

The feature definition is:

``select-external-symbol-catalogs.rst``

**Part 5: Load and cache external catalogs**

phpDocumentor loads configured HTTP(S) catalog sources and caches successfully
loaded catalogs for reuse when a remote source is temporarily unavailable.

The feature definition is:

``load-cache-external-catalogs.rst``

**Part 6: Generate sliced external symbol catalogs**

Library authors can use a phpDocumentor output template to generate multiple
valid catalog artifacts from collected API information. Configured FQSEN slices
keep large catalogs manageable and allow the resulting files to be published
independently.

The feature definition is:

``generate-sliced-external-catalogs.rst``

Candidate future parts
----------------------

These parts remain proposed and are not yet approved for feature definition:

* **Part 2:** phpDocumentor links external types from a local catalog. *(feature
  definition created; scope refined)*
* **Part 3:** phpDocumentor links external class members from a catalog. *(feature
  definition created; scope refined)*
* **Part 4:** phpDocumentor selects among multiple FQSEN-scoped catalogs.
  *(feature definition created; scope refined)*
* **Part 5:** phpDocumentor loads and caches remote catalogs. *(feature
  definition created; scope refined)*
* **Part 6:** phpDocumentor generates sliced external symbol catalogs. *(feature
  definition created; scope to be refined)*

Shared direction
----------------

* Catalogs describe canonical phpDocumentor symbols, including scalar types,
  classes, interfaces, methods, properties, and constants.
* Catalog entries contain external documentation URLs.
* Class members use phpDocumentor FQSEN forms such as
  ``DateTime::add()``, ``DateTime::$date``, and ``DateTime::ATOM``.
* Catalog sources and catalog entries are separate concepts: a source identifies
  the catalog artifact, while an entry URL identifies the final documentation
  page.
* Catalog artifacts do not contain a version field. The source identifies the
  artifact.
* Publishing and hosting are outside the standalone library's responsibility.
* Composer integration and automatic catalog discovery are not part of this
  initiative.

Scope boundary
--------------

Part 1 does not integrate the library into phpDocumentor. phpDocumentor
consumption, catalog selection, remote loading, caching, and rendering are
future initiative parts.

Public registry direction
-------------------------

Public catalog distribution is important for adoption but is not yet approved
as a feature slice. The following candidate slices are recorded for later
review:

**Registry Part 1: Publish a catalog release**

A catalog provider publishes a validated catalog artifact with discoverable
metadata and receives a stable public catalog identifier.

Potential metadata includes the provider, catalog name, package or project
identity, supported FQSEN prefixes, catalog format version, artifact URL,
source repository, release version, license, and integrity metadata.

**Registry Part 2: Discover catalogs**

A project owner searches the registry by package, provider, namespace, or symbol
family and finds a catalog suitable for the project. Results identify the
catalog, provider, supported scope, release, format compatibility, and source
URL.

**Registry Part 3: Consume a registry catalog explicitly**

A project owner configures a canonical registry catalog identifier or source,
such as ``registry://vendor/package``, and phpDocumentor retrieves the selected
catalog. Selection remains explicit; this does not introduce automatic catalog
discovery.

**Registry Part 4: Manage catalog releases and compatibility**

A catalog provider publishes and manages immutable releases, compatibility
metadata, deprecation information, replacement releases, and release history.

**Registry Part 5: Establish catalog trust and integrity**

A project owner can verify that a downloaded catalog came from the expected
provider and was not modified, using mechanisms such as checksums, signed
metadata, trusted provider identity, immutable artifact URLs, and revocation or
deprecation metadata.

These registry candidates are deliberately recorded without creating feature
documents until the registry direction is reviewed and prioritized.

Additional future feature candidates
------------------------------------

The following feature candidates are also recorded for later review because
they support adoption and long-term operation of the catalog ecosystem:

**Catalog bundle manifests**

Library authors can publish a collection of sliced catalogs as one discoverable
bundle. A manifest identifies each catalog slice, its source, and its FQSEN
scope so consumers do not need to configure every generated file manually.

**Reproducible catalog releases**

Project owners can pin an immutable catalog release or content digest so that
remote catalog updates do not silently change generated documentation.

**Controlled catalog updates**

Project owners can discover and intentionally adopt newer catalog releases
without changing the selected catalog during an ordinary documentation build.

**Catalog diagnostics and explainability**

Project owners can understand why a symbol was or was not linked, including
catalog selection, missing entries, invalid sources, cache use, and local-symbol
precedence.

**Registry ownership and governance**

Registry providers can claim package or namespace ownership, publish releases
for owned scopes, deprecate or revoke catalogs, and report incorrect or
malicious catalog artifacts.

**Registry bundle discovery**

Project owners can discover one package catalog bundle and obtain its complete
set of slices and metadata rather than finding unrelated individual files.

**Catalog compatibility and migration**

Catalog providers and consumers can identify compatible format versions,
deprecated fields, migration requirements, and minimum consumer versions.

**Generated catalog verification**

Library authors can verify that generated catalog URLs, member anchors, and
sliced symbol assignments match the published API documentation.

These candidates are intentionally not feature documents yet. They remain
future initiative scope until prioritised and decomposed.

Open questions
-------------

The exact catalog schema, repository layout, validation API, and artifact
creation workflow are to be refined in the approved Part 1 feature definition.

Validate external symbol catalogs
=================================

:Status: Needs review

Problem
-------

External documentation providers need a shared, machine-readable way to publish
links for PHP symbols. Without a reusable contract, each provider and consumer
must invent and interpret a different format, making catalogs difficult to
validate and share.

Users
-----

* **Catalog providers** create and maintain external symbol catalogs.
* **Repository and CI maintainers** validate catalog artifacts before they are
  published.
* **Tool authors** consume a stable catalog format in documentation tools.

Feature
-------

As a catalog provider, I want to use a standalone library to create and validate
an external PHP symbol catalog, so that I can publish a catalog artifact that
other tools can consume consistently.

In scope
--------

* A reusable library independent of phpDocumentor's runtime.
* A versioned JSON catalog format and its validation schema.
* Flat symbol mappings keyed by canonical phpDocumentor FQSEN.
* Scalar types and class-like symbols.
* Methods, properties, and class constants.
* External documentation URLs, including URL fragments.
* Validation of symbol identity and URL values.
* A repository layout and artifact naming convention for catalog providers.
* Validation results that identify invalid catalog entries.
* Examples for built-in PHP symbols and namespaced dependency symbols.

Out of scope
------------

* Loading catalogs in phpDocumentor.
* Rendering links in generated documentation.
* Selecting among multiple catalogs by FQSEN.
* Downloading or caching catalogs.
* Automatically discovering documentation URLs.
* Hosting or publishing artifacts to a registry or web server.
* Rendering external documentation content.
* Automatically generating a complete catalog from PHP source.

Constraints and dependencies
----------------------------

* The catalog format must use phpDocumentor's canonical symbol identity without
  introducing a second PHP type or FQSEN language.
* Catalog JSON must not contain a catalog version field.
* A catalog source and an entry's target documentation URL are different
  concepts.
* The library must be usable without phpDocumentor's application container or
  documentation pipeline.
* The format must be consumable by future phpDocumentor catalog features.

Acceptance criteria
-------------------

* [AC-1] A catalog provider can create or represent a catalog containing a
  scalar type and an external documentation URL.
* [AC-2] A catalog provider can create or represent a catalog containing a
  class-like symbol and an external documentation URL.
* [AC-3] A catalog can represent methods, properties, and class constants using
  canonical phpDocumentor FQSEN keys.
* [AC-4] A catalog entry can contain a documentation URL with a fragment.
* [AC-5] The library accepts a valid catalog artifact without requiring a
  catalog version field.
* [AC-6] The library reports an invalid symbol identity as a catalog validation
  error.
* [AC-7] The library reports an invalid or missing entry URL as a catalog
  validation error.
* [AC-8] The catalog artifact follows the documented repository layout and
  naming convention.
* [AC-9] Validation can be invoked by an external repository or CI workflow
  without loading phpDocumentor's documentation pipeline.
* [AC-10] A valid catalog artifact can be handed to a future catalog consumer
  without provider-specific interpretation rules.

Initial test strategy
---------------------

The feature should cover valid and invalid JSON documents, scalar and
class-like symbols, method/property/constant FQSENs, leading namespace
normalisation, URL fragments, malformed URLs, missing fields, forbidden
version fields, repository layout examples, and use from a standalone consumer
outside phpDocumentor.

Decisions
---------

* Publishing means producing a valid catalog artifact; hosting and distribution
  remain the provider's responsibility.
* The catalog contract is delivered as a standalone reusable library.
* phpDocumentor integration is a later initiative part.
* The catalog uses a flat symbol map keyed by canonical FQSEN.

Open questions
-------------

* What is the standalone library's package and public API name?
* Should artifact creation be part of the first release, or should the library
  only validate provider-created JSON?
* What exact repository layout should providers follow?
* Should validation reject an unknown symbol kind or only validate FQSEN syntax?

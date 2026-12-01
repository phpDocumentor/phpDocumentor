Link external class members in API documentation
=================================================

:Status: Needs review

Initiative
----------

External documentation catalogs

Problem
-------

External types can be useful links, but readers often need a specific method,
property, or class constant. A class-level link does not take the reader to the
precise external documentation for that member.

Users
-----

* **Documentation readers** follow external member references to precise API
  documentation.
* **Project owners** provide catalog entries for external class-member FQSENs.
* **Documentation authors** continue to use existing PHPDoc and API reference
  constructs without adding URL-specific annotations.

Feature
-------

As a documentation reader, I want external method, property, and class-constant
references in generated API documentation to link to their catalog URLs, so
that I can inspect the precise external member being referenced.

In scope
--------

* Methods represented as canonical FQSENs such as ``DateTime::add()``.
* Properties represented as canonical FQSENs such as ``DateTime::$date``.
* Class constants represented as canonical FQSENs such as ``DateTime::ATOM``.
* Existing phpDocumentor API member-reference resolution.
* API documentation generated from PHP source.
* One local catalog using the Part 1 catalog format.
* Flat FQSEN-based symbol lookup.
* URLs containing fragments.
* Project-local member-link precedence.
* Existing unresolved-member rendering when no catalog entry exists.
* No fetching of target documentation pages.

Explicitly out of scope
-----------------------

* Resolving or rendering external members in Guides.
* Guide cross-references.
* ReStructuredText or Markdown member links.
* External member summaries or signatures.
* Automatic member URL discovery.
* Multiple catalog declarations.
* FQSEN-scoped catalog selection.
* HTTP(S) catalogs.
* Catalog downloading or caching.
* Functions and global constants.
* Changes to the Part 1 catalog format.

Constraints and dependencies
----------------------------

* Part 1 must define and validate member FQSEN keys and their URLs.
* Part 2 must provide the local catalog configuration and external-linking
  foundation.
* Existing project-local member links must remain unchanged.
* The feature applies only to API documentation generated from PHP source.
* Guide member-link resolution and rendering must remain unchanged.

Acceptance criteria
-------------------

* [AC-1] A catalog entry for an external method FQSEN renders as a link when
  phpDocumentor resolves that method reference in API documentation.
* [AC-2] A catalog entry for an external property FQSEN renders as a link when
  phpDocumentor resolves that property reference in API documentation.
* [AC-3] A catalog entry for an external class-constant FQSEN renders as a link
  when phpDocumentor resolves that constant reference in API documentation.
* [AC-4] Method, property, and constant URLs, including fragments, are rendered
  without modification.
* [AC-5] Existing project-local member links take precedence over external
  catalog entries.
* [AC-6] An external member absent from the catalog retains its existing
  unresolved-member rendering.
* [AC-7] External member linking remains disabled when external linking is
  disabled.
* [AC-8] The feature applies only to API documentation generated from PHP source
  and does not change member-link resolution or rendering in Guides.
* [AC-9] The feature uses existing phpDocumentor API member-reference contexts
  and does not require new source annotations.
* [AC-10] Rendering an external member link does not fetch the target
  documentation URL.
* [AC-11] A malformed member symbol or invalid member URL in the catalog does
  not cause unrelated API documentation generation to fail.

Initial test strategy
---------------------

Coverage should include external methods, properties, and class constants in
API documentation, URL fragments, local-member precedence, missing entries,
disabled configuration, malformed catalog entries, and confirmation that Guide
member-link behavior remains unchanged.

Decisions
---------

* The feature applies only to API documentation generated from PHP source.
* Guide resolution and rendering are explicitly excluded.
* Methods, properties, and class constants are one member-linking slice because
  they share the same FQSEN-based lookup and rendering behavior.
* The first version uses one local catalog and the Part 1 catalog contract.

Open questions
-------------

* Which existing API member-reference contexts should be included in the first
  scenario set if phpDocumentor exposes more than one such context?

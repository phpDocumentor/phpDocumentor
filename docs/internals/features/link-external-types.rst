Link external types during type resolution
===========================================

:Status: Needs review

Initiative
----------

External documentation catalogs

Problem
-------

phpDocumentor resolves types from PHP reflection and PHPDoc, but a resolved type
may belong to the PHP runtime or an external dependency rather than the project
being documented. Readers cannot follow those types to documentation that
explains them.

Users
-----

* **Documentation readers** follow resolved types to external documentation.
* **Project owners** enable external type linking and configure a local catalog.
* **Documentation authors** continue to use native declarations and PHPDoc
  types without adding URL-specific annotations.

Feature
-------

As a project owner, I want phpDocumentor to use a local external-symbol catalog
when resolving types, so that every supported type in the generated
documentation can link to its external documentation.

User-visible outcome
~~~~~~~~~~~~~~~~~~~~

When a configured catalog contains a resolved type, phpDocumentor renders that
type as a link wherever the existing type-resolution process displays it.

This includes native reflected declarations and PHPDoc type expressions such as
parameters, returns, properties, variables, thrown exceptions, and inheritance
or implementation types.

In scope
--------

* The global feature setting:

  .. code-block:: xml

     <setting name="external-type-links.enabled" value="true"/>

* The external type-link configuration block:

  .. code-block:: xml

     <external-type-links>
         <catalog source="docs/external/php.json"/>
     </external-type-links>

* One local catalog source.
* Consumption of the catalog contract defined by Part 1.
* Scalar types.
* Classes, interfaces, traits, enums, and exceptions.
* Native types obtained through reflection.
* PHPDoc types resolved by phpDocumentor.
* All existing supported type-bearing documentation contexts.
* Named types inside nullable, union, intersection, generic, and array type
  expressions.
* Project-local type links taking precedence over external catalog links.
* Existing unresolved-type rendering when no catalog entry exists.
* External target URLs, including URL fragments.
* No fetching of target documentation pages.

Out of scope
------------

* Methods, properties, or constants as member references such as
  ``DateTime::add()``. Those are covered by a later class-member linking slice.
* Multiple catalog declarations.
* FQSEN-scoped catalog selection.
* HTTP(S) catalog sources.
* Catalog downloading or caching.
* Rendering external descriptions or signatures.
* Creating or validating catalogs; that is the responsibility of Part 1.

Constraints and dependencies
----------------------------

* Part 1 must define the catalog symbol and URL contract consumed here.
* Existing project-local type-link behavior must remain unchanged.
* The feature must use phpDocumentor's existing type-resolution and linking
  behavior rather than defining a second type language.
* The feature must be configured globally, not per API or guide set.
* The catalog source is local in this slice.
* A catalog entry's target URL is output data and must not be fetched.

Acceptance criteria
-------------------

* [AC-1] When external type linking is enabled, a matching local catalog entry
  links a supported native reflected type.
* [AC-2] A matching local catalog entry links a supported PHPDoc type.
* [AC-3] External links work consistently across all existing type-bearing
  documentation contexts supported by phpDocumentor.
* [AC-4] Scalar and class-like types can be linked.
* [AC-5] Named types inside nullable, union, intersection, generic, and array
  type expressions link independently.
* [AC-6] A project-local type link takes precedence over an external catalog
  link.
* [AC-7] A type absent from the catalog retains its existing rendering.
* [AC-8] External type linking is disabled unless explicitly enabled.
* [AC-9] The feature is configured through the global ``<setting>`` and
  ``<external-type-links>`` configuration elements.
* [AC-10] A catalog entry URL, including any fragment, is rendered without
  modification.
* [AC-11] Generating documentation does not fetch the target documentation URL.

Initial test strategy
---------------------

Coverage should include native reflected types, PHPDoc types in every existing
type-bearing context, scalar and class-like types, composite type expressions,
local precedence, missing entries, disabled configuration, invalid local
catalogs, URL fragments, and confirmation that target URLs are not fetched.

Decisions
---------

* The feature covers types wherever phpDocumentor already resolves and links
  them, rather than only return types.
* The first catalog source is local and exactly one catalog is configured.
* Configuration is part of this feature because it is required to establish the
  external-linking foundation in phpDocumentor.
* Class members are excluded from this slice even though Part 1 catalogs can
  represent them.

Open questions
-------------

* What exact local catalog validation behavior should occur when the catalog is
  malformed: warning with unresolved types, or a configuration error?

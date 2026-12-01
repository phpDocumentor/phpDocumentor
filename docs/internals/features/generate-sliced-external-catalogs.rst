Generate sliced external symbol catalogs
========================================

:Status: Needs review

Initiative
----------

External documentation catalogs

Problem
-------

Library authors need to provide external-symbol catalogs for downstream
documentation tools. A large API should not require one unmanageably large
catalog file, and catalog files should be independently publishable.

Users
-----

* **Library authors** generate catalogs from the API information collected by
  phpDocumentor.
* **Catalog providers** publish independently valid catalog files.
* **Downstream tool authors** consume the generated Part 1 catalog artifacts.

Feature
-------

As a library author, I want a phpDocumentor output template to generate sliced
external-symbol catalogs from my collected API, so that I can publish manageable
catalog files that other tools can consume.

User-visible outcome
~~~~~~~~~~~~~~~~~~~~

The template renders one or more valid Part 1 catalog files from the collected
API. Each configured slice contains a selected subset of symbols and can be
published independently.

Example output:

.. code-block:: text

   catalogs/
   ├── php.json
   ├── Vendor/
   │   ├── Library.json
   │   └── Library/
   │       └── Http.json

Each output file is an independent catalog artifact:

.. code-block:: json

   {
     "symbols": {
       "Vendor\\Library\\Response": {
         "url": "https://docs.example.com/api/classes/Vendor-Library-Response.html"
       }
     }
   }

In scope
--------

* A phpDocumentor output template for external-symbol catalogs.
* Output in the Part 1 catalog format.
* Multiple catalog output files.
* Configurable FQSEN-prefix slices.
* Classes, interfaces, traits, enums, methods, properties, and class constants.
* Canonical FQSEN keys.
* Generated API URLs and member fragments.
* A required public base URL parameter.
* Independent validity of every generated catalog file.
* Deterministic symbol assignment to slices.
* A default or unsliced catalog, if selected by the final slicing rules.

Out of scope
------------

* Loading generated catalogs.
* Resolving external links.
* Choosing among catalogs at consumption time.
* HTTP(S) catalog loading.
* Catalog caching.
* Composer integration.
* Automatic catalog discovery.
* Hosting or publishing catalogs.
* Inferring the public base URL.
* Catalog descriptions or signatures.
* Guide catalogs.
* Symbols excluded from generated API documentation.
* The exact mechanism used to invoke or configure the template.

Constraints and dependencies
----------------------------

* Part 1 defines the catalog format and validation contract.
* Part 3 defines member FQSEN conventions.
* The template uses API descriptors collected by phpDocumentor.
* Generated URLs must use the same API paths and member anchors as the
  corresponding generated API documentation.
* The public base URL is supplied explicitly and is not inferred from the local
  filesystem or hosting environment.
* Part 4 may later consume the generated slices through FQSEN-scoped catalog
  declarations, but catalog selection is not implemented here.

Acceptance criteria
-------------------

* [AC-1] The catalog template renders valid catalog files using the Part 1
  format.
* [AC-2] The template can generate more than one catalog file from one
  collected API.
* [AC-3] Each configured slice selects symbols by an FQSEN prefix.
* [AC-4] Each generated catalog contains only the symbols assigned to that
  slice.
* [AC-5] Methods, properties, and constants remain associated with the
  appropriate class FQSEN slice.
* [AC-6] Each generated catalog is independently valid and consumable as a
  Part 1 catalog.
* [AC-7] Generated symbol URLs use the configured public base URL and the
  corresponding API paths.
* [AC-8] Member URLs preserve generated fragments.
* [AC-9] The public base URL is required and is not inferred from the
  filesystem.
* [AC-10] Symbols excluded from the generated API do not appear in any
  catalog.
* [AC-11] The slicing result is deterministic for the same API input and
  configuration.
* [AC-12] The template does not load external catalogs or resolve external
  symbols.

Initial test strategy
---------------------

Coverage should include one and multiple slices, FQSEN-prefix assignment,
classes and members, generated API URLs, member fragments, required base URL,
independent catalog validity, excluded API symbols, deterministic output, and
confirmation that external catalogs are not loaded.

Decisions
---------

* The feature is delivered as a phpDocumentor output template.
* The template produces catalog artifacts but does not host or publish them.
* Catalog files can be sliced by configurable FQSEN prefixes.
* Each generated slice is an independent Part 1 catalog artifact.
* The public base URL is a required template parameter.

Open questions
-------------

* Should overlapping slices be resolved by configuration order, by the most
  specific prefix, or rejected?
* Should symbols that match no slice be omitted, placed in a default catalog,
  or cause a validation error?
* How should the template be selected and configured by users?

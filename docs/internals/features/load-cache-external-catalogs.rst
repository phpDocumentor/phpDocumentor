Load and cache external catalogs
================================

:Status: Needs review

Initiative
----------

External documentation catalogs

Problem
-------

Catalog providers may host catalogs outside the project being documented. A
project needs phpDocumentor to load those remote catalog sources and retain a
usable copy when a temporary network failure prevents a later download.

Users
-----

* **Project owners** configure HTTP(S) catalog sources.
* **Documentation readers** continue to receive external links when a cached
  catalog is available.
* **Catalog providers** publish catalog artifacts at remote sources that can be
  consumed by projects.

Feature
-------

As a project owner, I want phpDocumentor to load and cache configured external
catalogs, so that remote catalogs are available to the existing external-linking
system and remain usable during temporary source outages.

User-visible outcome
~~~~~~~~~~~~~~~~~~~~

When a configured HTTP(S) catalog source is available, phpDocumentor loads it
for the existing catalog consumer and stores a reusable copy. If the source is
temporarily unavailable, phpDocumentor can use the cached catalog instead.

In scope
--------

* HTTP(S) catalog sources.
* Loading catalog JSON from configured remote sources.
* Validating loaded catalogs using the Part 1 catalog contract.
* Caching successfully loaded catalogs.
* Reusing cached catalogs when their remote sources are unavailable.
* Warning when a source is unavailable and no usable cached catalog exists.
* Preserving unresolved-symbol behavior when no catalog data is available.
* Not fetching catalog entry URLs.

Explicitly out of scope
-----------------------

* Type-link resolution behavior.
* API member-link resolution behavior.
* FQSEN selector matching or catalog precedence.
* Catalog JSON format changes.
* Catalog creation or validation-library design.
* Catalog hosting or publishing.
* Loading target documentation pages.
* Cache policy beyond the behavior defined by this slice.

Constraints and dependencies
----------------------------

* Part 1 defines the catalog format and validation contract.
* Parts 2 and 3 provide the external type and member-linking consumers.
* Part 4 defines catalog selection when multiple catalog declarations exist.
* Catalog entry URLs are output data and must not be fetched while loading or
  caching a catalog.
* Existing local catalog behavior must remain unchanged.

Acceptance criteria
-------------------

* [AC-1] A configured HTTP(S) catalog source is loaded successfully.
* [AC-2] A successfully loaded catalog is made available to the existing
  catalog consumer.
* [AC-3] A successfully loaded catalog is stored in the configured cache.
* [AC-4] A cached catalog is reused when its remote source is unavailable.
* [AC-5] Documentation generation continues when the remote source is
  unavailable and no cached catalog exists.
* [AC-6] A warning identifies an unavailable remote catalog when no usable
  cached copy exists.
* [AC-7] An invalid downloaded catalog is not made available as a valid
  catalog.
* [AC-8] A valid cached catalog remains usable when a newer remote download is
  invalid.
* [AC-9] Catalog entry URLs are not fetched while loading or caching the
  catalog.
* [AC-10] Existing local catalog loading behavior is unchanged.

Initial test strategy
---------------------

Coverage should include successful HTTP(S) loading, cache creation, cached
fallback after source failure, missing-cache warnings, invalid downloads,
retaining a valid cache after an invalid refresh, non-fetching of entry URLs,
and unchanged local catalog behavior.

Decisions
---------

* This slice focuses only on loading and caching external catalog sources.
* Existing type and member resolution behavior is not changed by this slice.
* HTTP(S) sources are the remote source format for this slice.
* A successfully loaded catalog is cached for later reuse.

Open questions
-------------

* When a remote download is invalid, should phpDocumentor use the previous
  valid cached catalog and warn, ignore the cache and leave symbols unresolved,
  or fail documentation generation?

@link
=====

The ``@link`` tag indicates a custom relation between the associated
*Structural Element* and a website, which is identified by an absolute URI.

Syntax
------

.. code-block::

    @link [URI] [<description>]

or inline

.. code-block::

   {@link [URI] [<description>]}

Description
-----------

The ``@link`` tag can be used to define a relation, or link, between the
*Structural Element*, or part of the long description when used inline,
to a URI.

The URI MUST be complete and well-formed as specified in `RFC 2396`_.

The ``@link`` tag MAY have a description appended to indicate the type of relation
defined by this occurrence.

Effects in phpDocumentor
------------------------

The default HTML template shows a standalone ``@link`` in the element's Tags
section. It uses the description as the link text when supplied, and the URI
otherwise.

An inline ``{@link ...}`` renders as a link in a long description. Provide a
description after the URI to give the link visible text. In a summary, the
inline tag appears as literal text.

Use :doc:`@see <see>` to refer to another structural element.

Examples
--------

Normal tag:

.. code-block:: php
   :linenos:

    /**
     * @link https://example.com/my/bar Documentation of Foo.
     *
     * @return int Indicates the number of items.
     */
    function count()
    {
        <...>
    }

Inline tag:

.. code-block:: php
   :linenos:

    /**
     * This method counts the occurrences of Foo.
     *
     * When no more Foo ({@link https://example.com/my/bar Foo docs}) are given,
     * this function will add one as there must always be one Foo.
     *
     * @return int Indicates the number of items.
     */
    function count()
    {
        <...>
    }


.. _RFC 2396:      https://www.ietf.org/rfc/rfc2396.txt

##########
Extensions
##########

.. include:: include.rst.txt

.. note::

    Not sure what extensions are or how to install one? Read :doc:`the extensions feature overview
    </features/extensions>` first.

.. _setup-extension:

************************
Write your own extension
************************

To write your own extension you need to create a folder in the extensions folder with the name of your extension.
In our example we use :code:`Example` as the name of our extension. The namespace of your extension is free to choose.

First you need to create a manifest file called ``manifest.xml``. This file contains the extension information:

.. code-block:: xml

    <?xml version="1.0" encoding="utf-8" ?>
    <phar xmlns="https://phar.io/xml/manifest/1.0">
        <contains name="phpdocumentor/example" version="1.0" type="extension">
            <extension for="phpdocumentor/phpdocumentor" compatible="^3.5"/>
        </contains>

        <copyright>
            <author name="You" email="you@example.com"/>
            <license type="MIT" url="https://github.com/phpdocumentor/phpdocumentor-example-extension/blob/1.0.0/LICENSE"/>
        </copyright>

        <requires>
            <php version="^8.2"/>
        </requires>

        <bundles>
            <component name="phpDocumentor\Example\Extension" version="1.0" />
        </bundles>
    </phar>

Use a package name in the form ``vendor/package`` for the ``name`` attribute of ``contains``.
The ``bundles`` section contains the class that should be loaded when the extension is loaded. This class must extend
:php:class:`phpDocumentor\Extension\Extension`. And should not contain any other logic rather than registering services.

.. hint::

   Under the hood PhpDocumentor uses the Symfony Dependency Injection component. You can find more information about
   this component in the `Symfony Dependency Injection documentation <https://symfony.com/doc/current/components/dependency_injection.html>`_.
   This also shows how to register services. We are using the DI extensions of Symfony to register services. Like bundles
   do in a Symfony application.

Autoloading
-----------

The directory of the extension is added to the autoloader. So you can use the autoloader to load classes in your
extension. Please note that the autoloader is not accessible by the extension itself. So you cannot add classes yourself
to the autoloader. This is done by phpDocumentor following the PSR-4 standard. The root namespace is the name of the
extension. So in the example above the root namespace is ``phpDocumentor\Example``.

By using the same autoloader as the application itself you have access to all classes that are loaded by the application.
Services that are registered in the application can be used in the extension.

Extension points
----------------

phpDocumentor is still under active development, so extension points might change without warning. The following
extension points are currently available and documented:

- :doc:`Twig extensions <twig-extension>`, to customize the rendering of output.
- :doc:`Custom directives <custom-directive>`, to add new RestructuredText directives, together with
  :doc:`custom nodes <custom-node>` and :doc:`node templates <node-templates>` to render them.
- :doc:`Extend api docs <metadata>`, to attach extra information to descriptors and render it with your own templates.

.. toctree::
   :caption: Common use-cases
   :titlesonly:

   twig-extension
   custom-directive
   custom-node
   node-templates
   metadata

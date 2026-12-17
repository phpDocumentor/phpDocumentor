.. _overriding-twig-templates:

Overriding Twig templates
=========================

phpDocumentor looks for local Twig files in ``.phpdoc/template`` next to your configuration file.
If you run without a configuration file, phpDocumentor looks for this directory in the working directory.

1. Locate the built-in Twig file that renders the component you want to change.
2. Copy the file to ``.phpdoc/template``, keeping its name and relative path. For API documentation, use the path
   relative to ``data/templates/default/``. For guides, use the path relative to ``data/templates/default/guides/``.
3. Edit your copy and run ``phpdoc`` again. phpDocumentor uses the local file when it renders that component.

Example: Add a note below a guide diagram
-----------------------------------------

The default template for a guide's UML diagram is ``data/templates/default/guides/body/uml.html.twig``.
Copy it to ``.phpdoc/template/body/uml.html.twig`` and add a paragraph after the figure:

.. code-block:: twig

    <figure class="phpdocumentor-uml-diagram">
        {{ uml(node.value) }}
    </figure>
    <p class="diagram-note">This diagram is generated from PlantUML.</p>

Run ``phpdoc`` from your project directory with guides enabled. A generated guide that contains a
``.. uml::`` directive will display the note below its diagram.

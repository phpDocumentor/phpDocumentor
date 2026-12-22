<?php

declare(strict_types=1);

/**
 * This file is part of phpDocumentor.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @link https://phpdoc.org
 */

namespace phpDocumentor\Transformer\Writer\Twig;

use League\CommonMark\GithubFlavoredMarkdownConverter;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Descriptor\Collection;
use phpDocumentor\Descriptor\DocBlock\DescriptionDescriptor;
use phpDocumentor\Descriptor\MethodDescriptor;
use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\Descriptor\ValueObjects\TemplateType;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Presentation\Type\DefaultTypePresentationService;
use phpDocumentor\Presentation\Type\Provider\ResolverTypeProvider;
use phpDocumentor\Reflection\DocBlock\Description;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Types\Intersection;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Transformer\Router\Router;
use phpDocumentor\Transformer\Writer\Twig\LinkRenderer\HtmlFormatter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

use function dirname;

#[CoversNothing]
final class TagsTemplateTest extends TestCase
{
    use Faker;
    use ProphecyTrait;

    public function testRendersTemplateTagsWithBoundsDefaultsIntersectionsAndDescriptions(): void
    {
        $fooClass = new ClassDescriptor();
        $fooClass->setFullyQualifiedStructuralElementName(new Fqsen('\App\Foo'));
        $fooClass->setName('Foo');

        $barClass = new ClassDescriptor();
        $barClass->setFullyQualifiedStructuralElementName(new Fqsen('\App\Bar'));
        $barClass->setName('Bar');

        $apiSet = self::faker()->apiSetDescriptor();
        $apiSet->getIndexes()->set('elements', new Collection([
            '\App\Foo' => $fooClass,
            '\App\Bar' => $barClass,
        ]));

        $project = self::faker()->projectDescriptor();

        $router = $this->prophesize(Router::class);
        $router->generate($fooClass)->willReturn('/classes/App-Foo.html');
        $router->generate($barClass)->willReturn('/classes/App-Bar.html');
        $router->generate(Argument::any())->willReturn('');

        $linkRenderer = (new LinkRenderer($router->reveal(), new HtmlFormatter()))
            ->withProject($project)
            ->forDocumentationSet($apiSet)
            ->withDestination('classes/App-Example.html');

        $relativePathToRootConverter = new RelativePathToRootConverter($router->reveal());
        $extension = new Extension(
            $project,
            $apiSet,
            new GithubFlavoredMarkdownConverter(),
            $linkRenderer,
            $relativePathToRootConverter,
            new PathBuilder($router->reveal(), $relativePathToRootConverter),
            null,
            new DefaultTypePresentationService(
                new ResolverTypeProvider($apiSet),
                $linkRenderer,
            ),
        );

        $templatesDir = dirname(__DIR__, 6) . '/data/templates/default';
        $twig = new Environment(new FilesystemLoader($templatesDir));
        $twig->addExtension($extension);

        $plain = new TemplateDescriptor('template', 'TPlain');

        $bounded = new TemplateDescriptor('template', 'T');
        $bounded->setBound(new Object_());
        $bounded->setDescription(new DescriptionDescriptor(new Description('Instance type'), []));

        $intersected = new TemplateDescriptor('template', 'U');
        $intersected->setBound(new Intersection([
            new Object_(new Fqsen('\App\Foo')),
            new Object_(new Fqsen('\App\Bar')),
        ]));

        $withDefault = new TemplateDescriptor('template', 'V');
        $withDefault->setBound(new TemplateType('T'));
        $withDefault->setDefault(new Object_(new Fqsen('\App\Foo')));

        $method = new MethodDescriptor();
        $method->setName('make');
        $method->setFullyQualifiedStructuralElementName(new Fqsen('\App\Example::make()'));
        $method->getTags()->set('template', new Collection([$plain, $bounded, $intersected, $withDefault]));

        $html = $twig->render('components/tags.html.twig', [
            'node' => $method,
            'destinationPath' => 'classes/App-Example.html',
            'project' => $project,
            'documentationSet' => $apiSet,
        ]);

        self::assertStringContainsString('<span class="phpdocumentor-tag-link">TPlain</span>', $html);
        self::assertStringContainsString('<span class="phpdocumentor-tag-link">T of object</span>', $html);
        self::assertStringContainsString('Instance type', $html);
        self::assertStringContainsString(
            '<span class="phpdocumentor-tag-link">U of ' .
            '<a href="classes/App-Foo.html"><abbr title="\App\Foo">Foo</abbr></a>&amp;' .
            '<a href="classes/App-Bar.html"><abbr title="\App\Bar">Bar</abbr></a></span>',
            $html,
        );
        self::assertStringContainsString(
            '<span class="phpdocumentor-tag-link">V of T = ' .
            '<a href="classes/App-Foo.html"><abbr title="\App\Foo">Foo</abbr></a></span>',
            $html,
        );
    }
}

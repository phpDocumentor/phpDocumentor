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

use League\CommonMark\ConverterInterface;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Descriptor\PropertyDescriptor;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Transformer\Router\Router;
use phpDocumentor\Transformer\Writer\Twig\Type\DefaultTypePresentationService;
use phpDocumentor\Transformer\Writer\Twig\Type\ResolverTypeProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

use function array_filter;
use function array_values;

final class ExtensionTypePresentationTest extends TestCase
{
    use ProphecyTrait;

    public function testRouteFilterRendersTypesThroughThePresentationService(): void
    {
        $router = $this->prophesize(Router::class);
        $apiSet = Faker::faker()->apiSetDescriptor();
        $project = Faker::faker()->projectDescriptor([
            Faker::faker()->versionDescriptor([$apiSet]),
        ]);
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName(new Fqsen('\\App\\User'));
        $apiSet->getIndexes()->get('elements')->set('\\App\\User', $descriptor);
        $router->generate($descriptor)->willReturn('/classes/App.User.html');

        $relativePathConverter = new RelativePathToRootConverter($router->reveal());
        $pathBuilder = new PathBuilder($router->reveal(), $relativePathConverter);
        $renderer = new LinkRenderer($router->reveal(), new LinkRenderer\HtmlFormatter());
        $extension = new Extension(
            $project,
            $apiSet,
            $this->prophesize(ConverterInterface::class)->reveal(),
            $renderer,
            $relativePathConverter,
            $pathBuilder,
            null,
            new DefaultTypePresentationService(
                new ResolverTypeProvider($apiSet),
                $renderer,
            ),
        );

        $route = array_values(array_filter(
            $extension->getFilters(),
            static fn ($filter): bool => $filter->getName() === 'route',
        ))[0];
        $result = ($route->getCallable())(
            [
                'project' => $project,
                'documentationSet' => $apiSet,
                'destinationPath' => '',
            ],
            new Object_(new Fqsen('\\App\\User')),
            LinkRenderer::PRESENTATION_NORMAL,
        );

        self::assertSame(
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>',
            $result,
        );
    }

    public function testDefaultPropertySignatureTemplateUsesPresentationRendering(): void
    {
        $router = $this->prophesize(Router::class);
        $apiSet = Faker::faker()->apiSetDescriptor();
        $project = Faker::faker()->projectDescriptor([
            Faker::faker()->versionDescriptor([$apiSet]),
        ]);
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName(new Fqsen('\\App\\User'));
        $apiSet->getIndexes()->get('elements')->set('\\App\\User', $descriptor);
        $router->generate($descriptor)->willReturn('/classes/App.User.html');

        $relativePathConverter = new RelativePathToRootConverter($router->reveal());
        $renderer = new LinkRenderer($router->reveal(), new LinkRenderer\HtmlFormatter());
        $extension = new Extension(
            $project,
            $apiSet,
            $this->prophesize(ConverterInterface::class)->reveal(),
            $renderer,
            $relativePathConverter,
            new PathBuilder($router->reveal(), $relativePathConverter),
            null,
            new DefaultTypePresentationService(
                new ResolverTypeProvider($apiSet),
                $renderer,
            ),
        );

        $property = new PropertyDescriptor();
        $property->setName('user');
        $property->setType(new Object_(new Fqsen('\\App\\User')));

        $environment = new Environment(new FilesystemLoader('data/templates/default'));
        $environment->addExtension($extension);
        $template = $environment->load('components/property-signature.html.twig');
        $result = $template->render([
            'node' => $property,
            'project' => $project,
            'documentationSet' => $apiSet,
            'destinationPath' => '',
        ]);

        self::assertStringContainsString(
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>',
            $result,
        );
    }
}

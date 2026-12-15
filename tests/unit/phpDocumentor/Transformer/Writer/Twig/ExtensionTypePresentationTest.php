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
use phpDocumentor\Faker\Faker;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Transformer\Router\Router;
use phpDocumentor\Transformer\Writer\Twig\Type\DefaultTypePresentationService;
use phpDocumentor\Transformer\Writer\Twig\Type\ResolverTypeProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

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
}

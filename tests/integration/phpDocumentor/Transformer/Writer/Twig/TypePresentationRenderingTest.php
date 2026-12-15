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

use phpDocumentor\Descriptor\ApiSetDescriptor;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Presentation\Type\TypeRenderer;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Transformer\Router\Router;
use phpDocumentor\Transformer\Writer\Twig\LinkRenderer\HtmlFormatter;
use phpDocumentor\Transformer\Writer\Twig\Type\DefaultTypePresentationService;
use phpDocumentor\Transformer\Writer\Twig\Type\ResolverTypeProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

final class TypePresentationRenderingTest extends TestCase
{
    use ProphecyTrait;

    /** @var Router|ObjectProphecy */
    private ObjectProphecy $router;

    private LinkRenderer $renderer;
    private DefaultTypePresentationService $service;
    private ApiSetDescriptor $apiSetDescriptor;

    protected function setUp(): void
    {
        $this->router = $this->prophesize(Router::class);
        $this->apiSetDescriptor = Faker::faker()->apiSetDescriptor();
        $projectDescriptor = Faker::faker()->projectDescriptor([
            Faker::faker()->versionDescriptor([$this->apiSetDescriptor]),
        ]);
        $this->renderer = (new LinkRenderer($this->router->reveal(), new HtmlFormatter()))
            ->withProject($projectDescriptor)
            ->forDocumentationSet($this->apiSetDescriptor);
        $this->service = new DefaultTypePresentationService(
            new ResolverTypeProvider($this->apiSetDescriptor),
            $this->renderer,
        );
    }

    public function testLocalNamedPresentationRendersExistingLink(): void
    {
        $descriptor = self::classDescriptor('\\App\\User');
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\App\\User', $descriptor);
        $this->router->generate($descriptor)->willReturn('/classes/App.User.html');

        self::assertInstanceOf(TypeRenderer::class, $this->renderer);
        self::assertSame(
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>',
            $this->service->render(
                $this->service->provide(new Object_(new Fqsen('\\App\\User'))),
                LinkRenderer::PRESENTATION_NORMAL,
            ),
        );
    }

    public function testUnresolvedPresentationRemainsUnlinked(): void
    {
        self::assertSame(
            '<abbr title="\\Vendor\\Missing">Missing</abbr>',
            $this->service->render(
                $this->service->provide(new Object_(new Fqsen('\\Vendor\\Missing'))),
                LinkRenderer::PRESENTATION_NORMAL,
            ),
        );
    }

    public function testCompositePresentationKeepsIndependentTargets(): void
    {
        $user = self::classDescriptor('\\App\\User');
        $group = self::classDescriptor('\\App\\Group');
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\App\\User', $user);
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\App\\Group', $group);
        $this->router->generate($user)->willReturn('/classes/App.User.html');
        $this->router->generate($group)->willReturn('/classes/App.Group.html');

        $presentation = $this->service->provide(new Compound([
            new Object_(new Fqsen('\\App\\User')),
            new Object_(new Fqsen('\\App\\Group')),
        ]));

        $result = $this->service->render($presentation, LinkRenderer::PRESENTATION_NORMAL);

        self::assertSame(
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>|' .
            '<a href="classes/App.Group.html"><abbr title="\\App\\Group">Group</abbr></a>',
            $result,
        );
    }

    public function testOpaquePresentationPreservesText(): void
    {
        $type = new class implements Type {
            public function __toString(): string
            {
                return 'an-unsupported-type-form';
            }
        };
        $presentation = $this->service->provide($type);

        self::assertSame(
            'an-unsupported-type-form',
            $this->service->render($presentation, LinkRenderer::PRESENTATION_NORMAL),
        );
    }

    public function testCompositeLiteralSyntaxIsEscapedInHtmlOutput(): void
    {
        $descriptor = self::classDescriptor('\\App\\User');
        $collection = self::classDescriptor('\\Collection');
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\App\\User', $descriptor);
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\Collection', $collection);
        $this->router->generate($descriptor)->willReturn('/classes/App.User.html');
        $this->router->generate($collection)->willReturn('/classes/Collection.html');

        $presentation = $this->service->provide(new Generic(
            new Fqsen('\\Collection'),
            [new Object_(new Fqsen('\\App\\User'))],
        ));

        self::assertSame(
            '<a href="classes/Collection.html"><abbr title="\\Collection">Collection</abbr></a>&lt;' .
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>&gt;',
            $this->service->render($presentation, LinkRenderer::PRESENTATION_NORMAL),
        );
    }

    public function testNullablePresentationPreservesExistingSegmentedOutput(): void
    {
        $descriptor = self::classDescriptor('\\App\\User');
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\App\\User', $descriptor);
        $this->router->generate($descriptor)->willReturn('/classes/App.User.html');

        $presentation = $this->service->provide(new Nullable(new Object_(new Fqsen('\\App\\User'))));

        self::assertSame(
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>|null',
            $this->service->render($presentation, LinkRenderer::PRESENTATION_NORMAL),
        );
        self::assertSame(
            'classes/App.User.html|null',
            $this->service->render($presentation, LinkRenderer::PRESENTATION_URL),
        );
    }

    public function testEmptyCallablePresentationPreservesExistingText(): void
    {
        $presentation = $this->service->provide(new Callable_());

        self::assertSame(
            'callable',
            $this->service->render($presentation, LinkRenderer::PRESENTATION_NORMAL),
        );
    }

    #[DataProvider('typedContextProvider')]
    public function testCoreTypedContextsUseThePresentationContract(string $context): void
    {
        $descriptor = self::classDescriptor('\\App\\User');
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\App\\User', $descriptor);
        $this->router->generate($descriptor)->willReturn('/classes/App.User.html');

        self::assertInstanceOf(TypeRenderer::class, $this->renderer);
        self::assertSame(
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>',
            $this->service->render(
                $this->service->provide(new Object_(new Fqsen('\\App\\User'))),
                LinkRenderer::PRESENTATION_NORMAL,
            ),
            'The ' . $context . ' context must use the presentation renderer.',
        );
    }

    public static function typedContextProvider(): array
    {
        return [
            ['parameter'],
            ['property'],
            ['class constant'],
            ['return value'],
            ['type-bearing tag'],
        ];
    }

    public function testPresentationModesPreserveExistingOutput(): void
    {
        $descriptor = self::classDescriptor('\\App\\User');
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\\App\\User', $descriptor);
        $this->router->generate($descriptor)->willReturn('/classes/App.User.html');
        $presentation = $this->service->provide(new Object_(new Fqsen('\\App\\User')));

        self::assertSame(
            '<a href="classes/App.User.html"><abbr title="\\App\\User">User</abbr></a>',
            $this->service->render($presentation, LinkRenderer::PRESENTATION_CLASS_SHORT),
        );
        self::assertSame(
            '<a href="classes/App.User.html">\\App\\User</a>',
            $this->service->render($presentation, LinkRenderer::PRESENTATION_FILE_SHORT),
        );
    }

    private static function classDescriptor(string $name): ClassDescriptor
    {
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName(new Fqsen($name));

        return $descriptor;
    }
}

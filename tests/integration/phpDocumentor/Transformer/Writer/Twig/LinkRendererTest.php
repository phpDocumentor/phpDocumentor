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

use Generator;
use phpDocumentor\Descriptor\ApiSetDescriptor;
use phpDocumentor\Descriptor\ClassDescriptor;
use phpDocumentor\Descriptor\Collection;
use phpDocumentor\Descriptor\ValueObjects\TemplateType;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\ClassString;
use phpDocumentor\Reflection\PseudoTypes\EnumString;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\PseudoTypes\InterfaceString;
use phpDocumentor\Reflection\PseudoTypes\TraitString;
use phpDocumentor\Reflection\Type;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Boolean;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\CallableParameter;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Integer;
use phpDocumentor\Reflection\Types\Intersection;
use phpDocumentor\Reflection\Types\Iterable_;
use phpDocumentor\Reflection\Types\Mixed_;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;
use phpDocumentor\Reflection\Types\String_;
use phpDocumentor\Transformer\Router\Router;
use phpDocumentor\Transformer\Writer\Twig\LinkRenderer\HtmlFormatter;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

use function get_debug_type;

#[CoversNothing]
final class LinkRendererTest extends TestCase
{
    use Faker;
    use ProphecyTrait;

    /** @var Router|ObjectProphecy */
    private ObjectProphecy $router;

    private LinkRenderer $renderer;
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
    }

    /** @param ClassDescriptor|Fqsen $input */
    #[DataProvider('descriptorLinkProvider')]
    public function testRenderLinkFromDescriptor($input, string $presentation, string $output): void
    {
        $classDescriptor = self::createClassDescriptor(new Fqsen('\My\Namespace\Class'));
        $this->apiSetDescriptor->getIndexes()->get('elements')
            ->set((string) $classDescriptor->getFullyQualifiedStructuralElementName(), $classDescriptor);

        $this->router->generate($classDescriptor)->willReturn('/classes/My.Namespace.Class.html');

        $result = $this->renderer->render($input, $presentation);

        self::assertSame($output, $result);
    }

    /** @return Generator<string, mixed[]> */
    public static function descriptorLinkProvider(): Generator
    {
        $inputs = [
            self::createClassDescriptor(new Fqsen('\My\Namespace\Class')),
            new Fqsen('\My\Namespace\Class'),
            new \phpDocumentor\Reflection\DocBlock\Tags\Reference\Fqsen(new Fqsen('\My\Namespace\Class')),
            '\My\Namespace\Class',
        ];

        foreach ($inputs as $input) {
            yield from self::baseLinkProvider($input);
        }
    }

    public static function baseLinkProvider($input): array
    {
        $name = get_debug_type($input);

        return [
            $name . ' with presentation url' => [
                $input,
                LinkRenderer::PRESENTATION_URL,
                'classes/My.Namespace.Class.html',
            ],
            $name . ' with presentation normal' => [
                $input,
                LinkRenderer::PRESENTATION_NORMAL,
                '<a href="classes/My.Namespace.Class.html"><abbr title="\My\Namespace\Class">Class</abbr></a>',
            ],
            $name . ' with presentation class short' => [
                $input,
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                '<a href="classes/My.Namespace.Class.html"><abbr title="\My\Namespace\Class">Class</abbr></a>',
            ],
            $name . ' with presentation file short' => [
                $input,
                LinkRenderer::PRESENTATION_FILE_SHORT,
                '<a href="classes/My.Namespace.Class.html">\My\Namespace\Class</a>',
            ],
            $name . ' with presentation other' => [
                $input,
                'other',
                '<a href="classes/My.Namespace.Class.html"><abbr title="\My\Namespace\Class">other</abbr></a>',
            ],
            $name . ' with presentation empty' => [
                $input,
                '',
                '<a href="classes/My.Namespace.Class.html">\My\Namespace\Class</a>',
            ],
        ];
    }

    private static function createClassDescriptor(Fqsen $fqsen): ClassDescriptor
    {
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName($fqsen);

        return $descriptor;
    }

    public function testRenderWithNullableFqsen(): void
    {
        $fqsen = new Fqsen('\My\Namespace\Class');
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName($fqsen);
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\My\Namespace\Class', $descriptor);

        $this->router->generate(Argument::any())->willReturn('/classes/My.Namespace.Class.html');

        $nullable = new Nullable(new Object_($fqsen));
        $result = $this->renderer->render($nullable, LinkRenderer::PRESENTATION_URL);

        $this->assertSame(['classes/My.Namespace.Class.html', 'null'], $result);
    }

    public function testRenderWithCollectionOfFqsensAndRepresentationUrl(): void
    {
        $fqsen = new Fqsen('\My\Namespace\Class');
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName($fqsen);
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\My\Namespace\Class', $descriptor);

        $this->router->generate(Argument::any())->willReturn('/classes/My.Namespace.Class.html');

        $renderer = $this->renderer->withDestination('/root/of/project');
        $collection = new Collection([$fqsen]);
        $result = $renderer->render($collection, LinkRenderer::PRESENTATION_URL);

        $this->assertSame(['classes/My.Namespace.Class.html'], $result);
    }

    public function testRenderReferenceToType(): void
    {
        $this->router->generate(Argument::any())->shouldNotBeCalled();

        $result = $this->renderer->render([new Integer()], LinkRenderer::PRESENTATION_URL);

        $this->assertSame(['int'], $result);
    }

    public function testRenderWithFqsenAndRepresentationClassShort(): void
    {
        $fqsen = new Fqsen('\My\Namespace\Class');
        $descriptor = new ClassDescriptor();
        $descriptor->setFullyQualifiedStructuralElementName($fqsen);
        $this->apiSetDescriptor->getIndexes()->get('elements')->set('\My\Namespace\Class', $descriptor);

        $this->router->generate(Argument::any())->shouldBeCalled()->willReturn('/classes/My.Namespace.Class.html');

        $result = $this->renderer->render($fqsen, LinkRenderer::PRESENTATION_CLASS_SHORT);

        $this->assertSame(
            '<a href="classes/My.Namespace.Class.html"><abbr title="\My\Namespace\Class">Class</abbr></a>',
            $result,
        );
    }

    public function testRenderGenericLinksTheNameAndItsTypes(): void
    {
        $collection = self::createClassDescriptor(new Fqsen('\\Collection'));
        $foo = self::createClassDescriptor(new Fqsen('\\Foo'));
        $bar = self::createClassDescriptor(new Fqsen('\\Bar'));

        foreach ([$collection, $foo, $bar] as $descriptor) {
            $this->apiSetDescriptor->getIndexes()->get('elements')
                ->set((string) $descriptor->getFullyQualifiedStructuralElementName(), $descriptor);
        }

        $this->router->generate($collection)->willReturn('/classes/Collection.html');
        $this->router->generate($foo)->willReturn('/classes/Foo.html');
        $this->router->generate($bar)->willReturn('/classes/Bar.html');

        self::assertSame(
            '<a href="classes/Collection.html"><abbr title="\\Collection">Collection</abbr></a>&lt;' .
            '<a href="classes/Foo.html"><abbr title="\\Foo">Foo</abbr></a>, ' .
            '<a href="classes/Bar.html"><abbr title="\\Bar">Bar</abbr></a>&gt;',
            $this->renderer->render(
                new Generic(
                    new Fqsen('\\Collection'),
                    [new Object_(new Fqsen('\\Foo')), new Object_(new Fqsen('\\Bar'))],
                ),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
            ),
        );
    }

    #[DataProvider('typeRouteProvider')]
    public function testRenderType(Type $input, string $presentation, string $output): void
    {
        $classDescriptor = self::createClassDescriptor(new Fqsen('\My\Namespace\Class'));
        $this->apiSetDescriptor->getIndexes()->get('elements')
            ->set((string) $classDescriptor->getFullyQualifiedStructuralElementName(), $classDescriptor);

        $this->router->generate($classDescriptor)->willReturn('/classes/My.Namespace.Class.html');

        $result = $this->renderer->render($input, $presentation);

        self::assertSame($output, $result);
    }

    public static function typeRouteProvider(): array
    {
        return [
            'array with scalar only' => [
                new Array_(
                    new String_(),
                    new Array_(new String_(), new Mixed_()),
                ),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'array&lt;array&lt;mixed, string&gt;, string&gt;',
            ],
            'array with class link' => [
                new Array_(
                    new Object_(new Fqsen('\My\Namespace\Class')),
                    new String_(),
                ),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'array&lt;string, <a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\My\Namespace\Class">Class</abbr></a>&gt;',
            ],
            'array without key' => [
                new Array_(
                    new String_(),
                ),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'string[]',
            ],
            'iterable with scalar only' => [
                new Iterable_(
                    new String_(),
                    new Iterable_(new String_(), new Mixed_()),
                ),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'iterable&lt;iterable&lt;mixed, string&gt;, string&gt;',
            ],
            'callable with union parameter' => [
                new Callable_(parameters: [
                    new CallableParameter(new Compound([new Integer(), new String_()])),
                ]),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'callable(int|string)',
            ],
            'callable with union return type' => [
                new Callable_(
                    returnType: new Compound([new Integer(), new String_()]),
                ),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'callable(): int|string',
            ],
            'callable with intersection parameter' => [
                new Callable_(parameters: [
                    new CallableParameter(new Intersection([new String_(), new Boolean()])),
                ]),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'callable(string&bool)',
            ],
            'template type renders as plain text' => [
                new TemplateType('T'),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'T',
            ],
            'class-string with template type' => [
                new ClassString(new TemplateType('T')),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'class-string&lt;T&gt;',
            ],
            'class-string without generic type' => [
                new ClassString(),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'class-string',
            ],
            'class-string with class link' => [
                new ClassString(new Object_(new Fqsen('\\My\\Namespace\\Class'))),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'class-string&lt;<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>&gt;',
            ],
            'interface-string with class link' => [
                new InterfaceString(new Object_(new Fqsen('\\My\\Namespace\\Class'))),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'interface-string&lt;<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>&gt;',
            ],
            'enum-string without generic type' => [
                new EnumString(),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'enum-string',
            ],
            'enum-string with class link' => [
                new EnumString(new Object_(new Fqsen('\\My\\Namespace\\Class'))),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'enum-string&lt;<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>&gt;',
            ],
            'trait-string without generic type' => [
                new TraitString(),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'trait-string',
            ],
            'trait-string with class link' => [
                new TraitString(new Object_(new Fqsen('\\My\\Namespace\\Class'))),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'trait-string&lt;<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>&gt;',
            ],
            'class-string with union type' => [
                new ClassString(new Compound([
                    new Object_(new Fqsen('\\My\\Namespace\\Class')),
                    new TemplateType('T'),
                ])),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'class-string&lt;<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>|T&gt;',
            ],
            'class-string with intersection type' => [
                new ClassString(new Intersection([
                    new Object_(new Fqsen('\\My\\Namespace\\Class')),
                    new TemplateType('T'),
                ])),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'class-string&lt;<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>&T&gt;',
            ],
            'class-string with DNF type' => [
                new ClassString(new Compound([
                    new Intersection([
                        new Object_(new Fqsen('\\My\\Namespace\\Class')),
                        new TemplateType('T'),
                    ]),
                    new TemplateType('U'),
                ])),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                'class-string&lt;(<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>&T)|U&gt;',
            ],
            'standalone intersection type' => [
                new Intersection([
                    new Object_(new Fqsen('\\My\\Namespace\\Class')),
                    new TemplateType('T'),
                ]),
                LinkRenderer::PRESENTATION_CLASS_SHORT,
                '<a href="classes/My.Namespace.Class.html">' .
                '<abbr title="\\My\\Namespace\\Class">Class</abbr></a>&T',
            ],
        ];
    }

    #[DataProvider('provideUrls')]
    public function testRenderWithUrl(string $url): void
    {
        $result = $this->renderer->render($url, LinkRenderer::PRESENTATION_URL);

        $this->assertSame($url, $result);
    }

    public static function provideUrls(): array
    {
        return [
            ['http://phpdoc.org'],
            ['https://phpdoc.org'],
            ['ftp://phpdoc.org'],
        ];
    }
}

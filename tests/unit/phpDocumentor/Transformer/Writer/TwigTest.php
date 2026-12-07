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

namespace phpDocumentor\Transformer\Writer;

use InvalidArgumentException;
use org\bovigo\vfs\vfsStream;
use org\bovigo\vfs\vfsStreamDirectory;
use phpDocumentor\Faker\Faker;
use phpDocumentor\FileSystem\Dsn;
use phpDocumentor\FileSystem\FileSystem;
use phpDocumentor\FileSystem\FlySystemFactory;
use phpDocumentor\Query\Engine;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Transformer\Template;
use phpDocumentor\Transformer\Transformation;
use phpDocumentor\Transformer\Transformer;
use phpDocumentor\Transformer\Writer\Twig\EnvironmentFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem as SymfonyFilesystem;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

use function array_diff;
use function array_map;
use function array_values;
use function bin2hex;
use function file_get_contents;
use function mkdir;
use function random_bytes;
use function scandir;
use function sys_get_temp_dir;

#[CoversClass(Twig::class)]
#[CoversClass(IoTrait::class)]
#[CoversClass(WriterAbstract::class)]
final class TwigTest extends TestCase
{
    use ProphecyTrait;
    use Faker;

    private vfsStreamDirectory $templatesFolder;

    private vfsStreamDirectory $sourceFolder;

    private vfsStreamDirectory $destinationFolder;

    private Template $template;

    /** @var EnvironmentFactory|ObjectProphecy */
    private $environmentFactory;

    private Twig $writer;

    /** @var PathGenerator&ObjectProphecy */
    private $pathGenerator;

    private string $outputDirectory;

    protected function setUp(): void
    {
        $root = vfsStream::setup();
        $this->templatesFolder = vfsStream::newDirectory('templates');
        $root->addChild($this->templatesFolder);
        $this->sourceFolder = vfsStream::newDirectory('source');
        $root->addChild($this->sourceFolder);
        $this->destinationFolder = vfsStream::newDirectory('destination');
        $root->addChild($this->destinationFolder);

        $this->template = new Template(
            'My Template',
            $this->prophesize(FileSystem::class)->reveal(),
        );

        $this->environmentFactory = $this->prophesize(EnvironmentFactory::class);
        $this->pathGenerator = $this->prophesize(PathGenerator::class);

        $this->writer = new Twig(
            $this->environmentFactory->reveal(),
            $this->pathGenerator->reveal(),
            $this->prophesize(Engine::class)->reveal(),
        );
    }

    protected function tearDown(): void
    {
        if (! isset($this->outputDirectory)) {
            return;
        }

        (new SymfonyFilesystem())->remove($this->outputDirectory);
    }

    public function testReturnsClassNameAsDescription(): void
    {
        $this->assertSame(Twig::class, (string) $this->writer);
    }

    public function testRendersTwigTemplateToDestination(): void
    {
        $filesystem = $this->prophesize(FileSystem::class);
        $filesystem->put('index.html', 'This is a twig file')->shouldBeCalled();

        $transformer = $this->prophesize(Transformer::class);
        $transformer->destination()->willReturn($filesystem);

        $this->givenATwigEnvironmentFactoryWithTemplates(
            ['/index.html.twig' => 'This is a twig file'],
        );

        $transformation = new Transformation(
            $this->template,
            '',
            'twig',
            'templates/templateName/index.html.twig',
            'index.html',
        );
        $transformation->setTransformer($transformer->reveal());

        $apiSetDescriptor = self::faker()->apiSetDescriptor();
        $project = self::faker()->projectDescriptor([self::faker()->versionDescriptor([$apiSetDescriptor])]);
        $project->getSettings()->setCustom($this->writer->getDefaultSettings());
        $this->pathGenerator->generate($apiSetDescriptor, $transformation)->willReturn('index.html');

        $this->writer->initialize($project, $apiSetDescriptor, self::faker()->template());
        $this->writer->transform($transformation, $project, $apiSetDescriptor);
    }

    public function testDefaultSettingsRenderInOneProcess(): void
    {
        $this->assertSame([Twig::SETTING_WORKERS => 1], $this->writer->getDefaultSettings());
    }

    #[RequiresPhpExtension('pcntl')]
    public function testRendersEachNodeOnceInWorkerProcesses(): void
    {
        $names = ['Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo'];
        $this->transformClassesInWorkers($names, 3);

        $files = scandir($this->outputDirectory);
        $this->assertSame(
            ['Alpha.html', 'Bravo.html', 'Charlie.html', 'Delta.html', 'Echo.html'],
            array_values(array_diff($files, ['.', '..'])),
        );
        foreach ($names as $name) {
            $this->assertSame($name, file_get_contents($this->outputDirectory . '/' . $name . '.html'));
        }
    }

    #[RequiresPhpExtension('pcntl')]
    public function testThrowsWhenAWorkerFails(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('1 of 2 workers failed to render');

        $this->transformClassesInWorkers(['Alpha', 'Broken', 'Charlie'], 2);
    }

    public function testRejectsAWorkerCountThatIsNotAnInteger(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->transformClassesInWorkers(['Alpha', 'Bravo'], 'many');
    }

    /** @param list<string> $names */
    private function transformClassesInWorkers(array $names, int|string $workers): void
    {
        $this->outputDirectory = sys_get_temp_dir() . '/phpdoc-twig-workers-' . bin2hex(random_bytes(4));
        mkdir($this->outputDirectory);

        $transformer = $this->prophesize(Transformer::class);
        $transformer->destination()->willReturn(
            (new FlySystemFactory())->create(Dsn::createFromString($this->outputDirectory)),
        );

        $this->givenATwigEnvironmentFactoryWithTemplates(['/class.html.twig' => '{{ node.name }}']);

        $transformation = new Transformation(
            $this->template,
            'indexes.classes',
            'twig',
            'templates/templateName/class.html.twig',
            '{{name}}.html',
        );
        $transformation->setTransformer($transformer->reveal());

        $classes = array_map(
            static fn (string $name) => self::faker()->classDescriptor(new Fqsen('\\' . $name)),
            $names,
        );
        $apiSetDescriptor = self::faker()->apiSetDescriptor();
        $project = self::faker()->projectDescriptor([self::faker()->versionDescriptor([$apiSetDescriptor])]);
        $project->getSettings()->setCustom([Twig::SETTING_WORKERS => $workers]);

        $engine = $this->prophesize(Engine::class);
        $engine->perform(Argument::cetera())->willReturn($classes);
        $this->pathGenerator->generate(Argument::any(), $transformation)->will(
            static function (array $arguments): string {
                if ($arguments[0]->getName() === 'Broken') {
                    throw new RuntimeException('This class cannot be rendered');
                }

                return $arguments[0]->getName() . '.html';
            },
        );

        $writer = new Twig($this->environmentFactory->reveal(), $this->pathGenerator->reveal(), $engine->reveal());
        $writer->initialize($project, $apiSetDescriptor, self::faker()->template());
        $writer->transform($transformation, $project, $apiSetDescriptor);
    }

    private function givenATwigEnvironmentFactoryWithTemplates(array $templates): void
    {
        $this->environmentFactory->create(Argument::cetera())->willReturn(
            new Environment(
                new ArrayLoader($templates),
            ),
        );
    }
}

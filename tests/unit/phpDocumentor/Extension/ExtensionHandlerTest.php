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

namespace phpDocumentor\Extension;

use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

use function file_get_contents;
use function iterator_to_array;
use function str_replace;

#[CoversClass(ExtensionHandler::class)]
final class ExtensionHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        $class = new ReflectionClass(ExtensionHandler::getInstance(
            [
                'foo',
                'bar',
            ],
        ));

        $instance = $class->getProperty('instance');
        $instance->setAccessible(true);
        $instance->setValue(null, null);
        $instance->setAccessible(false);
    }

    public function testLoadExtensionsFromEmptyDirResultsInEmptyExtensions(): void
    {
        $root = vfsStream::setup();
        $root->addChild(vfsStream::newDirectory('extensions'));

        $extensionsDir = $root->url() . '/extensions';

        $extensionHandler = ExtensionHandler::getInstance([$extensionsDir]);

        $manifests = iterator_to_array($extensionHandler->loadExtensions());
        self::assertCount(0, $manifests);
    }

    public function testLoadExtensionsFromNonExistingDirResultsInEmptyArray(): void
    {
        $root = vfsStream::setup();
        $root->addChild(vfsStream::newDirectory('extensions'));

        $extensionsDir = $root->url() . '/extensions';

        $extensionHandler = ExtensionHandler::getInstance([$extensionsDir . '/notExisting']);
        $manifests = iterator_to_array($extensionHandler->loadExtensions());
        self::assertCount(0, $manifests);
    }

    public function testLoadExtensionsIgnoresNonPharFiles(): void
    {
        $root = vfsStream::setup();
        $extensionsDir = vfsStream::newDirectory('extensions');
        $extensionsDir->addChild(vfsStream::newFile('somefile.txt')->withContent('ignore'));
        $root->addChild($extensionsDir);

        $extensionHandler = ExtensionHandler::getInstance([$extensionsDir->url()]);
        $manifests = iterator_to_array($extensionHandler->loadExtensions());
        self::assertCount(0, $manifests);
    }

    public function testLoadExtensionFromDir(): void
    {
        $root = vfsStream::setup();
        $extensionsDir = vfsStream::newDirectory('extensions');
        vfsStream::copyFromFileSystem(__DIR__ . '/../../../data/extensions', $extensionsDir);
        $root->addChild($extensionsDir);

        $extensionHandler = ExtensionHandler::getInstance([$extensionsDir->url()]);
        $manifests = iterator_to_array($extensionHandler->loadExtensions());
        self::assertCount(1, $manifests);
    }

    public function testInvalidManifestIsSkippedWithAWarning(): void
    {
        $fixturesDir = __DIR__ . '/../../../data/extensions';
        $manifest = file_get_contents($fixturesDir . '/example/manifest.xml');
        self::assertIsString($manifest);

        $root = vfsStream::setup();
        $extensionsDir = vfsStream::newDirectory('extensions');
        $root->addChild($extensionsDir);
        $invalidExtension = vfsStream::newDirectory('invalid');
        $invalidExtension->addChild(vfsStream::newFile('manifest.xml')->withContent(
            str_replace('phpdocumentor/directives', 'invalid-name', $manifest),
        ));
        $extensionsDir->addChild($invalidExtension);
        vfsStream::copyFromFileSystem($fixturesDir, $extensionsDir);

        $extensionHandler = ExtensionHandler::getInstance([$extensionsDir->url()]);
        self::assertSame(['phpDocumentor\\Example\\Extension'], iterator_to_array($extensionHandler->loadExtensions()));

        $output = new BufferedOutput();
        $extensionHandler->onBoot(new ConsoleCommandEvent(new Command('run'), new ArrayInput([]), $output));

        $warnings = $output->fetch();
        self::assertStringContainsString('[WARNING]', $warnings);
        self::assertStringContainsString($invalidExtension->url(), str_replace('\\', '/', $warnings));
    }
}

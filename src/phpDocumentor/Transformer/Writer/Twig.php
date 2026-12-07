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

use Closure;
use Generator;
use InvalidArgumentException;
use phpDocumentor\Descriptor\ApiSetDescriptor;
use phpDocumentor\Descriptor\Collection as DescriptorCollection;
use phpDocumentor\Descriptor\Descriptor;
use phpDocumentor\Descriptor\Interfaces\DocumentationSetInterface;
use phpDocumentor\Descriptor\Interfaces\ProjectInterface;
use phpDocumentor\Query\Engine;
use phpDocumentor\Transformer\Template;
use phpDocumentor\Transformer\Transformation;
use phpDocumentor\Transformer\Writer\Twig\EnvironmentFactory;
use phpDocumentor\WithCustomSettings;
use RuntimeException;
use Throwable;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Webmozart\Assert\Assert;

use function array_merge;
use function count;
use function ctype_digit;
use function function_exists;
use function fwrite;
use function is_countable;
use function is_int;
use function is_string;
use function iterator_to_array;
use function ltrim;
use function max;
use function min;
use function pcntl_fork;
use function pcntl_waitpid;
use function pcntl_wexitstatus;
use function pcntl_wifexited;
use function preg_split;
use function sprintf;
use function str_starts_with;
use function strlen;
use function substr;

use const PHP_EOL;
use const STDERR;

/**
 * A specialized writer which uses the Twig templating engine to convert
 * templates to HTML output.
 *
 * This writer support the Query attribute of a Transformation to generate
 * multiple templates in one transformation.
 *
 * The Query attribute supports a simplified version of Twig queries and will
 * use each individual result as the 'node' global variable in the Twig template.
 *
 * Example:
 *
 *   Suppose a Query `indexes.classes` is given then this writer will be
 *   invoked as many times as there are classes in the project and the
 *   'node' global variable in twig will be filled with each individual
 *
 *
 * When using the Query attribute in the transformation it is important to
 * use a variable in the Artifact attribute as well (otherwise the same file
 * would be overwritten several times).
 *
 * A simple example transformation line could be:
 *
 * ```
 * <transformation
 *     writer="twig"
 *     source="templates/twig/index.twig"
 *     artifact="index.html"
 * />
 * ```
 *
 * This example transformation would use this writer to transform the
 * index.twig template file in the twig template folder into index.html at
 * the destination location.
 * Since no Query is provided the 'node' global variable will contain
 * the Documentation Set Descriptor of the Object Graph.
 *
 * A complex example transformation line could be:
 *
 * ```
 * <transformation
 *     query="indexes.classes"
 *     writer="twig"
 *     source="templates/twig/class.twig"
 *     artifact="{{name}}.html"/>
 * ```
 *
 * This example transformation would use this writer to transform the
 * class.twig template file in the twig template folder into a file with
 * the 'name' property for an individual class inside the Object Graph.
 * Since a Query *is* provided will the 'node' global variable contain a
 * specific instance of a class applicable to the current iteration.
 *
 * @see self::getDestinationPath() for more information about variables in the
 *     Artifact attribute.
 */
final class Twig extends WriterAbstract implements Initializable, WithCustomSettings
{
    use IoTrait;

    /** Number of processes that render the pages of one transformation; 1 renders in this process. */
    public const SETTING_WORKERS = 'twig.workers';

    private Environment $environment;

    public function __construct(
        private readonly EnvironmentFactory $environmentFactory,
        private readonly PathGenerator $pathGenerator,
        private readonly Engine $queryEngine,
    ) {
    }

    public function getName(): string
    {
        return 'twig';
    }

    public function initialize(
        ProjectInterface $project,
        DocumentationSetInterface $documentationSet,
        Template $template,
    ): void {
        $this->environment = $this->environmentFactory->create($project, $documentationSet, $template);
    }

    /**
     * This method combines the ProjectDescriptor and the given target template
     * and creates a static html page at the artifact location.
     *
     * @param Transformation $transformation Transformation to execute.
     * @param ProjectInterface $project        Document containing the structure.
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function transform(
        Transformation $transformation,
        ProjectInterface $project,
        DocumentationSetInterface $documentationSet,
    ): void {
        // TODO: At a later stage we want to support more types of Documentation Sets using the Twig writer
        //       but at the moment this causes headaches in the migration process towards multiple sets of
        //       documentation. As such, this limitation has been added
        if ($documentationSet instanceof ApiSetDescriptor === false) {
            return;
        }

        $templatePath = substr($transformation->getSource(), strlen($this->getTemplatePath($transformation)));

        $nodes = [$documentationSet];
        if ($transformation->getQuery()) {
            $nodes = iterator_to_array($this->queryEngine->perform($documentationSet, $transformation->getQuery()));
        }

        $extraParameters = [];
        foreach ($project->getSettings()->getCustom() as $key => $value) {
            if (! str_starts_with($key, 'template.')) {
                continue;
            }

            $extraParameters[substr($key, strlen('template.'))] = $value;
        }

        $render = fn (Descriptor $node) => $this->transformNode(
            $node,
            $transformation,
            $documentationSet,
            $templatePath,
            $extraParameters,
        );

        $nodes = iterator_to_array($this->flattenNodes($nodes), false);
        $workers = min($this->getWorkerCount($project), count($nodes));
        if ($workers > 1 && function_exists('pcntl_fork')) {
            $this->renderInWorkers($nodes, $workers, $render, $transformation->getSource());

            return;
        }

        foreach ($nodes as $node) {
            $render($node);
        }
    }

    /** @return array<string, mixed> */
    public function getDefaultSettings(): array
    {
        return [self::SETTING_WORKERS => 1];
    }

    /**
     * Yields every descriptor in the query result, including those inside nested collections.
     *
     * @param iterable<mixed> $nodes
     *
     * @return Generator<Descriptor>
     */
    private function flattenNodes(iterable $nodes): Generator
    {
        foreach ($nodes as $node) {
            if ($node instanceof DescriptorCollection) {
                yield from $this->flattenNodes($node);
            }

            if (! ($node instanceof Descriptor)) {
                continue;
            }

            yield $node;
        }
    }

    private function getWorkerCount(ProjectInterface $project): int
    {
        $value = $project->getSettings()->getCustom()[self::SETTING_WORKERS] ?? 1;
        if (is_int($value)) {
            return max(1, $value);
        }

        if (! is_string($value) || ! ctype_digit($value)) {
            throw new InvalidArgumentException(
                sprintf('The setting "%s" must be a positive integer', self::SETTING_WORKERS),
            );
        }

        return max(1, (int) $value);
    }

    /**
     * Renders the nodes in worker processes, worker n takes every n-th node.
     *
     * This process is worker 0 and forks a child process for each other worker. The children inherit
     * the project in memory, so nothing is serialized, and each node writes its own file. When a fork
     * fails, this process renders the nodes of that worker itself.
     *
     * @param list<Descriptor> $nodes
     * @param Closure(Descriptor): void $render
     */
    private function renderInWorkers(array $nodes, int $workers, Closure $render, string $source): void
    {
        $pids = [];
        $local = [0];
        for ($worker = 1; $worker < $workers; $worker++) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                $exitCode = 0;
                try {
                    $this->renderSlice($nodes, $worker, $workers, $render);
                } catch (Throwable $e) {
                    fwrite(STDERR, (string) $e . PHP_EOL);
                    $exitCode = 1;
                }

                exit($exitCode);
            }

            if ($pid === -1) {
                $local[] = $worker;
                continue;
            }

            $pids[] = $pid;
        }

        $failed = 0;
        try {
            foreach ($local as $worker) {
                $this->renderSlice($nodes, $worker, $workers, $render);
            }
        } finally {
            foreach ($pids as $pid) {
                pcntl_waitpid($pid, $status);
                if (pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0) {
                    continue;
                }

                $failed++;
            }
        }

        if ($failed > 0) {
            throw new RuntimeException(
                sprintf('Failed to render "%s" in %d of %d child processes', $source, $failed, count($pids)),
            );
        }
    }

    /**
     * @param list<Descriptor> $nodes
     * @param Closure(Descriptor): void $render
     */
    private function renderSlice(array $nodes, int $worker, int $workers, Closure $render): void
    {
        $count = count($nodes);
        for ($i = $worker; $i < $count; $i += $workers) {
            $render($nodes[$i]);
        }
    }

    /** @param array<mixed> $extraParameters */
    private function transformNode(
        Descriptor $node,
        Transformation $transformation,
        DocumentationSetInterface $documentationSet,
        string $templatePath,
        array $extraParameters,
    ): void {
        $path = $this->pathGenerator->generate($node, $transformation);
        if ($path === '') {
            return;
        }

        $parameters = array_merge($transformation->getParameters(), $extraParameters);

        $usesNamespaces = $documentationSet instanceof ApiSetDescriptor
            && (is_countable($documentationSet->getNamespace()->getChildren())
                ? count($documentationSet->getNamespace()->getChildren()) : 0) > 0;
        $usesPackages = $documentationSet instanceof ApiSetDescriptor
            && $documentationSet->getPackage() !== null
            && (is_countable($documentationSet->getPackage()->getChildren())
                ? count($documentationSet->getPackage()->getChildren()) : 0) > 0;

        $this->environment->addGlobal('usesNamespaces', $usesNamespaces);
        $this->environment->addGlobal('usesPackages', $usesPackages);
        $this->environment->addGlobal('node', $node);
        $this->environment->addGlobal('destinationPath', $path);
        $this->environment->addGlobal('parameter', $parameters);

        // pre-set the global variable so that we can update it later
        // TODO: replace env with origin filesystem, as this will help us to copy assets.
        $this->environment->addGlobal('env', null);

        $output = $this->environment->render($templatePath, ['target_path' => ltrim($path, '/\\')]);

        $this->persistTo($transformation, ltrim($path, '/\\'), $output);
    }

    /**
     * Returns the path belonging to the template.
     */
    private function getTemplatePath(Transformation $transformation): string
    {
        $parts = preg_split('~[\\\\|/]~', $transformation->getSource());

        Assert::isArray($parts);

        if ($parts[0] !== 'templates') {
            return '';
        }

        return $parts[0] . '/' . $parts[1];
    }
}

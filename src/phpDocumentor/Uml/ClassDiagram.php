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

namespace phpDocumentor\Uml;

use phpDocumentor\Descriptor\InterfaceDescriptor;
use phpDocumentor\Descriptor\Interfaces\ClassInterface;
use phpDocumentor\Descriptor\Interfaces\ElementInterface;
use phpDocumentor\Descriptor\Interfaces\EnumInterface;
use phpDocumentor\Descriptor\Interfaces\InterfaceInterface;
use phpDocumentor\Descriptor\Interfaces\NamespaceInterface;
use phpDocumentor\Descriptor\Interfaces\TraitInterface;
use phpDocumentor\Descriptor\TraitDescriptor;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Uml\ClassDiagram\Element;

use function addslashes;
use function array_pop;
use function explode;
use function implode;
use function trim;

use const PHP_EOL;

class ClassDiagram
{
    /** @var array<string, Element> */
    private array $elements = [];

    /** @param ElementInterface[] $descriptors */
    public function generateUml(iterable $descriptors): string
    {
        $uml = <<<'UML'
skinparam shadowing false
skinparam linetype ortho
hide empty members
left to right direction
set namespaceSeparator \\


UML;

        $this->createUmlElements($descriptors);

        foreach ($this->elements as $element) {
            $uml .= $element->uml;
        }

        return $uml;
    }

    private function classDescriptor(ClassInterface|Fqsen $class): void
    {
        if ($class instanceof Fqsen) {
            $this->fqsen($class, stereoType: '<< external >>');

            return;
        }

        $classFqsen = $class->getFullyQualifiedStructuralElementName();
        $reference = $classFqsen . '__class';

        if (isset($this->elements[$reference]) && $this->elements[$reference]->descriptorBased === true) {
            return;
        }

        $output = '';
        $abstract = $class->isAbstract() ? 'abstract ' : '';
        $realClassName = $class->getName();
        $className = $class->getName() . '__class ';

        $extends = '';
        if ($class->getParent() instanceof ClassInterface || $class->getParent() instanceof Fqsen) {
            $this->classDescriptor($class->getParent());
            $parentFqsen = $class->getParent() instanceof ClassInterface
                ? $class->getParent()->getFullyQualifiedStructuralElementName()
                : $class->getParent();

            $extends = ' extends ' . addslashes($this->toClassName((string) $parentFqsen));
        }

        $implementsList = [];
        foreach ($class->getInterfaces() as $parent) {
            if ($parent instanceof InterfaceInterface) {
                $this->interfaceDescriptor($parent);
                $implementsList[] = addslashes($parent->getFullyQualifiedStructuralElementName() . '__interface');
                continue;
            }

            $this->fqsen($parent, 'interface', '<< external >>');
            $implementsList[] = addslashes($parent . '__class');
        }

        if ($implementsList !== []) {
            $implements = ' implements ' . implode(',', $implementsList);
        } else {
            $implements = '';
        }

        foreach ($class->getUsedTraits() as $trait) {
            if ($trait instanceof TraitInterface) {
                $this->traitDescriptor($trait);
                $output .= addslashes($trait->getFullyQualifiedStructuralElementName() . '__trait')
                        . ' <-- ' . addslashes(
                            $this->toClassName((string) $class->getFullyQualifiedStructuralElementName()),
                        )
                    . ' : uses' . PHP_EOL;
                continue;
            }

            $output .= addslashes($this->toClassName((string) $trait)) . ' <-- ' . addslashes(
                $this->toClassName((string) $class->getFullyQualifiedStructuralElementName()),
            ) . ' : uses' . PHP_EOL;
        }

        $output .= $this->renderDeclaration(
            $classFqsen,
            $abstract . ' class "' . $realClassName . '" as ' . $className . ' ' . $extends . ' ' . $implements,
        );

        $this->elements[$reference] = new Element($output, true);
    }

    private function interfaceDescriptor(InterfaceInterface|Fqsen $descriptor): void
    {
        if ($descriptor instanceof Fqsen) {
            $this->fqsen($descriptor, 'interface', '<< external >>');

            return;
        }

        $fqsen = $descriptor->getFullyQualifiedStructuralElementName();

        $extends = '';
        $parents = [];

        foreach ($descriptor->getParent() as $parent) {
            $this->interfaceDescriptor($parent);
            if ($parent instanceof InterfaceInterface) {
                $parents[] = addslashes($parent->getFullyQualifiedStructuralElementName() . '__interface');
                continue;
            }

            $parents[] = addslashes($parent . '__class');
        }

        if ($parents !== []) {
            $extends = ' extends ' . implode(',', $parents);
        }

        $className = $descriptor->getName();
        $alias = $className . '__interface';
        $reference = $fqsen . '__interface';

        $output = $this->renderDeclaration($fqsen, 'interface "' . $className . '" as ' . $alias . ' ' . $extends);

        $this->elements[$reference] = new Element($output, true);
    }

    private function namespaceDescriptor(NamespaceInterface $descriptor): void
    {
        if ($descriptor->isEmpty()) {
            return;
        }

        $this->createUmlElements($descriptor->getClasses()->getAll());
        $this->createUmlElements($descriptor->getInterfaces()->getAll());
        $this->createUmlElements($descriptor->getEnums()->getAll());
        $this->createUmlElements($descriptor->getTraits()->getAll());
        foreach ($descriptor->getChildren() as $child) {
            $this->namespaceDescriptor($child);
        }
    }

    private function toClassName(string $parentFqsen): string
    {
        return $parentFqsen . '__class';
    }

    private function getNamespace(Fqsen $fqsen): string
    {
        $parts = explode('\\', (string) $fqsen);
        array_pop($parts);

        return trim(implode('\\', $parts), '\\');
    }

    private function renderDeclaration(Fqsen $fqsen, string $declaration): string
    {
        $namespace = addslashes($this->getNamespace($fqsen));
        if ($namespace === '') {
            return <<<PUML
$declaration {
}

PUML;
        }

        return <<<PUML
namespace $namespace {
    $declaration {
    }
}

PUML;
    }

    /** @param ElementInterface[] $descriptors */
    private function createUmlElements(iterable $descriptors): void
    {
        foreach ($descriptors as $descriptor) {
            match (true) {
                $descriptor instanceof ClassInterface => $this->classDescriptor($descriptor),
                $descriptor instanceof InterfaceDescriptor => $this->interfaceDescriptor($descriptor),
                $descriptor instanceof EnumInterface => $this->enumDescriptor($descriptor),
                $descriptor instanceof TraitDescriptor => $this->traitDescriptor($descriptor),
                $descriptor instanceof NamespaceInterface => $this->namespaceDescriptor($descriptor),
                $descriptor instanceof Fqsen => $this->fqsen($descriptor, stereoType: '<< external >>'),
                default => null,
            };
        }
    }

    private function fqsen(Fqsen $fqsen, string $type = 'class', string|null $stereoType = null): void
    {
        $namespaceName = addslashes($this->getNamespace($fqsen));
        $pclassName = $fqsen->getName();
        $alias = $pclassName . '__class';
        $reference = $fqsen . '__class';

        if (isset($this->elements[$reference])) {
            return;
        }

        if ($namespaceName === '') {
            $this->elements[$reference] = new Element(
                <<<PUML
$type "$pclassName" as $alias $stereoType{
}

PUML,
                false,
            );

            return;
        }

        $this->elements[$reference] = new Element(
            <<<PUML
namespace {$namespaceName} {
    class "$pclassName" as $alias $stereoType{
    }
}

PUML,
            false,
        );
    }

    private function enumDescriptor(EnumInterface $descriptor): void
    {
        $fqsen = $descriptor->getFullyQualifiedStructuralElementName();
        $className = $descriptor->getName();
        $alias = $className . '__enum';
        $reference = $fqsen . '__enum';

        $output = $this->renderDeclaration($fqsen, 'enum "' . $className . '" as ' . $alias);

        $this->elements[$reference] = new Element($output, true);
    }

    private function traitDescriptor(TraitInterface $trait): void
    {
        $fqsen = $trait->getFullyQualifiedStructuralElementName();
        $className = $trait->getName();
        $alias = $className . '__trait';
        $reference = $fqsen . '__trait';

        $output = $this->renderDeclaration(
            $fqsen,
            'class "' . $className . '"  as ' . $alias . ' << (T,#FF7700) Trait >>',
        );

        $this->elements[$reference] = new Element($output, true);
    }
}

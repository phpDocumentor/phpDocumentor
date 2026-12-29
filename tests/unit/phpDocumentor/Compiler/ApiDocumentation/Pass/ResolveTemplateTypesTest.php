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

namespace phpDocumentor\Compiler\ApiDocumentation\Pass;

use phpDocumentor\Descriptor\ArgumentDescriptor;
use phpDocumentor\Descriptor\Collection;
use phpDocumentor\Descriptor\ConstantDescriptor;
use phpDocumentor\Descriptor\FunctionDescriptor;
use phpDocumentor\Descriptor\MethodDescriptor;
use phpDocumentor\Descriptor\PropertyHookDescriptor;
use phpDocumentor\Descriptor\Tag\MethodDescriptor as MethodTagDescriptor;
use phpDocumentor\Descriptor\Tag\ParamDescriptor;
use phpDocumentor\Descriptor\Tag\ReturnDescriptor;
use phpDocumentor\Descriptor\Tag\TemplateDescriptor;
use phpDocumentor\Descriptor\Tag\VarDescriptor;
use phpDocumentor\Descriptor\ValueObjects\TemplateType;
use phpDocumentor\Faker\Faker;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\PseudoTypes\ArrayShape;
use phpDocumentor\Reflection\PseudoTypes\ArrayShapeItem;
use phpDocumentor\Reflection\PseudoTypes\ClassString;
use phpDocumentor\Reflection\PseudoTypes\ConstExpression;
use phpDocumentor\Reflection\PseudoTypes\EnumString;
use phpDocumentor\Reflection\PseudoTypes\Generic;
use phpDocumentor\Reflection\PseudoTypes\InterfaceString;
use phpDocumentor\Reflection\PseudoTypes\ListShape;
use phpDocumentor\Reflection\PseudoTypes\ListShapeItem;
use phpDocumentor\Reflection\PseudoTypes\NonEmptyList;
use phpDocumentor\Reflection\PseudoTypes\ObjectShape;
use phpDocumentor\Reflection\PseudoTypes\ObjectShapeItem;
use phpDocumentor\Reflection\PseudoTypes\TraitString;
use phpDocumentor\Reflection\Types\Array_;
use phpDocumentor\Reflection\Types\Callable_;
use phpDocumentor\Reflection\Types\CallableParameter;
use phpDocumentor\Reflection\Types\Compound;
use phpDocumentor\Reflection\Types\Intersection;
use phpDocumentor\Reflection\Types\Null_;
use phpDocumentor\Reflection\Types\Nullable;
use phpDocumentor\Reflection\Types\Object_;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResolveTemplateTypes::class)]
final class ResolveTemplateTypesTest extends TestCase
{
    use Faker;

    public function testResolvesMethodTemplateTypesInParamsArgumentsAndReturn(): void
    {
        $templateTag = new TemplateDescriptor('template', 'T');
        $templateTag->setBound(new Object_());

        $paramTag = new ParamDescriptor('param');
        $paramTag->setVariableName('className');
        $paramTag->setType(new ClassString(new Object_(new Fqsen('\TYPO3\CMS\Core\Utility\T'))));

        $returnTag = new ReturnDescriptor('return');
        $returnTag->setType(new Object_(new Fqsen('\TYPO3\CMS\Core\Utility\T')));

        $argument = new ArgumentDescriptor();
        $argument->setName('className');
        $argument->setType(new ClassString(new Object_(new Fqsen('\TYPO3\CMS\Core\Utility\T'))));

        $method = new MethodDescriptor();
        $method->setName('makeInstance');
        $method->setFullyQualifiedStructuralElementName(
            new Fqsen('\TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance()'),
        );
        $method->addArgument('className', $argument);
        $method->getTags()->set('template', new Collection([$templateTag]));
        $method->getTags()->set('param', new Collection([$paramTag]));
        $method->getTags()->set('return', new Collection([$returnTag]));

        $class = self::faker()->classDescriptor(new Fqsen('\TYPO3\CMS\Core\Utility\GeneralUtility'));
        $class->setNamespace('\TYPO3\CMS\Core\Utility');
        $class->setMethods(new Collection(['makeInstance' => $method]));

        $apiSet = self::faker()->apiSetDescriptor();
        $apiSet->getIndex('classes')->set('\TYPO3\CMS\Core\Utility\GeneralUtility', $class);

        $pass = new ResolveTemplateTypes();
        $pass($apiSet);

        self::assertEquals(new ClassString(new TemplateType('T')), $argument->getType());
        self::assertEquals(new ClassString(new TemplateType('T')), $paramTag->getType());
        self::assertEquals(new TemplateType('T'), $returnTag->getType());
        self::assertEquals(new TemplateType('T'), $method->getResponse()->getType());
    }

    public function testResolvesClassLevelTemplateTypesInPropertiesConstantsHooksAndTags(): void
    {
        $tTag = new TemplateDescriptor('template', 'TValue');
        $uTag = new TemplateDescriptor('template', 'TSub');
        $uTag->setBound(new Object_(new Fqsen('\App\TValue')));
        $uTag->setDefault(new Object_(new Fqsen('\App\TValue')));

        $varTag = new VarDescriptor('var');
        $varTag->setType(new Array_(new Object_(new Fqsen('\App\TValue'))));

        $hookArg = new ArgumentDescriptor();
        $hookArg->setName('value');
        $hookArg->setType(new Object_(new Fqsen('\App\TValue')));

        $hookParam = new ParamDescriptor('param');
        $hookParam->setVariableName('value');
        $hookParam->setType(new Object_(new Fqsen('\App\TValue')));

        $hook = new PropertyHookDescriptor();
        $hook->setName('set');
        $hook->addArgument('value', $hookArg);
        $hook->getTags()->set('param', new Collection([$hookParam]));

        $property = self::faker()->propertyDescriptor(new Fqsen('\App\Box::$items'));
        $property->setType(new Array_(new Object_(new Fqsen('\App\TValue'))));
        $property->getTags()->set('var', new Collection([$varTag]));
        $property->addHook($hook);

        $constant = new ConstantDescriptor();
        $constant->setName('DEFAULT_TYPE');
        $constant->setFullyQualifiedStructuralElementName(new Fqsen('\App\Box::DEFAULT_TYPE'));
        $constant->setType(new ClassString(new Object_(new Fqsen('\App\TValue'))));

        $magicMethodArg = new ArgumentDescriptor();
        $magicMethodArg->setName('item');
        $magicMethodArg->setType(new Object_(new Fqsen('\App\TValue')));

        $magicMethodReturn = new ReturnDescriptor('return');
        $magicMethodReturn->setType(new Object_(new Fqsen('\App\TSub')));

        $magicMethodTag = new MethodTagDescriptor('method');
        $magicMethodTag->setMethodName('wrap');
        $magicMethodTag->setResponse($magicMethodReturn);
        $magicMethodTag->setArguments(new Collection(['item' => $magicMethodArg]));

        $returnTag = new ReturnDescriptor('return');
        $returnTag->setType(new Compound([new Object_(new Fqsen('\App\TValue')), new Null_()]));

        $otherClassParam = new ParamDescriptor('param');
        $otherClassParam->setVariableName('other');
        $otherClassParam->setType(new Generic(
            new Fqsen('\App\Box'),
            [new Object_(new Fqsen('\App\TValue')), new Object_(new Fqsen('\App\RealClass'))],
        ));

        $method = new MethodDescriptor();
        $method->setName('first');
        $method->setFullyQualifiedStructuralElementName(new Fqsen('\App\Box::first()'));
        $method->getTags()->set('return', new Collection([$returnTag]));
        $method->getTags()->set('param', new Collection([$otherClassParam]));

        $namespace = self::faker()->namespaceDescriptor(new Fqsen('\App'));

        $class = self::faker()->classDescriptor(new Fqsen('\App\Box'));
        $class->setNamespace($namespace);
        $class->getTags()->set('template', new Collection([$tTag, $uTag]));
        $class->getTags()->set('method', new Collection([$magicMethodTag]));
        $class->setConstants(new Collection(['DEFAULT_TYPE' => $constant]));
        $class->setProperties(new Collection(['items' => $property]));
        $class->setMethods(new Collection(['first' => $method]));

        $apiSet = self::faker()->apiSetDescriptor();
        $apiSet->getIndex('classes')->set('\App\Box', $class);

        $pass = new ResolveTemplateTypes();
        $pass($apiSet);

        self::assertEquals(new TemplateType('TValue'), $uTag->getBound());
        self::assertEquals(new TemplateType('TValue'), $uTag->getDefault());
        self::assertEquals(new Array_(new TemplateType('TValue')), $property->getType());
        self::assertEquals(new Array_(new TemplateType('TValue')), $varTag->getType());
        self::assertEquals(new TemplateType('TValue'), $hookArg->getType());
        self::assertEquals(new TemplateType('TValue'), $hookParam->getType());
        self::assertEquals(new ClassString(new TemplateType('TValue')), $constant->getType());
        self::assertEquals(new TemplateType('TValue'), $magicMethodArg->getType());
        self::assertEquals(new TemplateType('TSub'), $magicMethodTag->getResponse()->getType());
        self::assertEquals(new Compound([new TemplateType('TValue'), new Null_()]), $returnTag->getType());
        self::assertEquals(
            new Generic(
                new Fqsen('\App\Box'),
                [new TemplateType('TValue'), new Object_(new Fqsen('\App\RealClass'))],
            ),
            $otherClassParam->getType(),
        );
    }

    public function testResolvesInterfaceTraitEnumAndFunctionTemplateTypes(): void
    {
        $interfaceTemplate = new TemplateDescriptor('template', 'TIface');
        $interfaceProp = self::faker()->propertyDescriptor(new Fqsen('\App\Repo::$current'));
        $interfaceProp->setType(new Nullable(new Object_(new Fqsen('\App\TIface'))));
        $interface = self::faker()->interfaceDescriptor(new Fqsen('\App\Repo'));
        $interface->setNamespace('\App');
        $interface->getTags()->set('template', new Collection([$interfaceTemplate]));
        $interface->setProperties(new Collection(['current' => $interfaceProp]));

        $traitTemplate = new TemplateDescriptor('template', 'TTrait');
        $traitConstant = new ConstantDescriptor();
        $traitConstant->setName('KEY');
        $traitConstant->setFullyQualifiedStructuralElementName(new Fqsen('\App\Helper::KEY'));
        $traitConstant->setType(new TraitString(new Object_(new Fqsen('\App\TTrait'))));
        $trait = self::faker()->traitDescriptor(new Fqsen('\App\Helper'));
        $trait->setNamespace('\App');
        $trait->getTags()->set('template', new Collection([$traitTemplate]));
        $trait->setConstants(new Collection(['KEY' => $traitConstant]));

        $enumMethodTemplate = new TemplateDescriptor('template', 'TEnum');
        $enumReturn = new ReturnDescriptor('return');
        $enumReturn->setType(new EnumString(new Object_(new Fqsen('\App\TEnum'))));
        $enumMethod = new MethodDescriptor();
        $enumMethod->setName('asEnum');
        $enumMethod->setFullyQualifiedStructuralElementName(new Fqsen('\App\Status::asEnum()'));
        $enumMethod->getTags()->set('template', new Collection([$enumMethodTemplate]));
        $enumMethod->getTags()->set('return', new Collection([$enumReturn]));
        $enum = self::faker()->enumDescriptor(new Fqsen('\App\Status'));
        $enum->setNamespace('\App');
        $enum->setMethods(new Collection(['asEnum' => $enumMethod]));

        $funcTemplate = new TemplateDescriptor('template', 'T');
        $funcArg = new ArgumentDescriptor();
        $funcArg->setName('value');
        $funcArg->setType(new Object_(new Fqsen('\T')));
        $funcReturn = new ReturnDescriptor('return');
        $funcReturn->setType(new Object_(new Fqsen('\T')));
        $function = new FunctionDescriptor();
        $function->setName('identity');
        $function->setFullyQualifiedStructuralElementName(new Fqsen('\identity()'));
        $function->setNamespace('\\');
        $function->setArguments(new Collection(['value' => $funcArg]));
        $function->getTags()->set('template', new Collection([$funcTemplate]));
        $function->getTags()->set('return', new Collection([$funcReturn]));

        $apiSet = self::faker()->apiSetDescriptor();
        $apiSet->getIndex('interfaces')->set('\App\Repo', $interface);
        $apiSet->getIndex('traits')->set('\App\Helper', $trait);
        $apiSet->getIndex('enums')->set('\App\Status', $enum);
        $apiSet->getIndex('functions')->set('\identity()', $function);

        $pass = new ResolveTemplateTypes();
        $pass($apiSet);

        self::assertEquals(new Nullable(new TemplateType('TIface')), $interfaceProp->getType());
        self::assertEquals(new TraitString(new TemplateType('TTrait')), $traitConstant->getType());
        self::assertEquals(new EnumString(new TemplateType('TEnum')), $enumReturn->getType());
        self::assertEquals(new TemplateType('T'), $funcArg->getType());
        self::assertEquals(new TemplateType('T'), $funcReturn->getType());
    }

    public function testRewritesNestedPseudoAndCompositeTypesAndIsolatesScope(): void
    {
        $templateTag = new TemplateDescriptor('template', 'T');
        $tRef = new Object_(new Fqsen('\App\T'));
        $otherNsRef = new Object_(new Fqsen('\Other\T'));

        $typesToCheck = [
            'nonEmptyList' => [new NonEmptyList($tRef), new NonEmptyList(new TemplateType('T'))],
            'interfaceString' => [new InterfaceString($tRef), new InterfaceString(new TemplateType('T'))],
            'intersection' => [
                new Intersection([$tRef, new Object_(new Fqsen('\Countable'))]),
                new Intersection([new TemplateType('T'), new Object_(new Fqsen('\Countable'))]),
            ],
            'callable' => [
                new Callable_(parameters: [new CallableParameter($tRef, 'item')], returnType: $tRef),
                new Callable_(
                    parameters: [new CallableParameter(new TemplateType('T'), 'item')],
                    returnType: new TemplateType('T'),
                ),
            ],
            'arrayShape' => [
                new ArrayShape(new ArrayShapeItem('k', $tRef, false)),
                new ArrayShape(new ArrayShapeItem('k', new TemplateType('T'), false)),
            ],
            'listShape' => [
                new ListShape(new ListShapeItem('0', $tRef, false)),
                new ListShape(new ListShapeItem('0', new TemplateType('T'), false)),
            ],
            'objectShape' => [
                new ObjectShape(new ObjectShapeItem('p', $tRef, false)),
                new ObjectShape(new ObjectShapeItem('p', new TemplateType('T'), false)),
            ],
            'constExpr' => [
                new ConstExpression($tRef, 'FOO_*'),
                new ConstExpression(new TemplateType('T'), 'FOO_*'),
            ],
            'otherNamespaceUntouched' => [$otherNsRef, $otherNsRef],
        ];

        $method = new MethodDescriptor();
        $method->setName('withTemplates');
        $method->setFullyQualifiedStructuralElementName(new Fqsen('\App\ScopeTest::withTemplates()'));
        $method->getTags()->set('template', new Collection([$templateTag]));

        $args = [];
        foreach ($typesToCheck as $name => [$input]) {
            $arg = new ArgumentDescriptor();
            $arg->setName($name);
            $arg->setType($input);
            $method->addArgument($name, $arg);
            $args[$name] = $arg;
        }

        $siblingReturn = new ReturnDescriptor('return');
        $siblingReturn->setType($tRef);
        $sibling = new MethodDescriptor();
        $sibling->setName('siblingWithoutTemplate');
        $sibling->setFullyQualifiedStructuralElementName(new Fqsen('\App\ScopeTest::siblingWithoutTemplate()'));
        $sibling->getTags()->set('return', new Collection([$siblingReturn]));

        $class = self::faker()->classDescriptor(new Fqsen('\App\ScopeTest'));
        $class->setNamespace('\App');
        $class->setMethods(new Collection([
            'withTemplates' => $method,
            'siblingWithoutTemplate' => $sibling,
        ]));

        $apiSet = self::faker()->apiSetDescriptor();
        $apiSet->getIndex('classes')->set('\App\ScopeTest', $class);

        $pass = new ResolveTemplateTypes();
        $pass($apiSet);

        foreach ($typesToCheck as $name => [, $expected]) {
            self::assertEquals($expected, $args[$name]->getType(), 'Failed asserting type rewrite for ' . $name);
        }

        self::assertEquals($tRef, $siblingReturn->getType());
    }
}

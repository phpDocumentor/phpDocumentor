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

namespace phpDocumentor\Descriptor\Tag;

use phpDocumentor\Descriptor\DocBlock\DescriptionDescriptor;
use phpDocumentor\Reflection\DocBlock\Description;
use phpDocumentor\Reflection\Fqsen;
use phpDocumentor\Reflection\Types\Object_;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TemplateDescriptor::class)]
final class TemplateDescriptorTest extends TestCase
{
    public function testGetTemplateNameBoundAndDefault(): void
    {
        $bound = new Object_();
        $default = new Object_(new Fqsen('\\stdClass'));
        $description = new DescriptionDescriptor(new Description('Target type'), []);

        $descriptor = new TemplateDescriptor('template', 'T', $description);
        $descriptor->setBound($bound);
        $descriptor->setDefault($default);

        self::assertSame('template', $descriptor->getName());
        self::assertSame('T', $descriptor->getTemplateName());
        self::assertSame($bound, $descriptor->getBound());
        self::assertSame($default, $descriptor->getDefault());
        self::assertSame('T of object = \stdClass Target type', (string) $descriptor);
    }

    public function testToStringWithoutBoundOrDefault(): void
    {
        $descriptor = new TemplateDescriptor('template', 'T');

        self::assertNull($descriptor->getBound());
        self::assertNull($descriptor->getDefault());
        self::assertSame('T', (string) $descriptor);
    }
}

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

namespace phpDocumentor\Descriptor;

use phpDocumentor\Reflection\Types\String_;
use PHPUnit\Framework\TestCase;

final class TypeCompatibilityTest extends TestCase
{
    public function testExistingConsumersReceiveTheOriginalResolverType(): void
    {
        $type = new String_();
        $descriptor = new PropertyDescriptor();
        $descriptor->setType($type);

        self::assertSame($type, $descriptor->getType());
    }
}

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

namespace phpDocumentor\Transformer\Writer\Twig\Type;

use phpDocumentor\Presentation\Type\TypePresentation;
use phpDocumentor\Presentation\Type\TypePresentationService;
use phpDocumentor\Presentation\Type\TypeProvider;
use phpDocumentor\Presentation\Type\TypeRenderer;
use phpDocumentor\Reflection\Types\String_;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;
use Prophecy\Prophecy\ObjectProphecy;

final class DefaultTypePresentationServiceTest extends TestCase
{
    use ProphecyTrait;

    /** @var TypeProvider|ObjectProphecy */
    private ObjectProphecy $provider;

    /** @var TypeRenderer|ObjectProphecy */
    private ObjectProphecy $renderer;

    private TypePresentationService $service;

    protected function setUp(): void
    {
        $this->provider = $this->prophesize(TypeProvider::class);
        $this->renderer = $this->prophesize(TypeRenderer::class);
        $this->service = new DefaultTypePresentationService(
            $this->provider->reveal(),
            $this->renderer->reveal(),
        );
    }

    public function testProvideDelegatesToTheConfiguredProvider(): void
    {
        $type = new String_();
        $presentation = $this->prophesize(TypePresentation::class)->reveal();
        $this->provider->provide($type)->willReturn($presentation);

        self::assertSame($presentation, $this->service->provide($type));
    }

    public function testRenderDelegatesToTheConfiguredRenderer(): void
    {
        $presentation = $this->prophesize(TypePresentation::class)->reveal();
        $this->renderer->render($presentation, 'normal')->willReturn('rendered');

        self::assertSame('rendered', $this->service->render($presentation, 'normal'));
        $this->renderer->render($presentation, Argument::any())->shouldHaveBeenCalled();
    }

    public function testWithRendererKeepsTheProviderAndUsesTheNewRenderer(): void
    {
        $presentation = $this->prophesize(TypePresentation::class)->reveal();
        $replacement = $this->prophesize(TypeRenderer::class);
        $replacement->render($presentation, 'normal')->willReturn('replacement');

        self::assertSame(
            'replacement',
            $this->service->withRenderer($replacement->reveal())->render($presentation, 'normal'),
        );
    }
}

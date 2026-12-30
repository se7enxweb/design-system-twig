<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig;

use Ibexa\Bundle\DesignSystemTwig\DependencyInjection\IbexaDesignSystemTwigExtension;
use Ibexa\Tests\Integration\DesignSystemTwig\Kernel\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\DependencyInjection\TwigComponentExtension;
use Twig\Environment;

final class BundleTest extends TestCase
{
    /**
     * @param array{isReversed?: bool, hasTranslationExtraction?: bool, extensionConfig?: array<string, array<string, mixed>>} $arguments
     */
    #[DataProvider('provideKernelArguments')]
    public function testContainer(array $arguments): void
    {
        self::assertStringContainsString('ids-btn', self::render(new TestKernel(...$arguments), '<twig:ibexa:button label="A" />'));
    }

    /**
     * @return iterable<string, array{array{isReversed?: bool, hasTranslationExtraction?: bool, extensionConfig?: array<string, array<string, mixed>>}}>
     */
    public static function provideKernelArguments(): iterable
    {
        yield 'usual order' => [[]];
        yield 'reversed order' => [['isReversed' => true]];
        yield 'with translation extraction' => [['hasTranslationExtraction' => true]];
        yield 'with translation extraction, reversed order' => [['isReversed' => true, 'hasTranslationExtraction' => true]];
        yield 'empty section' => [['extensionConfig' => ['ibexa_design_system_twig' => []]]];
    }

    public function testTemplateOfTheProjectDesignWins(): void
    {
        $kernel = new TestKernel('custom');

        self::assertSame('<em class="custom-tag">A</em>', trim(self::render($kernel, '<twig:ibexa:tag>A</twig:ibexa:tag>')));
        self::assertStringContainsString('ids-chip', self::render($kernel, '<twig:ibexa:chip>A</twig:ibexa:chip>'));
    }

    public function testBundleTemplateNamespace(): void
    {
        $html = self::render(
            new TestKernel(),
            "{% import '@IbexaDesignSystemTwig/themes/standard/design_system/macros/html.html.twig' as html %}"
            . "<i{{ html.attributes({a: true, b: false, c: null, d: '\"'}) }}></i>"
        );

        self::assertSame('<i a="a" d="&quot;"></i>', $html);
    }

    public function testTemplateNames(): void
    {
        $html = self::render(new TestKernel(), "{{ ids_get('checkbox/input') }} {{ ids_get('macros/html') }}");

        self::assertSame(
            '@IbexaDesignSystemTwig/themes/standard/design_system/components/checkbox/input.html.twig'
            . ' @IbexaDesignSystemTwig/themes/standard/design_system/macros/html.html.twig',
            $html
        );
    }

    public function testIconSprite(): void
    {
        $kernel = new TestKernel(extensionConfig: ['ibexa_design_system_twig' => ['icon_sprite' => '/my-icons.svg']]);

        self::assertStringContainsString('"/my-icons.svg#add"', self::render($kernel, '<twig:ibexa:icon name="add" />'));
    }

    public function testProjectSettingsWin(): void
    {
        self::assertSame('components/', self::getComponentDefaults([])['App\Twig\Components\\']['template_directory']);

        $defaults = self::getComponentDefaults(['App\Twig\Components\\' => 'own/', 'App\Other\\' => 'other/']);

        self::assertSame('own/', $defaults['App\Twig\Components\\']['template_directory']);
        self::assertSame('other/', $defaults['App\Other\\']['template_directory']);
        self::assertSame('ibexa', $defaults['Ibexa\DesignSystemTwig\Twig\Components\\']['name_prefix']);
    }

    public function testTexts(): void
    {
        $kernel = new TestKernel();
        $kernel->boot();
        $translator = $kernel->getContainer()->get('translator');
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        $texts = [
            'ibexa.alert.close-btn.label' => 'Close',
            'ibexa.chip.delete-btn.label' => 'Delete',
            'ibexa.clear-button.label' => 'Clear',
            'ibexa.filter_dropdown.clear.label' => 'Clear',
            'ibexa.dropdown.placeholder' => 'Select an item',
            'ids.dropdown.placeholder' => 'Select an item',
            'ibexa.dropdown.placeholder.all' => 'All',
            'ibexa.dropdown.search.placeholder' => 'Search...',
            'ibexa.dropdown.search.no_results' => 'No results found',
            'ibexa.expander.label.expand' => 'Show',
            'ibexa.expander.label.collapse' => 'Hide',
            'ibexa.search-button.label' => 'Search',
            'ibexa.show-password.label' => 'Toggle password visibility',
            'ids.toggle.label.on' => 'On',
            'ids.toggle.label.off' => 'Off',
        ];

        foreach ($texts as $key => $text) {
            self::assertSame($text, $translator->trans($key, [], 'ibexa_design_system_twig'));
        }
    }

    /**
     * @param array<string, string> $projectDefaults
     *
     * @return array<string, array{template_directory: string, name_prefix: string}>
     */
    private static function getComponentDefaults(array $projectDefaults): array
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new TwigComponentExtension());
        $container->loadFromExtension('twig_component', ['defaults' => $projectDefaults]);
        (new IbexaDesignSystemTwigExtension())->prepend($container);

        /** @var array{defaults: array<string, array{template_directory: string, name_prefix: string}>} $config */
        $config = (new Processor())->processConfiguration(
            new TwigComponentExtension(),
            $container->getExtensionConfig('twig_component')
        );

        return $config['defaults'];
    }

    private static function render(TestKernel $kernel, string $template): string
    {
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        try {
            return $twig->createTemplate($template)->render();
        } finally {
            $kernel->shutdown();
        }
    }
}

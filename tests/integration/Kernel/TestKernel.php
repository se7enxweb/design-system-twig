<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Kernel;

use Ibexa\Bundle\DesignEngine\IbexaDesignEngineBundle;
use Ibexa\Bundle\DesignSystemTwig\IbexaDesignSystemTwigBundle;
use JMS\TranslationBundle\JMSTranslationBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Symfony\WebpackEncoreBundle\WebpackEncoreBundle;
use Twig\Environment;

final class TestKernel extends Kernel
{
    private const string FIXTURES = __DIR__ . '/../../fixtures';

    /**
     * @param array<string, array<string, mixed>> $extensionConfig
     */
    public function __construct(
        private readonly string $design = 'standard',
        private readonly bool $isReversed = false,
        private readonly bool $hasTranslationExtraction = false,
        private readonly array $extensionConfig = []
    ) {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        $bundles = [
            new FrameworkBundle(),
            new TwigBundle(),
            new WebpackEncoreBundle(),
            new TwigComponentBundle(),
            new CoreStubBundle(),
            new IbexaDesignEngineBundle(),
            new IbexaDesignSystemTwigBundle(),
        ];

        if ($this->hasTranslationExtraction) {
            $bundles[] = new JMSTranslationBundle();
        }

        return $this->isReversed ? array_reverse($bundles) : $bundles;
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->setParameter('ibexa.test.design', $this->design);
            $container->register('logger', NullLogger::class);

            $container->loadFromExtension('framework', [
                'secret' => 'test',
                'test' => true,
                'http_method_override' => false,
                'handle_all_throwables' => true,
                'php_errors' => ['log' => true],
                'assets' => true,
                'property_access' => true,
                'translator' => ['default_path' => self::FIXTURES . '/translations', 'fallbacks' => ['en']],
            ]);
            $container->loadFromExtension('twig', [
                'default_path' => self::FIXTURES . '/templates',
                'strict_variables' => true,
            ]);
            $container->loadFromExtension('webpack_encore', [
                'output_path' => false,
                'strict_mode' => true,
                'builds' => ['ibexa' => self::FIXTURES . '/build'],
            ]);
            $container->loadFromExtension('ibexa_design_engine', [
                'design_list' => ['custom' => ['custom', 'standard'], 'standard' => ['standard']],
            ]);

            foreach ($this->extensionConfig as $extension => $config) {
                $container->loadFromExtension($extension, $config);
            }
        });
    }

    public function getTwig(): Environment
    {
        $container = $this->getContainer()->get('test.service_container');
        assert($container instanceof ContainerInterface);
        $twig = $container->get('twig');
        assert($twig instanceof Environment);

        return $twig;
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/var/cache/' . $this->getVariant();
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/var/log';
    }

    protected function getContainerClass(): string
    {
        return 'TestContainer' . $this->getVariant();
    }

    private function getVariant(): string
    {
        return hash('xxh32', serialize([
            $this->design,
            $this->isReversed,
            $this->hasTranslationExtraction,
            $this->extensionConfig,
        ]));
    }
}

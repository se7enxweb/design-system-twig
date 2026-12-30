<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Kernel;

use Ibexa\Bundle\Core\DependencyInjection\Configuration\ParserInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

final class CoreStubExtension extends Extension
{
    /**
     * @param array<mixed> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $container->setParameter('webroot_dir', '%kernel.project_dir%/public');
        $container->register('ibexa.config.resolver', FixedDesignResolver::class)
            ->setArguments(['%ibexa.test.design%']);
    }

    public function addConfigParser(ParserInterface $configParser): void
    {
    }

    /**
     * @param list<string> $files
     */
    public function addDefaultSettings(string $path, array $files): void
    {
    }

    public function getAlias(): string
    {
        return 'ibexa';
    }
}

<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Kernel;

use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Takes the place of the core bundle, so that the design engine can work without a repository.
 */
final class CoreStubBundle extends Bundle
{
    public function getContainerExtension(): ExtensionInterface
    {
        return new CoreStubExtension();
    }
}

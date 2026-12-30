<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Kernel;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;

final class FixedDesignResolver implements ConfigResolverInterface
{
    private string $defaultNamespace = 'ibexa.site_access.config';

    public function __construct(private readonly string $design)
    {
    }

    public function getParameter(string $paramName, ?string $namespace = null, ?string $scope = null): ?string
    {
        return $paramName === 'design' ? $this->design : null;
    }

    public function hasParameter(string $paramName, ?string $namespace = null, ?string $scope = null): bool
    {
        return $paramName === 'design';
    }

    public function setDefaultNamespace(string $defaultNamespace): void
    {
        $this->defaultNamespace = $defaultNamespace;
    }

    public function getDefaultNamespace(): string
    {
        return $this->defaultNamespace;
    }
}

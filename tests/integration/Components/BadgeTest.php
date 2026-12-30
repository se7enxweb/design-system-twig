<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class BadgeTest extends ComponentTestCase
{
    #[TestWith([':value="7" variant="number"', '7', 'ids-badge'])]
    #[TestWith([':value="100" variant="number"', '99+', 'ids-badge ids-badge--stretched'])]
    #[TestWith([':value="100" variant="number" :maxValue="500"', '100', 'ids-badge ids-badge--stretched'])]
    #[TestWith([':value="10" variant="number" size="small"', '10', 'ids-badge ids-badge--small ids-badge--stretched'])]
    #[TestWith(['value="öü"', 'öü', 'ids-badge'])]
    #[TestWith(['value="new"', 'new', 'ids-badge ids-badge--stretched'])]
    #[TestWith(['value="öü" size="small"', 'öü', 'ids-badge ids-badge--small ids-badge--stretched'])]
    public function testValue(string $properties, string $text, string $classes): void
    {
        $badge = self::render(sprintf('<twig:ibexa:badge %s />', $properties));

        self::assertSame($text, $badge->text());
        self::assertClasses($classes, $badge);
    }

    public function testAttributes(): void
    {
        $badge = self::render('<twig:ibexa:badge value="1" class="my-badge" title="One" />');

        self::assertClasses('ids-badge my-badge', $badge);
        self::assertSame(['One', '99', 'string'], $badge->extract(['title', 'data-ids-max-badge-value', 'data-ids-variant'])[0]);
    }
}

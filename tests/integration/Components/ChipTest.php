<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;

final class ChipTest extends ComponentTestCase
{
    public function testDefaults(): void
    {
        $chip = self::render('<twig:ibexa:chip class="my-chip" title="Title">Text</twig:ibexa:chip>');

        self::assertClasses('ids-chip my-chip', $chip);
        self::assertSame(['Title', '0', 'false'], $chip->extract(['title', 'tabindex', 'aria-disabled'])[0]);
        self::assertNull($chip->attr('data-ids-twig'));
        self::assertSame('Text', $chip->filter('.ids-chip__content')->html());
        self::assertSame('Delete', $chip->filter('button.ids-chip__delete.ids-btn--icon-only')->attr('aria-label'));
    }

    public function testDisabled(): void
    {
        $chip = self::render('<twig:ibexa:chip :disabled="true" :error="true">Text</twig:ibexa:chip>');

        self::assertClasses('ids-chip ids-chip--error ids-chip--disabled', $chip);
        self::assertSame(['-1', 'true'], $chip->extract(['tabindex', 'aria-disabled'])[0]);
        self::assertNotNull($chip->filter('button')->attr('disabled'));
    }

    public function testNotDeletable(): void
    {
        self::assertCount(0, self::render('<twig:ibexa:chip :isDeletable="false">Text</twig:ibexa:chip>')->filter('button'));
    }
}

<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class IconTest extends ComponentTestCase
{
    public function testName(): void
    {
        $icon = self::render('<twig:ibexa:icon name="trash" class="my-icon" />');

        self::assertClasses('ids-icon ids-icon--medium my-icon', $icon);
        self::assertSame(
            '<use xlink:href="/bundles/ibexaadminuiassets/vendors/ids-assets/dist/img/all-icons.svg#trash"></use>',
            $icon->html()
        );
    }

    public function testPathWins(): void
    {
        $icon = self::render('<twig:ibexa:icon name="trash" path="/my.svg#own" size="extra-large" />');

        self::assertClasses('ids-icon ids-icon--extra-large', $icon);
        self::assertStringContainsString('"/my.svg#own"', $icon->html());
    }

    public function testInvalidProperties(): void
    {
        self::assertRenderingFails(MissingOptionsException::class, '<twig:ibexa:icon />');
        self::assertRenderingFails(MissingOptionsException::class, '<twig:ibexa:icon name=" " path="" />');
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:icon name="trash" size="giant" />');
    }
}

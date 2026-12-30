<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class TagTest extends ComponentTestCase
{
    public function testDefaults(): void
    {
        $tag = self::render('<twig:ibexa:tag class="my-tag">New</twig:ibexa:tag>');

        self::assertClasses('ids-tag ids-tag--primary ids-tag--medium my-tag', $tag);
        self::assertNull($tag->attr('style'));
        self::assertSame('New', $tag->filter('.ids-tag__content')->html());
        self::assertCount(1, $tag->children());
    }

    public function testGhostWithIcon(): void
    {
        $tag = self::render('<twig:ibexa:tag type="error-ghost" size="small" icon="alert" :isDark="true">New</twig:ibexa:tag>');

        self::assertClasses('ids-tag ids-tag--error-ghost ids-tag--small ids-tag--dark', $tag);
        self::assertSame(
            ['ids-tag__ghost-dot', 'ids-tag__icon', 'ids-tag__content'],
            $tag->children()->extract(['class'])
        );
    }

    public function testCustomColors(): void
    {
        $tag = self::render(
            '<twig:ibexa:tag customTextColor="#fff" customBackgroundColor="#000" style="margin: 0">New</twig:ibexa:tag>'
        );

        self::assertClasses('ids-tag ids-tag--primary ids-tag--medium ids-tag--custom-colors', $tag);
        self::assertSame(
            '--ids-tag-custom-text-color: #fff; --ids-tag-custom-bg-color: #000; --ids-tag-custom-border-color: #fff; margin: 0',
            $tag->attr('style')
        );
    }

    public function testOneColorAloneDoesNothing(): void
    {
        $tag = self::render('<twig:ibexa:tag customTextColor="#fff" customBorderColor="red" style="margin: 0">New</twig:ibexa:tag>');

        self::assertClasses('ids-tag ids-tag--primary ids-tag--medium', $tag);
        self::assertSame('margin: 0', $tag->attr('style'));
    }

    public function testColorsCannotAddOtherStyles(): void
    {
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:tag customTextColor="red; display: none">New</twig:ibexa:tag>');
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:tag customBackgroundColor="red}">New</twig:ibexa:tag>');
    }
}

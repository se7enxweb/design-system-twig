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

final class LinkTest extends ComponentTestCase
{
    public function testText(): void
    {
        $link = self::render('<twig:ibexa:link href="/page" icon="add" target="_blank">Page</twig:ibexa:link>');

        self::assertSame('a', $link->nodeName());
        self::assertSame('/page', $link->attr('href'));
        self::assertSame('_blank', $link->attr('target'));
        self::assertSame('false', $link->attr('aria-disabled'));
        self::assertClasses('ids-link', $link);
        self::assertSame('Page', $link->html());
    }

    public function testDisabledButton(): void
    {
        $link = self::render('<twig:ibexa:link href="/page" variant="button" size="small" icon="add" label="Page" :disabled="true" />');

        self::assertSame('/page', $link->attr('href'));
        self::assertSame('true', $link->attr('aria-disabled'));
        self::assertClasses('ids-btn ids-btn--tertiary ids-btn--small ids-link--disabled', $link);
        self::assertSame(['ids-btn__icon', 'ids-btn__label'], $link->children()->extract(['class']));
    }

    public function testIconOnlyButton(): void
    {
        $link = self::render('<twig:ibexa:link href="/page" variant="button" type="primary" icon="add" icon_size="small" />');

        self::assertClasses('ids-btn ids-btn--primary ids-btn--medium ids-btn--icon-only', $link);
        self::assertCount(0, $link->filter('.ids-btn__label'));
        self::assertNull($link->attr('icon_size'));
    }

    public function testInvalidProperties(): void
    {
        self::assertRenderingFails(MissingOptionsException::class, '<twig:ibexa:link>Page</twig:ibexa:link>');
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:link href="/" icon="add" icon_url="/my.svg" />');
    }
}

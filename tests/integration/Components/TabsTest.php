<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use Twig\Markup;

final class TabsTest extends ComponentTestCase
{
    public function testTabs(): void
    {
        $tabs = self::render(<<<'TWIG'
            <twig:ibexa:tabs class="my-tabs" listClass="my-list">
                <twig:ibexa:tabs:tab label="One" />
                <twig:block name="after_list"><b>After</b></twig:block>
                <twig:block name="panels"><i>Panel</i></twig:block>
            </twig:ibexa:tabs>
            TWIG);

        self::assertClasses('ids-tabs my-tabs', $tabs);
        self::assertNotNull($tabs->attr('data-ids-twig'));
        self::assertSame(['ul', 'b', 'div'], $tabs->children()->each(static fn ($node): string => $node->nodeName()));
        self::assertCount(1, $tabs->filter('ul.ids-tabs__list.my-list[role="tablist"] > li.ids-tabs__item[role="presentation"]'));
        self::assertSame('<i>Panel</i>', $tabs->filter('.ids-tabs__panels')->html());
    }

    public function testWithoutPanels(): void
    {
        self::assertCount(1, self::render('<twig:ibexa:tabs><twig:block name="panels"> </twig:block></twig:ibexa:tabs>')->children());
    }

    public function testSelectedLinkWithError(): void
    {
        $item = self::render(
            '<twig:ibexa:tabs:tab label="A & B" href="#a" panelId="a" itemClass="my-item" class="my-tab" :isSelected="true" :hasError="true" />'
        );
        $tab = $item->children();

        self::assertClasses('ids-tabs__item my-item', $item);
        self::assertSame('a', $tab->nodeName());
        self::assertClasses('ids-tabs__tab ids-tabs__tab--selected ids-tabs__tab--error my-tab', $tab);
        self::assertSame(
            ['#a', 'tab', 'true', '0', 'a'],
            $tab->extract(['href', 'role', 'aria-selected', 'tabindex', 'aria-controls'])[0]
        );
        self::assertSame('A & B', $tab->filter('.ids-tabs__tab-label')->attr('data-label'));
        self::assertSame('A &amp; B', $tab->filter('.ids-tabs__tab-label')->html());
        self::assertCount(1, $tab->filter('.ids-tabs__tab-error-icon.ids-icon--tiny-small'));
    }

    public function testDisabledTabs(): void
    {
        $button = self::render('<twig:ibexa:tabs:tab :isDisabled="true"><b>One</b> two</twig:ibexa:tabs:tab>')->children();

        self::assertSame('button', $button->nodeName());
        self::assertSame(['button', '-1', 'false'], $button->extract(['type', 'tabindex', 'aria-selected'])[0]);
        self::assertNotNull($button->attr('disabled'));
        self::assertNull($button->attr('aria-disabled'));
        self::assertSame('One two', $button->filter('span')->attr('data-label'));
        self::assertSame('<b>One</b> two', $button->filter('span')->html());

        $link = self::render('<twig:ibexa:tabs:tab label="One" href="/one" :isDisabled="true" />')->children();

        self::assertSame('true', $link->attr('aria-disabled'));
        self::assertNull($link->attr('disabled'));
        self::assertNull($link->attr('type'));
    }

    public function testPanels(): void
    {
        $panel = self::render('<twig:ibexa:tabs:panel id="a" labelledBy="tab" :isSelected="true">A</twig:ibexa:tabs:panel>');

        self::assertClasses('ids-tabs__panel ids-tabs__panel--selected', $panel);
        self::assertSame(['a', 'tabpanel', 'tab'], $panel->extract(['id', 'role', 'aria-labelledby'])[0]);
        self::assertNull($panel->attr('hidden'));

        $panel = self::render('<twig:ibexa:tabs:panel id="a">A</twig:ibexa:tabs:panel>');

        self::assertNotNull($panel->attr('hidden'));
        self::assertNull($panel->attr('aria-labelledby'));
    }

    public function testStringableLabel(): void
    {
        $tab = self::render('<twig:ibexa:tabs:tab :label="label" />', ['label' => new Markup('<b>One</b>', 'UTF-8')]);

        self::assertSame('<b>One</b>', $tab->filter('span')->html());
    }
}

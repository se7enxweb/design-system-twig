<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use InvalidArgumentException;

final class OverflowListTest extends ComponentTestCase
{
    public function testItemsAndPatterns(): void
    {
        $list = self::render(<<<'TWIG'
            <twig:ibexa:overflow_list class="my-list" :items="[{id: '1', label: 'A'}, {id: '2', label: '<'}]" :itemTemplateProps="['id', 'label']">
                <twig:block name="item"><div data-id="{{ item.id }}">{{ item.label }}</div></twig:block>
                <twig:block name="more_item"><div class="more">+{{ hidden_count }}</div></twig:block>
            </twig:ibexa:overflow_list>
            TWIG);

        self::assertClasses('ids-overflow-list my-list', $list);
        self::assertNotNull($list->attr('data-ids-twig'));

        $items = $list->filter('.ids-overflow-list__items')->children();
        self::assertSame(['A', '<', '+0'], $items->each(static fn ($node): string => $node->text()));

        $templates = $list->filter('template.ids-overflow-list__template');
        self::assertSame(['item', 'item_more'], $templates->extract(['data-id']));
        self::assertSame('<div data-id="{{ id }}">{{ label }}</div>', trim($templates->eq(0)->html()));
        self::assertSame('<div class="more">+{{ hidden_count }}</div>', trim($templates->eq(1)->html()));
    }

    public function testDifferentMoreItems(): void
    {
        $list = self::render(<<<'TWIG'
            <twig:ibexa:overflow_list>
                <twig:block name="more_item_current"><div>current</div></twig:block>
                <twig:block name="more_item_template"><div>pattern</div></twig:block>
            </twig:ibexa:overflow_list>
            TWIG);

        self::assertSame('current', $list->filter('.ids-overflow-list__items')->text());
        self::assertSame('<div>pattern</div>', trim($list->filter('template')->eq(1)->html()));
    }

    public function testInvalidNames(): void
    {
        self::assertRenderingFails(InvalidArgumentException::class, '<twig:ibexa:overflow_list :items="[{(\'my-key\'): 1}]" />');
        self::assertRenderingFails(InvalidArgumentException::class, '<twig:ibexa:overflow_list :items="[[1]]" />');
        self::assertRenderingFails(InvalidArgumentException::class, '<twig:ibexa:overflow_list :itemTemplateProps="[\'1a\']" />');
    }
}

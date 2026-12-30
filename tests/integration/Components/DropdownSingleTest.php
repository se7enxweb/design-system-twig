<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class DropdownSingleTest extends ComponentTestCase
{
    private const array ITEMS = [
        ['id' => 5, 'label' => 'Five'],
        ['id' => '6', 'label' => 'Six'],
    ];

    public function testStructure(): void
    {
        $dropdown = self::renderDropdown(['class' => 'my-dropdown', 'size' => 'small', 'error' => true]);

        self::assertClasses('ids-dropdown ids-dropdown--small ids-dropdown--single ids-dropdown--error my-dropdown', $dropdown);
        self::assertNotNull($dropdown->attr('data-ids-twig'));
        self::assertSame(
            ['ids-dropdown__source', 'ids-dropdown__widget ids-input ids-input--error', 'ids-dropdown__items-container'],
            $dropdown->children('div')->extract(['class'])
        );

        $widget = $dropdown->filter('.ids-dropdown__widget');
        self::assertSame(['button', '0', 'false'], $widget->extract(['role', 'tabindex', 'aria-expanded'])[0]);
        self::assertSame($dropdown->filter('.ids-dropdown__items-container')->attr('id'), $widget->attr('aria-controls'));
        self::assertClasses(
            'ids-btn ids-btn--tertiary-alt ids-btn--small ids-btn--icon-only ids-expander ids-expander--has-icon ids-expander--has-label',
            $widget->filter('.ids-dropdown__expander > .ids-expander')
        );
        self::assertSame('-1', $widget->filter('.ids-expander')->attr('tabindex'));
        self::assertCount(0, $widget->filter('.ids-expander .ids-btn__label'));

        $list = $dropdown->filter('.ids-dropdown__items-container[hidden] > ul.ids-dropdown__items');
        self::assertSame('--max-visible-items: 10', $list->attr('style'));
        self::assertSame('10', $list->attr('data-max-visible-items'));
        self::assertMatchesRegularExpression('/^ids-dropdown-[0-9a-f]{8}$/', (string)$list->attr('data-group-id-prefix'));
        self::assertSame(
            ['No results found'],
            $dropdown->filter('.ids-dropdown__no-results[aria-live="polite"][hidden]')->each(static fn (Crawler $node): string => $node->text())
        );
    }

    public function testEmptyValueSelectsTheFirstItem(): void
    {
        $dropdown = self::renderDropdown();

        self::assertSame(['5'], $dropdown->filter('option[selected]')->extract(['value']));
        self::assertSame('Five', $dropdown->filter('.ids-dropdown__selection-info-items:not([hidden])')->html());
        self::assertNotNull($dropdown->filter('.ids-dropdown__placeholder')->attr('hidden'));

        $item = $dropdown->filter('.ids-dropdown__item--selected');
        self::assertSame(['5', 'Five', 'button', '0'], $item->extract(['data-id', 'data-label', 'role', 'tabindex'])[0]);
        self::assertNull($item->filter('.ids-dropdown__item-check')->attr('hidden'));
        self::assertNotNull($dropdown->filter('[data-id="6"] .ids-dropdown__item-check')->attr('hidden'));
    }

    public function testValue(): void
    {
        self::assertSame(['6'], self::renderDropdown(['value' => '6'])->filter('option[selected]')->extract(['value']));
    }

    public function testIdsAreComparedAsText(): void
    {
        $dropdown = self::renderDropdown([
            'value' => '01',
            'items' => [['id' => '1', 'label' => 'A'], ['id' => '01', 'label' => 'B']],
        ]);

        self::assertSame(['01'], $dropdown->filter('option[selected]')->extract(['value']));
        self::assertSame(['01'], $dropdown->filter('.ids-dropdown__item--selected')->extract(['data-id']));
    }

    public function testUnknownValueShowsThePlaceholder(): void
    {
        $dropdown = self::renderDropdown(['value' => '9']);

        self::assertCount(0, $dropdown->filter('option[selected], .ids-dropdown__item--selected'));
        self::assertSame('Select an item', $dropdown->filter('.ids-dropdown__placeholder:not([hidden])')->html());
        self::assertNotNull($dropdown->filter('.ids-dropdown__selection-info-items')->attr('hidden'));
    }

    public function testPlaceholder(): void
    {
        $getText = static fn (string $placeholder): string => self::renderDropdown(['value' => '9', 'placeholder' => $placeholder])
            ->filter('.ids-dropdown__placeholder')
            ->html();

        self::assertSame('All', $getText(' '));
        self::assertSame('Choose', $getText('Choose'));
        self::assertSame('0', $getText('0'));
    }

    public function testNestedGroups(): void
    {
        $dropdown = self::renderDropdown(['value' => '3', 'items' => [
            ['id' => '1', 'label' => 'One'],
            ['label' => 'Outer', 'items' => [
                ['id' => '2', 'label' => 'Two'],
                ['label' => 'Inner', 'id' => 'inner', 'items' => [['id' => '3', 'label' => 'Three']]],
                ['label' => 'Empty', 'items' => [['label' => 'Also empty', 'items' => []]]],
            ]],
            ['label' => 'Other', 'items' => [['id' => '4', 'label' => 'Four']]],
        ]]);

        self::assertSame(['Outer', 'Other'], $dropdown->filter('select > optgroup')->extract(['label']));
        self::assertCount(2, $dropdown->filter('optgroup'));
        self::assertSame(['2', '3'], $dropdown->filter('optgroup')->first()->filter('option')->extract(['value']));

        $list = $dropdown->filter('.ids-dropdown__items');
        self::assertSame(
            ['Outer', 'Inner', 'Other'],
            $list->filter('.ids-dropdown__group-label')->each(static fn (Crawler $label): string => $label->text())
        );
        self::assertCount(1, $list->filter('.ids-dropdown__group .ids-dropdown__group[data-group-id="inner"] .ids-dropdown__item[data-id="3"]'));

        $labelIds = $list->filter('.ids-dropdown__group-label')->each(static fn (Crawler $label): string => (string)$label->attr('id'));
        self::assertSame($labelIds, array_unique($labelIds));
        self::assertEqualsCanonicalizing($labelIds, $list->filter('.ids-dropdown__group')->extract(['aria-labelledby']));
    }

    public function testSearchIsVisibleIfThereAreMoreItems(): void
    {
        $getSearch = static function (int $count): Crawler {
            $items = array_map(static fn (int $id): array => ['id' => $id, 'label' => "Item $id"], range(1, $count));

            return self::renderDropdown([
                'maxVisibleItems' => 5,
                'items' => [['label' => 'Group', 'items' => array_slice($items, 0, 3)], ...array_slice($items, 3)],
            ])->filter('.ids-dropdown__search');
        };

        self::assertNotNull($getSearch(5)->attr('hidden'));
        self::assertNull($getSearch(6)->attr('hidden'));
        self::assertSame(
            ['dropdown-search', ''],
            $getSearch(6)->filter('.ids-input-text[data-ids-custom-init] input.ids-input--small[form]')->extract(['name', 'form'])[0]
        );
    }

    public function testOwnSource(): void
    {
        $source = self::renderDropdown(['source' => '<select name="own"></select>'])->filter('.ids-dropdown__source');

        self::assertSame('<select name="own"></select>', trim($source->html()));
    }

    public function testSourceAttributes(): void
    {
        $select = self::renderDropdown([
            'disabled' => true,
            'sourceAttributes' => ['name' => 'own', 'id' => 'my-select', 'required' => true, 'disabled' => false, 'class' => null],
        ])->filter('select');

        self::assertSame(['own', 'my-select'], $select->extract(['name', 'id'])[0]);
        self::assertNotNull($select->attr('required'));
        self::assertNull($select->attr('disabled'));
        self::assertNull($select->attr('class'));
        self::assertNull($select->attr('multiple'));
    }

    public function testHiddenAndDisabled(): void
    {
        $dropdown = self::renderDropdown(['hidden' => true, 'disabled' => true]);

        self::assertNotNull($dropdown->attr('hidden'));
        self::assertStringContainsString('ids-dropdown--disabled', (string)$dropdown->attr('class'));
        self::assertNotNull($dropdown->filter('select')->attr('disabled'));
        self::assertSame('true', $dropdown->filter('.ids-dropdown__widget.ids-input--disabled')->attr('aria-disabled'));
    }

    public function testTemplates(): void
    {
        $templates = self::renderDropdown()->filter('template.ids-dropdown__template');

        self::assertSame(['item', 'group'], $templates->extract(['data-id']));
        self::assertStringContainsString('data-id="{{ id }}" data-label="{{ label }}"', (string)preg_replace('/\s+/', ' ', $templates->eq(0)->html()));
        self::assertStringContainsString('<span class="ids-dropdown__item-label">{{ label }}</span>', $templates->eq(0)->html());
        self::assertStringContainsString('ids-dropdown__group-items', $templates->eq(1)->html());
    }

    public function testInvalidProperties(): void
    {
        self::assertRenderingFails(MissingOptionsException::class, '<twig:ibexa:dropdown_single:input />');

        foreach (["{id: 1, label: 'A'}, {id: '1', label: 'B'}", '{id: 1}', "{label: 'A'}", "'text'", "{label: 'G', items: 1}"] as $items) {
            self::assertRenderingFails(
                InvalidOptionsException::class,
                sprintf('<twig:ibexa:dropdown_single:input name="d" :items="[%s]" />', $items)
            );
        }
    }

    /**
     * @param array<string, mixed> $properties
     */
    private static function renderDropdown(array $properties = []): Crawler
    {
        return self::render(
            '<twig:ibexa:dropdown_single:input {{ ...properties }} />',
            ['properties' => $properties + ['name' => 'number', 'items' => self::ITEMS]]
        );
    }
}

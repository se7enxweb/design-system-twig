<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class SpecialDropdownTest extends ComponentTestCase
{
    private const array ITEMS = [['id' => 1, 'label' => 'One'], ['id' => 2, 'label' => 'Two']];

    public function testChipDropdown(): void
    {
        $dropdown = self::render(
            '<twig:ibexa:chip_dropdown name="a" value="2" label="Number:" icon="add" size="small" :items="items" />',
            ['items' => self::ITEMS]
        );

        self::assertClasses('ids-dropdown ids-dropdown--small ids-dropdown--chip ids-dropdown--chip-small', $dropdown);
        self::assertCount(0, $dropdown->filter('.ids-dropdown__search'));

        $widget = $dropdown->filter('.ids-dropdown__widget');
        self::assertClasses('ids-dropdown__widget', $widget);
        self::assertSame(
            ['ids-dropdown__icon', 'ids-dropdown__label', 'ids-dropdown__selection-info', 'ids-dropdown__expander'],
            $widget->children()->extract(['class'])
        );
        self::assertSame($widget->attr('aria-controls'), $dropdown->filter('.ids-dropdown__items-container')->attr('id'));
        self::assertSame('Two', $widget->filter('.ids-dropdown__selection-info-items:not([hidden])')->text());
        self::assertStringEndsWith(
            '#form-check',
            (string)$dropdown->filter('.ids-dropdown__item--selected .ids-dropdown__item-check use')->attr('xlink:href')
        );
        self::assertCount(2, $dropdown->filter('.ids-dropdown__items .ids-dropdown__item-check.ids-icon--small'));
    }

    public function testChipDropdownWithSearch(): void
    {
        $dropdown = self::render('<twig:ibexa:chip_dropdown name="a" :maxVisibleItems="1" :items="items" />', ['items' => self::ITEMS]);

        self::assertClasses('ids-dropdown ids-dropdown--medium ids-dropdown--chip ids-dropdown--chip-medium', $dropdown);
        self::assertCount(1, $dropdown->filter('.ids-dropdown__search:not([hidden]) input[name="dropdown-search"]'));
    }

    /**
     * @param list<string> $value
     */
    #[TestWith(['default', [], 'Filter', null, null])]
    #[TestWith(['default', ['1'], 'Filter', null, '1'])]
    #[TestWith(['dashboard', ['1'], 'Filter:', 'One', null])]
    #[TestWith(['dashboard', ['1', '2'], 'Filter', null, '2'])]
    #[TestWith(['more-filters', ['1', '2'], 'Filter', null, '2'])]
    #[TestWith(['more-filters-small', ['1'], null, null, '1'])]
    public function testFilterDropdown(string $type, array $value, ?string $label, ?string $visibleValue, ?string $count): void
    {
        $dropdown = self::renderFilter(['type' => $type, 'value' => $value]);
        $trigger = $dropdown->filter('button.ids-dropdown__trigger');
        $getText = static function (string $selector) use ($trigger): ?string {
            $element = $trigger->filter($selector . ':not([hidden])');

            return $element->count() ? $element->text() : null;
        };

        self::assertStringContainsString("ids-dropdown--filter ids-dropdown--filter-$type", (string)$dropdown->attr('class'));
        self::assertSame($value !== [], str_contains((string)$dropdown->attr('class'), 'ids-dropdown--selected'));
        self::assertSame(['Filter', 'false'], $trigger->extract(['data-label', 'aria-expanded'])[0]);
        self::assertSame($type === 'more-filters-small' ? 'Filter' : null, $trigger->attr('aria-label'));
        self::assertSame($label, $getText('.ids-dropdown__trigger-label'));
        self::assertSame($visibleValue, $getText('.ids-dropdown__value'));
        self::assertSame($count, $getText('.ids-dropdown__counter'));
        self::assertCount(str_starts_with($type, 'more') ? 1 : 0, $trigger->filter('.ids-dropdown__trigger-icon'));
        self::assertCount(str_starts_with($type, 'more') ? 0 : 1, $trigger->filter('.ids-dropdown__chevron'));
        self::assertCount(count($value), $dropdown->filter('select[multiple] option[selected]'));

        $clearButton = $dropdown->filter('.ids-dropdown__items-container > .ids-dropdown__footer .ids-dropdown__clear-btn');
        self::assertSame('Clear', $clearButton->text());
        self::assertClasses('ids-btn ids-btn--tertiary-alt ids-btn--small ids-dropdown__clear-btn', $clearButton);
        self::assertStringEndsWith('#discard', (string)$clearButton->filter('use')->attr('xlink:href'));
        self::assertSame(['group', 'Filter'], $dropdown->filter('.ids-dropdown__items-container')->extract(['role', 'aria-label'])[0]);
        self::assertSame($value === [], $clearButton->attr('disabled') !== null);
    }

    public function testFilterSearch(): void
    {
        self::assertNull(self::renderFilter([])->filter('.ids-dropdown__search')->attr('hidden'));
        self::assertNotNull(self::renderFilter(['hasSearch' => false])->filter('.ids-dropdown__search')->attr('hidden'));
    }

    public function testFilterCannotBeDisabled(): void
    {
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:filter_dropdown name="a" label="A" :disabled="true" />');
    }

    /**
     * @param array<string, mixed> $properties
     */
    private static function renderFilter(array $properties): Crawler
    {
        return self::render('<twig:ibexa:filter_dropdown {{ ...properties }} />', [
            'properties' => $properties + ['name' => 'a', 'label' => 'Filter', 'items' => self::ITEMS],
        ]);
    }
}

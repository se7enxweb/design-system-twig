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

final class DropdownMultiTest extends ComponentTestCase
{
    public function testUnknownValuesAreIgnored(): void
    {
        $dropdown = self::renderDropdown(['2', '9']);

        self::assertClasses('ids-dropdown ids-dropdown--medium ids-dropdown--multi', $dropdown);
        self::assertSame(['2'], $dropdown->filter('select[multiple] option[selected]')->extract(['value']));
        self::assertSame(['2'], $dropdown->filter('.ids-dropdown__items .ids-dropdown__item--selected')->extract(['data-id']));
        self::assertSame(['2'], $dropdown->filter('.ids-dropdown__items input[checked][data-ids-custom-init]')->extract(['value']));
        self::assertCount(0, $dropdown->filter('.ids-dropdown__items input[name]'));
    }

    public function testSelectionInTheOrderOfTheItems(): void
    {
        $items = self::renderDropdown([3, '1'])->filter('.ids-dropdown__selection-info-items:not([hidden]) .ids-overflow-list__items');

        self::assertSame(
            ['One', 'Three', '+0'],
            $items->filter('.ids-chip__content')->each(static fn (Crawler $chip): string => $chip->text())
        );
        self::assertSame(['1', '3'], $items->filter('.ids-dropdown__selected-item[data-id]')->extract(['data-id']));

        $more = $items->filter('.ids-dropdown__selected-item--more');
        self::assertCount(0, $more->filter('button'));
        self::assertNotNull($more->attr('hidden'));
    }

    public function testPatterns(): void
    {
        $dropdown = self::renderDropdown([]);
        $templates = $dropdown->filter('.ids-overflow-list__template');

        self::assertNotNull($dropdown->filter('.ids-dropdown__selection-info-items')->attr('hidden'));
        self::assertSame('{{ id }}', $templates->eq(0)->filter('.ids-chip')->attr('data-id'));
        self::assertSame('{{ label }}', $templates->eq(0)->filter('.ids-chip__content')->html());
        self::assertNull($templates->eq(1)->filter('.ids-chip')->attr('hidden'));
        self::assertSame('+{{ hidden_count }}', $templates->eq(1)->filter('.ids-chip__content')->html());
        self::assertSame(
            '{{ id }}',
            $dropdown->filter('.ids-dropdown__template[data-id="item"] input[type="checkbox"]')->attr('value')
        );
    }

    public function testInvalidValue(): void
    {
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:dropdown_multi:input name="d" value="1" />');
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:dropdown_multi:input name="d" :value="[true]" />');
    }

    /**
     * @param list<int|string> $value
     */
    private static function renderDropdown(array $value): Crawler
    {
        return self::render(
            '<twig:ibexa:dropdown_multi:input name="numbers[]" :items="items" :value="value" />',
            [
                'value' => $value,
                'items' => [
                    ['id' => 1, 'label' => 'One'],
                    ['id' => 2, 'label' => 'Two'],
                    ['id' => 3, 'label' => 'Three'],
                ],
            ]
        );
    }
}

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
use Symfony\Component\OptionsResolver\Exception\ExceptionInterface;

final class ListFieldTest extends ComponentTestCase
{
    private const array ITEMS = [
        ['id' => 'a', 'label' => 'One', 'value' => '1', 'attributes' => ['data-x' => 'y'], 'label_attributes' => ['title' => 'T']],
        ['id' => 'b', 'label' => 'Two', 'value' => '01', 'disabled' => true, 'name' => 'ignored', 'required' => false],
        ['id' => 'c', 'label' => 'Three <', 'value' => '3'],
    ];

    public function testCheckboxes(): void
    {
        $list = self::renderList('checkbox', ['value' => ['1', '3'], 'required' => true]);

        self::assertClasses(
            'ids-field ids-field--list ids-choice-inputs-list ids-choice-inputs-list--vertical ids-checkboxes-list-field',
            $list
        );
        self::assertCount(3, $list->filter('.ids-choice-inputs-list__items[role="group"] > .ids-checkbox-field'));
        self::assertSame(['1', '3'], $list->filter('input[checked]')->extract(['value']));
        self::assertSame(['numbers', 'numbers', 'numbers'], $list->filter('input')->extract(['name']));
        self::assertCount(0, $list->filter('input[required], input[label], [label]'));
        self::assertSame(['a'], $list->filter('input[data-x="y"]')->extract(['id']));
        self::assertSame(['a'], $list->filter('label[title="T"]')->extract(['for']));
        self::assertSame(['b'], $list->filter('input[disabled]')->extract(['id']));
        self::assertSame(
            ['One', 'Two', 'Three <'],
            $list->filter('.ids-choice-input-field__label')->each(static fn (Crawler $label): string => $label->text())
        );

        $label = $list->filter('.ids-label--required');
        self::assertSame('Numbers', $label->text());
        self::assertNull($label->attr('for'));
        self::assertSame($label->attr('id'), $list->filter('.ids-choice-inputs-list__items')->attr('aria-labelledby'));
    }

    #[TestWith(['radio_button', 'ids-choice-inputs-list--vertical ids-radio-buttons-list-field'])]
    #[TestWith(['alt_radio', 'ids-choice-inputs-list--horizontal ids-alt-radio-list-field'])]
    public function testRadios(string $component, string $classes): void
    {
        $list = self::renderList($component, ['value' => '01', 'required' => true]);

        self::assertClasses('ids-field ids-field--list ids-choice-inputs-list ' . $classes, $list);
        self::assertSame(['b'], $list->filter('[role="radiogroup"] input[type="radio"][checked]')->extract(['id']));
        self::assertCount(3, $list->filter('input[required]'));
        self::assertSame(['a'], $list->filter('input[data-x="y"]')->extract(['id']));
    }

    public function testInvalidItems(): void
    {
        self::assertRenderingFails(
            ExceptionInterface::class,
            '<twig:ibexa:checkbox:list_field name="a" :items="[{id: \'a\', label: \'A\'}]" />'
        );
        self::assertRenderingFails(ExceptionInterface::class, '<twig:ibexa:radio_button:list_field name="a" direction="up" />');
    }

    /**
     * @param array<string, mixed> $properties
     */
    private static function renderList(string $component, array $properties): Crawler
    {
        $template = <<<'TWIG'
            <twig:ibexa:%1$s:list_field name="numbers" :items="items" {{ ...properties }}>
                <twig:block name="label">Numbers</twig:block>
            </twig:ibexa:%1$s:list_field>
            TWIG;

        return self::render(sprintf($template, $component), ['items' => self::ITEMS, 'properties' => $properties]);
    }
}

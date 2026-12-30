<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class ButtonTest extends ComponentTestCase
{
    public function testDefaults(): void
    {
        $button = self::render('<twig:ibexa:button>Save</twig:ibexa:button>');

        self::assertCount(1, $button);
        self::assertSame('button', $button->nodeName());
        self::assertSame('button', $button->attr('type'));
        self::assertClasses('ids-btn ids-btn--primary ids-btn--medium', $button);
        self::assertSame('<div class="ids-btn__label">Save</div>', $button->html());
    }

    public function testIconOnly(): void
    {
        $button = self::render('<twig:ibexa:button icon="trash" title="Delete" class="my-button"></twig:ibexa:button>');

        self::assertClasses('ids-btn ids-btn--primary ids-btn--medium ids-btn--icon-only my-button', $button);
        self::assertSame('Delete', $button->attr('title'));
        self::assertCount(0, $button->filter('.ids-btn__label'));
        self::assertStringContainsString('all-icons.svg#trash', $button->filter('.ids-btn__icon > .ids-icon--small')->html());
    }

    public function testContentWithoutTextCountsAsMissing(): void
    {
        $button = self::render('<twig:ibexa:button icon="trash" label="Label"> <b> </b> </twig:ibexa:button>');

        self::assertStringContainsString('ids-btn--icon-only', (string)$button->attr('class'));
    }

    public function testLabelIsUsedIfContentIsBlank(): void
    {
        $button = self::render('<twig:ibexa:button label="A & B"> </twig:ibexa:button>');

        self::assertSame('A &amp; B', $button->filter('.ids-btn__label')->html());
    }

    public function testFunctionCall(): void
    {
        $button = self::render("{{ component('ibexa:button', {label: 'Clear', htmlType: 'reset', disabled: true, icon_url: '/my.svg'}) }}");

        self::assertSame('reset', $button->attr('type'));
        self::assertNotNull($button->attr('disabled'));
        self::assertSame('Clear', $button->text());
        self::assertStringContainsString('xlink:href="/my.svg"', $button->html());
    }

    public function testIconPosition(): void
    {
        $order = static fn (string $position): array => self::render(
            sprintf('<twig:ibexa:button icon="add" icon_position="%s">Add</twig:ibexa:button>', $position)
        )->children()->extract(['class']);

        self::assertSame(['ids-btn__icon', 'ids-btn__label'], $order('start'));
        self::assertSame(['ids-btn__label', 'ids-btn__icon'], $order('end'));
    }

    public function testBlocks(): void
    {
        $button = self::render(
            '<twig:ibexa:button icon="add"><twig:block name="icon_inner_start"><i></i></twig:block>Add</twig:ibexa:button>'
        );

        self::assertSame('<i></i>', $button->filter('.ids-btn__icon')->html());
        self::assertSame('Add', $button->text());

        $button = self::render('<twig:ibexa:button><twig:block name="button_inner"><i></i></twig:block></twig:ibexa:button>');

        self::assertSame('<i></i>', $button->html());
    }

    public function testCompatibilityPropertiesAreNotPrinted(): void
    {
        $html = self::renderHtml('<twig:ibexa:button icon="add" icon_size="small-medium" icon_only="true">Add</twig:ibexa:button>');

        self::assertStringNotContainsString('icon_size', $html);
        self::assertStringNotContainsString('icon_only', $html);
        self::assertStringContainsString('ids-icon--small"', $html);
    }

    #[DataProvider('provideInvalidButtons')]
    public function testInvalidProperties(string $template): void
    {
        self::assertRenderingFails(InvalidOptionsException::class, $template);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidButtons(): iterable
    {
        yield 'icon and icon_url' => ['<twig:ibexa:button icon="add" icon_url="/my.svg" />'];
        yield 'unknown type' => ['<twig:ibexa:button type="zzz" />'];
        yield 'text instead of bool' => ['<twig:ibexa:button disabled="1" />'];
    }
}

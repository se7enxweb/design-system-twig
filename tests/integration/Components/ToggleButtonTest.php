<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;

final class ToggleButtonTest extends ComponentTestCase
{
    public function testCheckedToggle(): void
    {
        $toggle = self::render(
            '<twig:ibexa:toggle_button:input id="t" name="active" value="1" onLabel="Yes" offLabel="No" :checked="true" class="my-toggle" />'
        );

        self::assertClasses('ids-toggle ids-toggle--medium ids-toggle--checked my-toggle', $toggle);
        self::assertNotNull($toggle->attr('data-ids-twig'));

        $input = $toggle->filter('.ids-toggle__source > input');
        self::assertSame(['checkbox', 't', 'active', '1'], [
            $input->attr('type'),
            $input->attr('id'),
            $input->attr('name'),
            $input->attr('value'),
        ]);
        self::assertNotNull($input->attr('checked'));
        self::assertNotNull($input->attr('data-ids-custom-init'));

        self::assertCount(1, $toggle->filter('.ids-toggle__widget[role="button"] > .ids-toggle__indicator'));

        $label = $toggle->filter('label.ids-choice-input-label.ids-toggle__label');
        self::assertSame('Yes', $label->html());
        self::assertSame(['t', 'Yes', 'No'], [
            $label->attr('for'),
            $label->attr('data-ids-label-on'),
            $label->attr('data-ids-label-off'),
        ]);
    }

    public function testDefaults(): void
    {
        $toggle = self::render('<twig:ibexa:toggle_button:input size="small" :disabled="true" />');

        self::assertClasses('ids-toggle ids-toggle--small ids-toggle--disabled', $toggle);
        self::assertSame('Off', $toggle->filter('.ids-toggle__label')->text());
        self::assertSame('On', $toggle->filter('.ids-toggle__label')->attr('data-ids-label-on'));
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string)$toggle->filter('input')->attr('id'));
        self::assertSame($toggle->filter('input')->attr('id'), $toggle->filter('label')->attr('for'));
    }

    public function testReplacedInput(): void
    {
        $toggle = self::render(<<<'TWIG'
            <twig:ibexa:toggle_button:input name="active">
                <twig:block name="input"><input type="radio" value="1"><input type="radio" value="0"></twig:block>
            </twig:ibexa:toggle_button:input>
            TWIG);

        self::assertSame(['1', '0'], $toggle->filter('.ids-toggle__source')->children()->extract(['value']));
        self::assertCount(2, $toggle->filter('input'));
    }
}

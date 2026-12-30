<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class InputTextTest extends ComponentTestCase
{
    public function testStructure(): void
    {
        $root = self::render(
            '<twig:ibexa:input_text:input id="i" name="n" value="v" class="my-input" root_class="my-root" data-ids-custom-init="true" />'
        );

        self::assertClasses('ids-input-text my-root', $root);
        self::assertSame('true', $root->attr('data-ids-custom-init'));
        self::assertNotNull($root->attr('data-ids-twig'));
        self::assertSame(['ids-input-text__source', 'ids-input-text__actions'], $root->children()->extract(['class']));

        $input = $root->filter('.ids-input-text__source > input');
        self::assertClasses('ids-input ids-input--text ids-input--medium my-input', $input);
        self::assertSame(['text', 'i', 'n', 'v'], $input->extract(['type', 'id', 'name', 'value'])[0]);
        self::assertNull($input->attr('data-ids-custom-init'));
        self::assertNull($input->attr('root_class'));

        self::assertSame(['ids-input-text__action'], $root->filter('.ids-input-text__actions')->children()->extract(['class']));
    }

    public function testClearButton(): void
    {
        $root = self::render('<twig:ibexa:input_text:input :send_form_after_clearing="true" :disabled="true" />');
        $button = $root->filter('.ids-input-text__action--hidden > button');

        self::assertClasses('ids-btn ids-btn--tertiary-alt ids-btn--small ids-btn--icon-only ids-clear-btn', $button);
        self::assertSame(['Clear', 'Clear', ''], $button->extract(['title', 'aria-label', 'data-send-form-after-clearing'])[0]);
        self::assertNotNull($button->attr('data-send-form-after-clearing'));
        self::assertNotNull($button->attr('disabled'));
        self::assertStringEndsWith('#discard', (string)$button->filter('use')->attr('xlink:href'));

        $button = self::render('<twig:ibexa:ui:clear_button class="my-button" />');

        self::assertNull($button->attr('data-send-form-after-clearing'));
        self::assertStringEndsWith('ids-clear-btn my-button', (string)$button->attr('class'));
    }

    public function testPasswordWithOwnAction(): void
    {
        $root = self::render(<<<'TWIG'
            <twig:ibexa:input_text:input
                type="password"
                id="p"
                root_class="my-root"
                :required="true"
                :error="true"
                :has_search_action="false"
                actions_after="<b>Own</b>"
            />
            TWIG);
        $actions = $root->filter('.ids-input-text__actions')->children();

        self::assertCount(3, $actions);
        self::assertCount(1, $actions->eq(0)->filter('.ids-clear-btn'));
        self::assertCount(1, $actions->eq(1)->filter('button.ids-input-text__password-toggler[title][aria-label]'));
        self::assertNull($actions->eq(1)->filter('.ids-input-text__password-icon--show')->attr('hidden'));
        self::assertNotNull($actions->eq(1)->filter('.ids-input-text__password-icon--hide')->attr('hidden'));
        self::assertCount(2, $actions->eq(1)->filter('.ids-icon--tiny'));
        self::assertClasses('ids-input-text__action ids-input-text__action--custom', $actions->eq(2));
        self::assertSame('<b>Own</b>', $actions->eq(2)->html());

        $input = $root->filter('input');
        self::assertSame('p', $input->attr('id'));
        self::assertNotNull($input->attr('required'));
        self::assertClasses('ids-input ids-input--password ids-input--medium ids-input--error ids-input--required', $input);
        self::assertStringNotContainsString('my-root', $root->html());
    }

    public function testSearchButton(): void
    {
        $root = self::render('<twig:ibexa:input_text:input type="search" size="small" :has_search_action="true" search_button_type="button" />');
        $button = $root->filter('button.ids-input-text__search-btn');

        self::assertSame(['button', 'Search', 'Search'], $button->extract(['type', 'title', 'aria-label'])[0]);
        self::assertCount(0, $root->filter('.ids-input-text__password-toggler'));
    }

    public function testInvalidProperties(): void
    {
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:input_text:input type="date" />');
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:input_text:input required="required" />');
    }
}

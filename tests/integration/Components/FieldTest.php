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
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class FieldTest extends ComponentTestCase
{
    public function testTextField(): void
    {
        $field = self::render(<<<'TWIG'
            <twig:ibexa:input_text:field
                id="email"
                name="user[email]"
                value="a@example.com"
                class="my-field"
                :required="true"
                :input="{type: 'email', size: 'small', placeholder: 'Address'}"
                :labelExtra="{class: 'my-label'}"
                :helperTextExtra="{type: 'error'}"
            >
                <twig:block name="label">Email</twig:block>
                <twig:block name="helper_text">Wrong</twig:block>
            </twig:ibexa:input_text:field>
            TWIG);

        self::assertClasses('ids-field ids-field--input-text ids-input-text-field my-field', $field);
        self::assertNotNull($field->attr('data-ids-twig'));
        self::assertSame(
            ['ids-field__label-wrapper', 'ids-field__source-wrapper', 'ids-field__helper-text-wrapper'],
            $field->children()->extract(['class'])
        );

        $label = $field->filter('.ids-field__label-wrapper > label');
        self::assertClasses('ids-label ids-label--required my-label', $label);
        self::assertSame(['email', 'Email'], [$label->attr('for'), $label->html()]);

        $input = $field->filter('.ids-field__source-wrapper > .ids-input-text input');
        self::assertSame(
            ['email', 'email', 'user[email]', 'a@example.com', 'Address', 'email-helper-text'],
            $input->extract(['type', 'id', 'name', 'value', 'placeholder', 'aria-describedby'])[0]
        );
        self::assertNotNull($input->attr('required'));

        $helperText = $field->filter('.ids-field__helper-text-wrapper > .ids-helper-text--error');
        self::assertSame(['email-helper-text', 'Wrong'], [$helperText->attr('id'), $helperText->text()]);
    }

    public function testFieldWithoutTexts(): void
    {
        $field = self::render('<twig:ibexa:input_text:field id="a" name="a" />');

        self::assertSame(['ids-field__source-wrapper'], $field->children()->extract(['class']));
        self::assertNull($field->filter('input')->attr('aria-describedby'));
        self::assertNull($field->filter('input')->attr('value'));
    }

    public function testToggleField(): void
    {
        $field = self::render(<<<'TWIG'
            <twig:ibexa:toggle_button:field name="active" value="1" :input="{checked: true}">
                <twig:block name="label">Active</twig:block>
            </twig:ibexa:toggle_button:field>
            TWIG);

        self::assertClasses('ids-field ids-field--toggle ids-toggle-field', $field);
        self::assertCount(1, $field->filter('.ids-toggle--checked input[name="active"][value="1"][checked]'));
        self::assertNotEmpty($field->filter('input')->attr('id'));
        self::assertSame($field->filter('input')->attr('id'), $field->filter('.ids-label')->attr('for'));
    }

    public function testCheckboxField(): void
    {
        $field = self::render(<<<'TWIG'
            <twig:ibexa:checkbox:field
                id="agree"
                name="agree"
                value="1"
                class="my-field"
                inputWrapperClassName="my-wrapper"
                labelClassName="my-label"
                :checked="true"
                :disabled="true"
                :error="true"
            >I <b>agree</b></twig:ibexa:checkbox:field>
            TWIG);

        self::assertClasses(
            'ids-choice-input-field ids-checkbox-field ids-choice-input-field--disabled ids-choice-input-field--error my-field',
            $field
        );
        self::assertCount(
            1,
            $field->filter('.ids-choice-input-field__input-wrapper.my-wrapper > input#agree[type="checkbox"][checked][disabled]')
        );

        $label = $field->filter('label');
        self::assertClasses('ids-choice-input-label ids-choice-input-field__label my-label', $label);
        self::assertSame(['agree', 'I <b>agree</b>'], [$label->attr('for'), $label->html()]);
    }

    public function testRadioButtonField(): void
    {
        $field = self::render('<twig:ibexa:radio_button:field id="a" name="b" value="c">D</twig:ibexa:radio_button:field>');

        self::assertClasses('ids-choice-input-field ids-radio-button-field', $field);
        self::assertCount(1, $field->filter('input#a[type="radio"][name="b"][value="c"]'));
    }

    public function testAltRadio(): void
    {
        $radio = self::render(
            '<twig:ibexa:alt_radio:input id="a" name="b" value="c" label="Tile" tileClass="my-tile" class="my-input" :checked="true" :error="true" />'
        );

        self::assertClasses('ids-alt-radio', $radio);
        self::assertNotNull($radio->attr('data-ids-twig'));

        $input = $radio->filter('.ids-alt-radio__source > input');
        self::assertSame(['radio', 'a', 'b', 'c', 'Tile'], $input->extract(['type', 'id', 'name', 'value', 'aria-label'])[0]);
        self::assertNotNull($input->attr('checked'));
        self::assertStringContainsString('my-input', (string)$input->attr('class'));

        $tile = $radio->filter('.ids-alt-radio__tile[role="button"]');
        self::assertClasses('ids-alt-radio__tile my-tile ids-alt-radio__tile--checked ids-alt-radio__tile--error', $tile);
        self::assertSame('Tile', $tile->html());
    }

    #[DataProvider('provideInvalidFields')]
    public function testInvalidProperties(string $exceptionClass, string $template): void
    {
        self::assertTrue(is_a($exceptionClass, \Throwable::class, true));
        self::assertRenderingFails($exceptionClass, $template);
    }

    /**
     * @return iterable<string, array{class-string<\Throwable>, string}>
     */
    public static function provideInvalidFields(): iterable
    {
        yield 'text field without id' => [MissingOptionsException::class, '<twig:ibexa:input_text:field name="a" />'];
        yield 'checkbox field without id' => [MissingOptionsException::class, '<twig:ibexa:checkbox:field name="a" />'];
        yield 'blank id' => [InvalidOptionsException::class, '<twig:ibexa:radio_button:field id=" " />'];
        yield 'name in the extra properties' => [InvalidOptionsException::class, '<twig:ibexa:toggle_button:field name="a" :input="{name: \'b\'}" />'];
        yield 'target in the label properties' => [InvalidOptionsException::class, '<twig:ibexa:toggle_button:field name="a" :labelExtra="{for: \'b\'}" />'];
        yield 'tile without label' => [MissingOptionsException::class, '<twig:ibexa:alt_radio:input name="a" />'];
    }
}

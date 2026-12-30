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

final class ChoiceInputTest extends ComponentTestCase
{
    public function testCheckedCheckbox(): void
    {
        $input = self::render(
            '<twig:ibexa:checkbox:input id="agree" name="agree" value="yes" class="one" inputClass="two" :checked="true" :indeterminate="true" />'
        );

        self::assertSame('input', $input->nodeName());
        self::assertSame(
            ['checkbox', 'agree', 'agree', 'yes'],
            [$input->attr('type'), $input->attr('id'), $input->attr('name'), $input->attr('value')]
        );
        self::assertNotNull($input->attr('checked'));
        self::assertNotNull($input->attr('data-ids-twig'));
        self::assertNull($input->attr('disabled'));
        self::assertNull($input->attr('inputclass'));
        self::assertClasses('ids-input ids-input--checkbox ids-input--medium ids-input--indeterminate two one', $input);
    }

    public function testRadioButtonStates(): void
    {
        $input = self::render('<twig:ibexa:radio_button:input size="small" :disabled="true" :error="true" :required="true" />');

        self::assertSame('radio', $input->attr('type'));
        self::assertNull($input->attr('name'));
        self::assertNull($input->attr('value'));
        self::assertNotNull($input->attr('disabled'));
        self::assertNotNull($input->attr('required'));
        self::assertClasses(
            'ids-input ids-input--radio ids-input--small ids-input--disabled ids-input--error ids-input--required',
            $input
        );
    }

    public function testAttributesOfTheCallerWin(): void
    {
        $input = self::render("{{ component('ibexa:radio_button:input', {value: '1', 'data-ids-twig': false, onclick: true}) }}");

        self::assertNull($input->attr('data-ids-twig'));
        self::assertSame('', $input->attr('onclick'));
        self::assertSame('1', $input->attr('value'));
    }

    #[DataProvider('provideInvalidInputs')]
    public function testInvalidProperties(string $template): void
    {
        self::assertRenderingFails(InvalidOptionsException::class, $template);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidInputs(): iterable
    {
        yield 'integer value' => ['<twig:ibexa:checkbox:input :value="3" />'];
        yield 'blank name' => ['<twig:ibexa:checkbox:input name=" " />'];
        yield 'unknown size' => ['<twig:ibexa:radio_button:input size="large" />'];
    }
}

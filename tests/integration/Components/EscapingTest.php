<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EscapingTest extends ComponentTestCase
{
    #[DataProvider('provideTemplates')]
    public function testTextIsEscaped(string $template): void
    {
        $html = self::renderHtml($template, ['text' => '"><script>alert(1)</script>']);

        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('"&gt;', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTemplates(): iterable
    {
        yield 'button label' => ['<twig:ibexa:button :label="text" />'];
        yield 'button attribute' => ['<twig:ibexa:button :title="text" />'];
        yield 'link' => ['<twig:ibexa:link :href="text" :label="text" />'];
        yield 'icon' => ['<twig:ibexa:icon :name="text" />'];
        yield 'choice label' => ['<twig:ibexa:choice_input_label for="a" :content="text" />'];
        yield 'checkbox' => ['<twig:ibexa:checkbox:input :value="text" :inputClass="text" />'];
        yield 'toggle' => ['<twig:ibexa:toggle_button:input :onLabel="text" :offLabel="text" :name="text" />'];
        yield 'text input' => ['<twig:ibexa:input_text:input :value="text" :root_class="text" />'];
        yield 'tag' => ['<twig:ibexa:tag :customTextColor="text" customBackgroundColor="red">A</twig:ibexa:tag>'];
        yield 'alert' => ['<twig:ibexa:alert type="info" :title="text" />'];
        yield 'expander' => ['<twig:ibexa:accordion :expanderExpandLabel="text" />'];
        yield 'tab' => ['<twig:ibexa:tabs:tab :label="text" :href="text" :itemClass="text" />'];
        yield 'single dropdown' => [
            '<twig:ibexa:dropdown_single:input :name="text" :items="[{id: text, label: text}, {id: 1, label: text}]" :placeholder="text" />',
        ];
        yield 'multi dropdown' => [
            '<twig:ibexa:dropdown_multi:input name="a" :value="[text]" :items="[{label: text, items: [{id: text, label: text}]}]" :sourceAttributes="{id: text}" />',
        ];
    }
}

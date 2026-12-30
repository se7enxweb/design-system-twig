<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class LabelTest extends ComponentTestCase
{
    public function testLabel(): void
    {
        $label = self::render('<twig:ibexa:label for="name" :required="true" :error="true">Name</twig:ibexa:label>');

        self::assertSame('label', $label->nodeName());
        self::assertSame('name', $label->attr('for'));
        self::assertClasses('ids-label ids-label--required ids-label--error', $label);
        self::assertSame('Name', $label->html());
    }

    public function testChoiceInputLabel(): void
    {
        $label = self::render('<twig:ibexa:choice_input_label for="choice" content="A < B" class="my-label" />');

        self::assertSame('choice', $label->attr('for'));
        self::assertClasses('ids-choice-input-label my-label', $label);
        self::assertSame('A &lt; B', $label->html());

        $label = self::render('<twig:ibexa:choice_input_label for="choice" content="Unused"><b>Bold</b></twig:ibexa:choice_input_label>');

        self::assertSame('<b>Bold</b>', $label->html());
    }

    public function testInvalidProperties(): void
    {
        self::assertRenderingFails(MissingOptionsException::class, '<twig:ibexa:choice_input_label content="A" />');
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:choice_input_label for=" " />');
    }
}

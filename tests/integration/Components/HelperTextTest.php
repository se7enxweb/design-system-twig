<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;

final class HelperTextTest extends ComponentTestCase
{
    public function testError(): void
    {
        $text = self::render('<twig:ibexa:helper_text type="error" id="help">Too <b>long</b></twig:ibexa:helper_text>');

        self::assertClasses('ids-helper-text ids-helper-text--error', $text);
        self::assertSame('help', $text->attr('id'));
        self::assertSame('Too <b>long</b>', $text->filter('.ids-helper-text__content-wrapper')->html());
        self::assertStringEndsWith(
            '#alert-error',
            (string)$text->filter('.ids-helper-text__icon-wrapper > .ids-helper-text__icon.ids-icon--tiny-small use')->attr('xlink:href')
        );
        self::assertSame(['default', 'error'], $text->filter('template.ids-helper-text__icon-template')->extract(['data-ids-type']));
    }

    public function testNothingWithoutText(): void
    {
        self::assertSame('', self::renderHtml('<twig:ibexa:helper_text> </twig:ibexa:helper_text>'));
    }
}

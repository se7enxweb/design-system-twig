<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class AlertTest extends ComponentTestCase
{
    public function testPatternForScripts(): void
    {
        $html = self::renderHtml(
            '<twig:ibexa:alert type="{{ type }}" variant="toast" title="{{ message }}" :isDismissible="true" data-ids-custom-init="true" />',
            ['type' => 'error', 'message' => '{{ message }}']
        );
        $alert = self::render('{{ html|raw }}', ['html' => $html]);

        self::assertStringStartsWith('<div', $html);
        self::assertSame('alert', $alert->attr('role'));
        self::assertClasses('ids-alert ids-alert--error ids-alert--toast', $alert);
        self::assertSame('{{ message }}', $alert->filter('.ids-alert__title')->html());
        self::assertSame('Close', $alert->filter('button.ids-alert__close-btn.ids-btn--icon-only')->attr('aria-label'));
        self::assertSame('true', $alert->attr('data-ids-custom-init'));
    }

    #[TestWith(['success', 'status', 'check-circle'])]
    #[TestWith(['warning', 'alert', 'alert-warning'])]
    #[TestWith(['error', 'alert', 'alert-error'])]
    #[TestWith(['info', 'status', 'info-rounded'])]
    public function testDefaultRoleAndIcon(string $type, string $role, string $icon): void
    {
        $alert = self::render('<twig:ibexa:alert type="{{ type }}" />', ['type' => $type]);

        self::assertSame($role, $alert->attr('role'));
        self::assertStringEndsWith('#' . $icon, (string)$alert->filter('.ids-alert__icon.ids-icon--small use')->attr('xlink:href'));
        self::assertCount(0, $alert->filter('.ids-alert__content')->children());
        self::assertCount(0, $alert->filter('button'));
    }

    public function testContentAndActions(): void
    {
        $alert = self::render(<<<'TWIG'
            <twig:ibexa:alert type="info" role="alert" iconPath="/my.svg">
                <b>Text</b>
                <twig:block name="actions"><i>Go</i></twig:block>
            </twig:ibexa:alert>
            TWIG);

        self::assertSame('alert', $alert->attr('role'));
        self::assertSame('<b>Text</b>', trim($alert->filter('.ids-alert__description')->html()));
        self::assertSame('<i>Go</i>', $alert->filter('.ids-alert__actions')->html());
        self::assertSame('/my.svg', $alert->filter('use')->attr('xlink:href'));
    }

    public function testBlankActionsAreLeftOut(): void
    {
        $alert = self::render('<twig:ibexa:alert type="info"><twig:block name="actions"> </twig:block></twig:ibexa:alert>');

        self::assertCount(0, $alert->filter('.ids-alert__actions'));
    }

    public function testInvalidProperties(): void
    {
        self::assertRenderingFails(MissingOptionsException::class, '<twig:ibexa:alert title="Text" />');
        self::assertRenderingFails(InvalidOptionsException::class, '<twig:ibexa:alert type="info" role="button" />');
    }
}

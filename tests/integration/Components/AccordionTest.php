<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

namespace Ibexa\Tests\Integration\DesignSystemTwig\Components;

use Ibexa\Tests\Integration\DesignSystemTwig\ComponentTestCase;

final class AccordionTest extends ComponentTestCase
{
    private const string ACCORDION = <<<'TWIG'
        <twig:ibexa:accordion class="my-accordion" data-name="x" :initiallyExpanded="is_open" expanderType="chevron" :expanderHasLabel="has_label">
            <twig:block name="header"><b>Header</b></twig:block>
            <twig:block name="content"><i>Content</i></twig:block>
        </twig:ibexa:accordion>
        TWIG;

    public function testExpanded(): void
    {
        $accordion = self::render(self::ACCORDION, ['is_open' => true, 'has_label' => true]);

        self::assertClasses('ids-accordion ids-accordion--is-expanded my-accordion', $accordion);
        self::assertSame('x', $accordion->attr('data-name'));
        self::assertNotNull($accordion->attr('data-ids-twig'));
        self::assertSame('<b>Header</b>', $accordion->filter('.ids-accordion__header > .ids-accordion__header-content')->html());
        self::assertSame('<i>Content</i>', $accordion->filter('.ids-accordion__content')->html());

        $expander = $accordion->filter('.ids-accordion__header > button.ids-expander');
        self::assertClasses(
            'ids-btn ids-btn--tertiary-alt ids-btn--small ids-expander ids-expander--has-label ids-expander--has-icon ids-expander--is-expanded',
            $expander
        );
        self::assertSame(['Show', 'Hide', 'true'], $expander->extract(['data-expand-label', 'data-collapse-label', 'aria-expanded'])[0]);
        self::assertSame('Hide', $expander->text());
        self::assertSame(['ids-btn__icon', 'ids-btn__label'], $expander->children()->extract(['class']));
        self::assertStringEndsWith('#arrow-chevron-down', (string)$expander->filter('use')->attr('xlink:href'));
    }

    public function testCollapsedWithoutLabel(): void
    {
        $accordion = self::render(self::ACCORDION, ['is_open' => false, 'has_label' => false]);
        $expander = $accordion->filter('button.ids-expander');

        self::assertClasses('ids-accordion my-accordion', $accordion);
        self::assertClasses(
            'ids-btn ids-btn--tertiary-alt ids-btn--small ids-btn--icon-only ids-expander ids-expander--has-icon',
            $expander
        );
        self::assertSame(['false', 'Show'], $expander->extract(['aria-expanded', 'aria-label'])[0]);
    }

    public function testScriptsAreLoadedOnce(): void
    {
        $html = self::renderHtml(self::ACCORDION . self::ACCORDION, ['is_open' => false, 'has_label' => false]);

        self::assertSame(1, substr_count($html, 'src="/build/accordion.js"'));
        self::assertSame(1, substr_count($html, 'src="/build/expander.js"'));
    }

    public function testExpander(): void
    {
        $expander = self::render(
            '<twig:ibexa:expander type="caret" expandLabel="More" collapseLabel="Less" :hasIcon="false" class="my-expander" />'
        );

        self::assertClasses(
            'ids-btn ids-btn--tertiary-alt ids-btn--small ids-expander ids-expander--has-label my-expander',
            $expander
        );
        self::assertSame('<div class="ids-btn__label">More</div>', $expander->html());
        self::assertNull($expander->attr('aria-label'));
    }

    protected function setUp(): void
    {
        self::tearDownAfterClass();
    }
}

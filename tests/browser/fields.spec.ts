/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { expect, test } from '@playwright/test';

import { getSelectedValues, openPage, takeEvents } from './support';

test.beforeEach(async ({ page }) => {
    await openPage(page, 'fields');
});

test('shows an error as soon as a required field is empty', async ({ page }) => {
    const field = page.locator('.ids-input-text-field');
    const helperText = field.locator('.ids-helper-text');

    await field.locator('input').fill('');
    await expect(field.locator('input')).toHaveClass(/ids-input--error/);
    await expect(field.locator('.ids-label')).toHaveClass(/ids-label--error/);
    await expect(helperText).toHaveClass(/ids-helper-text--error/);
    await expect(helperText.locator('.ids-helper-text__content-wrapper')).toHaveText(/fill/i);
    await expect(helperText.locator('.ids-helper-text__icon-wrapper > .ids-icon use')).toHaveAttribute('xlink:href', /#alert-error$/);

    await field.locator('input').fill('B');
    await expect(field.locator('input')).not.toHaveClass(/ids-input--error/);
    await expect(helperText).toHaveClass(/ids-helper-text--default/);
    await expect(helperText.locator('.ids-helper-text__content-wrapper')).toHaveText('Hint');
});

test('switches the toggle of a field', async ({ page }) => {
    await page.locator('.ids-toggle-field .ids-toggle__widget').click();
    await expect(page.locator('#active')).toBeChecked();
    expect(await takeEvents(page)).toHaveLength(2);
});

test('sends the values of a list of checkboxes', async ({ page }) => {
    await page.evaluate(() =>
        document.addEventListener('ids:checkboxes-list-field:change', (event) =>
            window.events.push(JSON.stringify((event as CustomEvent).detail)),
        ),
    );
    await page.locator('#i1').check();
    await page.locator('#i2').uncheck();

    expect((await takeEvents(page)).filter((event) => event.startsWith('['))).toEqual(['[["1","2"],"1","check"]', '[["1"],"2","uncheck"]']);
});

test('chooses a tile', async ({ page }) => {
    const tiles = page.locator('.ids-alt-radio__tile');

    await page.evaluate(() =>
        document.addEventListener('ids:alt-radio-list-field:change', (event) => window.events.push(`id ${(event as CustomEvent).detail}`)),
    );
    await expect(tiles.nth(0)).toHaveClass(/--checked/);

    await tiles.nth(1).click();
    await expect(page.locator('#r2')).toBeChecked();
    await expect(tiles.nth(0)).not.toHaveClass(/--checked/);
    await expect(tiles.nth(1)).toHaveClass(/--checked/);

    await page.keyboard.press('ArrowLeft');
    await expect(tiles.nth(0)).toHaveClass(/--checked/);
    expect((await takeEvents(page)).filter((event) => event.startsWith('id '))).toEqual(['id r2', 'id r1']);
});

test('changes a badge', async ({ page }) => {
    const badge = page.locator('#badge');
    const setValue = (value: number): Promise<void> =>
        badge.evaluate((element: HTMLElement, newValue) => {
            const { Badge, getInstance, hasInstance } = window.api;
            const instance = hasInstance(element) ? getInstance<InstanceType<typeof Badge>>(element) : new Badge(element);

            instance.setValue(newValue);
        }, value);

    await setValue(12);
    await expect(badge).toHaveText('12');
    await expect(badge).toHaveClass(/ids-badge--stretched/);
    await setValue(100);
    await expect(badge).toHaveText('99+');
    await setValue(3);
    await expect(badge).not.toHaveClass(/ids-badge--stretched/);
});

test('chooses an item in a chip dropdown', async ({ page }) => {
    const dropdown = page.locator('#chip-dropdown');

    await dropdown.locator('.ids-dropdown__widget').click();
    await expect(dropdown.locator('.ids-dropdown__item').first()).toBeFocused();
    await dropdown.locator('.ids-dropdown__item').nth(1).click();
    await expect(dropdown.locator('.ids-dropdown__selection-info-items')).toHaveText('Two');
    expect(await getSelectedValues(dropdown)).toEqual(['2']);
});

test('chooses and clears filters', async ({ page }) => {
    const dropdown = page.locator('#filter');
    const trigger = dropdown.locator('.ids-dropdown__trigger');
    const panel = dropdown.locator('.ids-dropdown__items-container');
    const items = dropdown.locator('.ids-dropdown__items .ids-dropdown__item');

    await trigger.focus();
    await page.keyboard.press('Enter');
    await expect(panel).toBeVisible();
    await expect(dropdown).toHaveClass(/ids-dropdown--open/);
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    expect(await panel.evaluate((element) => element.getBoundingClientRect().width)).toBeCloseTo(200, 0);

    await items.first().click();
    await expect(trigger.locator('.ids-dropdown__trigger-label')).toHaveText('Filter:');
    await expect(trigger.locator('.ids-dropdown__value')).toHaveText('One');
    await items.nth(1).click();
    await expect(trigger.locator('.ids-dropdown__trigger-label')).toHaveText('Filter');
    await expect(trigger.locator('.ids-dropdown__counter')).toHaveText('2');
    expect(await getSelectedValues(dropdown)).toEqual(['1', '2']);

    await dropdown.locator('.ids-dropdown__clear-btn').click();
    await expect(panel).toBeVisible();
    await expect(dropdown).not.toHaveClass(/ids-dropdown--selected/);
    await expect(dropdown.locator('.ids-dropdown__clear-btn')).toBeDisabled();
    expect(await getSelectedValues(dropdown)).toEqual([]);
    expect(await takeEvents(page)).toEqual(['change', 'change', 'change']);

    await page.keyboard.press('Escape');
    await expect(panel).toBeHidden();
    await expect(dropdown).not.toHaveClass(/ids-dropdown--open/);
    await expect(trigger).toBeFocused();
});

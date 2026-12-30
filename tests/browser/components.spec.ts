/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { expect, test } from '@playwright/test';

import { openPage, takeEvents } from './support';

test('removes alerts and chips unless a listener cancels it', async ({ page }) => {
    await openPage(page, 'components');
    await page.evaluate(() => {
        const cancel = (event: Event): void => event.preventDefault();

        document.querySelector('#alert')!.addEventListener('ids:alert:dismiss:before', cancel, { once: true });
        document.querySelector('#chip')!.addEventListener('ids:chip:delete:before', cancel, { once: true });
        new window.api.Chip(document.querySelector<HTMLElement>('#chip')!).init();
        // A click that closes something must not reach the elements around it
        document.body.addEventListener('click', () => document.body.classList.add('is-clicked'));
    });

    const alert = page.locator('#alert');
    const chip = page.locator('#chip');

    await alert.locator('button').click();
    await chip.locator('button').click();
    await expect(alert).toBeVisible();
    await expect(chip).toBeVisible();
    expect(await takeEvents(page)).toEqual(['ids:alert:dismiss:before', 'ids:chip:delete:before']);

    await alert.locator('button').click();
    await chip.press('Delete');
    await expect(alert).toHaveCount(0);
    await expect(chip).toHaveCount(0);
    expect(await takeEvents(page)).toEqual(['ids:alert:dismiss:before', 'ids:alert:dismiss:after', 'ids:chip:delete:before']);
    await expect(page.locator('body')).not.toHaveClass(/is-clicked/);
});

for (const reducedMotion of ['no-preference', 'reduce'] as const) {
    test(`opens and closes an accordion, motion: ${reducedMotion}`, async ({ page }) => {
        await page.emulateMedia({ reducedMotion });
        await openPage(page, 'components');

        const accordion = page.locator('#accordion');
        const expander = accordion.locator('.ids-expander');
        const content = accordion.locator('.ids-accordion__content');

        await expander.click();
        await expect(accordion).toHaveClass('ids-accordion ids-accordion--is-expanded');
        await expect(content).toHaveCSS('height', '100px');
        await expect(content).toHaveAttribute('style', '');
        await expect(expander).toHaveAttribute('aria-expanded', 'true');
        await expect(expander).toHaveText('Close');

        await expander.click();
        await expect(accordion).toHaveClass('ids-accordion');
        await expect(content).toBeHidden();
        await expect(expander).toHaveAttribute('aria-expanded', 'false');
        await expect(expander).toHaveText('Open');
    });
}

test('animates an accordion, also when it changes its mind', async ({ page }) => {
    await openPage(page, 'components');

    const heights = await page.evaluate(async () => {
        const accordion = document.querySelector<HTMLElement>('#accordion')!;
        const content = accordion.querySelector<HTMLElement>('.ids-accordion__content')!;
        const wait = (time: number): Promise<void> => new Promise((resolve) => setTimeout(resolve, time));
        const expander = accordion.querySelector<HTMLElement>('.ids-expander')!;

        expander.click();
        const start = content.offsetHeight;
        await wait(100);
        const middle = content.offsetHeight;
        expander.click();
        await wait(400);

        return { start, middle, end: content.offsetHeight, className: accordion.className };
    });

    expect(heights.start).toBeLessThan(50);
    expect(heights.middle).toBeGreaterThan(0);
    expect(heights.middle).toBeLessThan(100);
    expect(heights).toMatchObject({ end: 0, className: 'ids-accordion' });
});

test('finishes an accordion inside a hidden element', async ({ page }) => {
    await openPage(page, 'components');
    await page.locator('#form').evaluate((form: HTMLElement) => {
        form.hidden = true;
        form.querySelector<HTMLElement>('.ids-expander')!.click();
    });

    await expect(page.locator('#accordion')).toHaveClass('ids-accordion ids-accordion--is-expanded');
});

test('switches a toggle with one checkbox', async ({ page }) => {
    await openPage(page, 'components');

    const toggle = page.locator('.toggle-checkbox');
    const label = toggle.locator('.ids-toggle__label');

    await toggle.locator('.ids-toggle__widget').click();
    await expect(toggle.locator('input')).toBeChecked();
    await expect(toggle).toHaveClass(/ids-toggle--checked/);
    await expect(toggle).toHaveClass(/ids-toggle--focused/);
    await expect(label).toHaveText('Yes');

    await page.keyboard.press('Space');
    await expect(toggle.locator('input')).not.toBeChecked();
    await expect(label).toHaveText('No');

    await label.click();
    await expect(toggle.locator('input')).toBeChecked();
    await expect(label).toHaveText('Yes');
    expect(await takeEvents(page)).toEqual(Array(3).fill(['ids:toggle-button-input:change', 'change']).flat());
});

test('switches a toggle with two radio inputs', async ({ page }) => {
    await openPage(page, 'components');

    const toggle = page.locator('.toggle-radio');
    const widget = toggle.locator('.ids-toggle__widget');

    await page.evaluate(() =>
        document.addEventListener('ids:toggle-button-input:change', (event) => window.events.push(String((event as CustomEvent).detail))),
    );

    await widget.click();
    await expect(toggle.locator('input[value="0"]')).toBeChecked();
    await expect(toggle).not.toHaveClass(/ids-toggle--checked/);
    await expect(toggle.locator('.ids-toggle__label')).toHaveText('No');

    await widget.click();
    await expect(toggle.locator('input[value="1"]')).toBeChecked();
    await expect(toggle).toHaveClass(/ids-toggle--checked/);
    await expect(toggle.locator('.ids-toggle__label')).toHaveText('Yes');

    expect((await takeEvents(page)).filter((event) => /true|false/.test(event))).toEqual(['false', 'true']);
});

test('refuses a toggle with other inputs', async ({ page }) => {
    await openPage(page, 'components', ['api']);

    const message = await page.locator('.toggle-radio').evaluate((toggle: HTMLElement) => {
        toggle.querySelector('input')!.type = 'checkbox';

        try {
            new window.api.ToggleButtonInput(toggle);
        } catch (error) {
            return String(error);
        }

        return '';
    });

    expect(message).toContain('A toggle needs one checkbox, or two radio inputs of the same name.');
});

test('clears a text field and sends the form', async ({ page }) => {
    await openPage(page, 'components');

    const input = page.locator('#text input');
    const clearButton = page.locator('#text .ids-clear-btn');

    const space = await input.evaluate((element) => parseFloat(getComputedStyle(element).paddingRight));
    expect(space).toBe(await page.locator('#text .ids-input-text__actions').evaluate((element: HTMLElement) => element.offsetWidth));
    expect(space).toBeGreaterThan(10);

    await page.evaluate(() => {
        document.addEventListener('submit', (event) => {
            event.preventDefault();
            window.events.push('submit');
        });
    });
    await clearButton.click();
    await expect(input).toHaveValue('');
    await expect(input).toBeFocused();
    await expect(clearButton).toBeHidden();
    expect(await takeEvents(page)).toEqual(['submit']);
});

test('changes the value and the error state of a text field', async ({ page }) => {
    await openPage(page, 'components');

    const inputEvents = await page.evaluate(() => {
        const field = window.api.getInstance<InstanceType<typeof window.api.InputTextInput>>(document.querySelector('#text > *')!);
        let count = 0;

        document.addEventListener('input', () => (count += 1));
        field.changeValue('New');
        field.changeValue('New');
        field.setError(true);

        return count;
    });

    expect(inputEvents).toBe(1);
    await expect(page.locator('#text input')).toHaveValue('New');
    await expect(page.locator('#text input')).toHaveClass(/ids-input--error/);
});

test('shows and hides a password', async ({ page }) => {
    await openPage(page, 'components');

    const input = page.locator('#password input');
    const button = page.locator('#password .ids-input-text__password-toggler');

    await button.click();
    await expect(input).toHaveAttribute('type', 'text');
    await expect(button.locator('.ids-input-text__password-icon--show')).toBeHidden();
    await button.click();
    await expect(input).toHaveAttribute('type', 'password');
    await expect(button.locator('.ids-input-text__password-icon--hide')).toBeHidden();
});

test('selects tabs with mouse and keyboard', async ({ page }) => {
    await openPage(page, 'components');

    const [first, second, disabled, last] = ['#tab-1', '#tab-2', '#tab-3', '#tab-4'].map((id) => page.locator(id));

    await second!.click();
    await expect(second!).toHaveAttribute('aria-selected', 'true');
    await expect(second!).toHaveAttribute('tabindex', '0');
    await expect(second!).toHaveClass(/ids-tabs__tab--selected/);
    await expect(first!).toHaveAttribute('aria-selected', 'false');
    await expect(first!).toHaveAttribute('tabindex', '-1');
    await expect(page.locator('#panel-1')).toBeHidden();
    await expect(page.locator('#panel-2')).toBeVisible();
    await expect(page.locator('#inner-tab')).toHaveAttribute('aria-selected', 'true');
    await expect(page).not.toHaveURL(/#/);
    expect(await takeEvents(page)).toEqual(['ids:tabs:change:before', 'ids:tabs:change:after']);

    await disabled!.dispatchEvent('click');
    await expect(second!).toHaveAttribute('aria-selected', 'true');

    await second!.press('ArrowRight');
    await expect(last!).toBeFocused();
    await expect(page.locator('#panel-4')).toBeVisible();
    await last!.press('ArrowRight');
    await expect(first!).toHaveAttribute('aria-selected', 'true');
    await first!.press('ArrowLeft');
    await expect(last!).toHaveAttribute('aria-selected', 'true');
    await last!.press('Home');
    await expect(first!).toHaveAttribute('aria-selected', 'true');
    await first!.press('End');
    await expect(last!).toHaveAttribute('aria-selected', 'true');

    await page.locator('#tabs').evaluate((tabs) => tabs.addEventListener('ids:tabs:change:before', (event) => event.preventDefault()));
    await first!.click();
    await expect(last!).toHaveAttribute('aria-selected', 'true');
    await expect(page.locator('#panel-4')).toBeVisible();
});

test('sets a checkbox to indeterminate', async ({ page }) => {
    await openPage(page, 'components');

    const checkbox = page.locator('#checkbox');

    await checkbox.evaluate((element) => {
        (window.api.getInstance(element) as unknown as { setIndeterminate(isIndeterminate: boolean): void }).setIndeterminate(true);
    });
    await expect(checkbox).toHaveClass(/ids-input--indeterminate/);
    await expect(checkbox).not.toBeChecked();
    expect(await takeEvents(page)).toEqual(['change']);

    await checkbox.click();
    await expect(checkbox).toBeChecked();
    await expect(checkbox).not.toHaveClass(/ids-input--indeterminate/);
});

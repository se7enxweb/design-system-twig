/**
 * @copyright Copyright (C) 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { expect, test } from '@playwright/test';

import { loadScript, openPage, takeEvents } from './support';

test('starts each element once, whatever is loaded in whatever order', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', ({ message }) => errors.push(message));
    page.on('console', (message) => errors.push(message.text()));

    await openPage(page, 'components', ['expander', 'init', 'accordion', 'init', 'api']);

    for (const id of ['accordion', 'alert', 'checkbox', 'radio', 'tabs']) {
        await expect(page.locator(`#${id}`)).toHaveAttribute('data-ids-initialized', 'true');
    }

    await expect(page.locator('#chip')).not.toHaveAttribute('data-ids-initialized');
    await expect(page.locator('.toggle-checkbox input')).not.toHaveAttribute('data-ids-initialized');

    await page.locator('.toggle-checkbox .ids-toggle__widget').click();
    await page.locator('#accordion .ids-expander').click();

    await expect(page.locator('.toggle-checkbox input')).toBeChecked();
    await expect(page.locator('#accordion')).toHaveClass(/ids-accordion--is-expanded/);
    expect(await takeEvents(page)).toEqual(['change', 'ids:toggle-button-input:change']);
    expect(errors).toEqual([]);
});

test('starts added elements', async ({ page }) => {
    await openPage(page, 'components');

    const started = await page.evaluate(() => {
        const add = (attributes: string): HTMLElement => {
            const holder = document.createElement('div');
            holder.innerHTML = `<div class="ids-alert" ${attributes}></div>`;
            document.body.append(holder);

            return holder.firstElementChild as HTMLElement;
        };
        const elements = [add('data-ids-twig'), add('data-ids-twig data-ids-custom-init'), add(''), add('data-ids-twig')];
        const getStarted = (): boolean[] => elements.map((element) => window.api.hasInstance(element));
        const send = (target: EventTarget, detail?: object): void => {
            target.dispatchEvent(new CustomEvent('ids:components:added', { bubbles: true, detail }));
        };

        send(document, { container: elements[0] });
        const afterContainer = getStarted();
        elements[1]?.parentElement && send(elements[1].parentElement);
        elements[2]?.parentElement && send(elements[2].parentElement);
        const afterTarget = getStarted();
        send(document);

        return [afterContainer, afterTarget, getStarted()];
    });

    expect(started).toEqual([
        [true, false, false, false],
        [true, false, false, false],
        [true, false, false, true],
    ]);
});

test('logs a broken element and starts the others', async ({ page }) => {
    const logs: string[] = [];
    page.on('console', (message) => logs.push(message.text()));

    await openPage(page, 'dropdowns', ['api']);
    await page.locator('#single .ids-dropdown__items').evaluate((list) => list.remove());
    await loadScript(page, 'init');

    expect(logs).toHaveLength(1);
    expect(logs[0]).toContain('There is no element ".ids-dropdown__items"');
    await expect(page.locator('#single .ids-dropdown')).not.toHaveAttribute('data-ids-initialized');
    await expect(page.locator('#multi .ids-dropdown')).toHaveAttribute('data-ids-initialized', 'true');
});

test('keeps one instance for each element', async ({ page }) => {
    await openPage(page, 'components');

    const result = await page.evaluate(() => {
        const { Alert, ToggleButtonInput, clearInstance, getInstance, hasInstance, setInstance } = window.api;
        const alert = document.querySelector('#alert') as HTMLElement & Record<string, unknown>;
        const toggle = document.querySelector<HTMLElement>('.toggle-checkbox')!;
        const throws = (callback: () => unknown): boolean => {
            try {
                callback();

                return false;
            } catch {
                return true;
            }
        };
        const isShared = alert['idsInstance'] === alert['ibexaInstance'] && alert['idsInstance'] === getInstance(alert);
        const isDoubleRefused = throws(() => new Alert(alert)) && throws(() => setInstance(alert, {}));

        clearInstance(alert);
        const isCleared = !hasInstance(alert) && !('ibexaInstance' in alert) && !('idsInstance' in alert) && throws(() => getInstance(alert));

        new Alert(alert).init();
        clearInstance(toggle);
        new ToggleButtonInput(toggle).init();
        toggle.querySelector<HTMLElement>('.ids-toggle__widget')!.click();

        return { isShared, isDoubleRefused, isCleared, isChecked: toggle.querySelector('input')!.checked };
    });

    expect(result).toEqual({ isShared: true, isDoubleRefused: true, isCleared: true, isChecked: true });

    await page.locator('#alert .ids-alert__close-btn').click();
    await expect(page.locator('#alert')).toHaveCount(0);
});

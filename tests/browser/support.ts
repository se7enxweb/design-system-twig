/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import path from 'node:path';

import type { Locator, Page } from '@playwright/test';

import type { Api } from './api';

declare global {
    interface Window {
        api: Api;
        events: string[];
    }
}

type Script = 'accordion' | 'api' | 'expander' | 'init';

const getPath = (name: string): string => path.resolve('var/browser', name);

export const loadScript = async (page: Page, name: Script): Promise<void> => {
    await page.addScriptTag({ path: getPath(`${name}.js`) });
};

/** Opens a page. "window.events" gets the name of every event of a component and of every "change". */
export const openPage = async (page: Page, name: string, scripts: Script[] = ['api', 'init']): Promise<void> => {
    await page.goto(`file://${getPath(`${name}.html`)}`);
    await page.evaluate(() => {
        const dispatchEvent = EventTarget.prototype.dispatchEvent;

        window.events = [];
        document.addEventListener('change', () => window.events.push('change'));
        EventTarget.prototype.dispatchEvent = function (event: Event): boolean {
            if (event.type.startsWith('ids:') && event.type !== 'ids:component:initialized') {
                window.events.push(event.type);
            }

            return dispatchEvent.call(this, event);
        };
    });

    for (const script of scripts) {
        await loadScript(page, script);
    }
};

/** Collects the errors and the console messages of the page, but not those about icons, which a page from a file cannot load. */
export const collectMessages = (page: Page): string[] => {
    const messages: string[] = [];

    page.on('pageerror', ({ message }) => messages.push(message));
    page.on('console', (message) => {
        if (!message.text().startsWith('Unsafe attempt to load URL')) {
            messages.push(message.text());
        }
    });

    return messages;
};

/** Gives the events since the last call. */
export const takeEvents = (page: Page): Promise<string[]> => page.evaluate(() => window.events.splice(0));

export const getSelectedValues = (dropdown: Locator): Promise<string[]> =>
    dropdown.locator('.ids-dropdown__source select').evaluate((select: HTMLSelectElement) =>
        [...select.selectedOptions].map(({ value }) => value),
    );

/**
 * @copyright Copyright (C) 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

/** First part of the addresses, the name of the siteaccess of the administration interface. */
const ADMIN = `/${process.env['ADMIN_SITEACCESS'] ?? 'admin'}`;

const PAGES = {
    dashboard: '/dashboard',
    sections: '/section/list',
    languages: '/language/list',
    roles: '/role/list',
    policy: '/role/1/policy/create',
    'content-type-groups': '/contenttypegroup/list',
    'content-types': '/contenttypegroup/1/1',
    'content-type': '/contenttypegroup/1/contenttype/add',
    trash: '/trash/list',
    states: '/state/groups',
    links: '/url-management',
    bookmarks: '/bookmark/list',
    drafts: '/contentdraft/list',
    settings: '/user/settings/list',
    notifications: '/notifications/render/all',
    search: '/search?search%5Bquery%5D=a',
};

let page: Page;
let errors: string[] = [];

/** Runs again after a failed test, which ends the session of the browser. */
const signIn = async (): Promise<void> => {
    await page.goto(`${ADMIN}/login`);
    await page.locator('input[name="_username"]').fill('admin');
    await page.locator('input[name="_password"]').fill('publish');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(new RegExp(`${ADMIN}/dashboard`));
};

test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    page.on('pageerror', (error) => errors.push(error.stack ?? error.message));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`${message.text()} ${message.location().url}`);
        }
    });
    await signIn();
});

test.beforeEach(() => {
    errors = [];
});

const saveScreenshot = async (name: string): Promise<void> => {
    await page.screenshot({ path: `var/administration/screenshots/${name}.png` });
};

/** Every marked element has started, except those that another script starts. Gives the classes of the components. */
const checkComponents = async (): Promise<string[]> => {
    const result = await page.evaluate(() => {
        const marked = [...document.querySelectorAll('[data-ids-twig]:not([data-ids-custom-init])')];
        const classes = [...document.querySelectorAll('[class*="ids-"]')].flatMap((element) => [...element.classList]);

        return {
            waiting: marked.filter((element) => element.getAttribute('data-ids-initialized') !== 'true').map(({ outerHTML }) => outerHTML.slice(0, 200)),
            used: [...new Set(classes.filter((name) => /^ids-[a-z]+(-[a-z]+)*$/.test(name)))].sort(),
        };
    });

    expect(result.waiting).toEqual([]);

    return result.used;
};

/** Opens the first dropdown of the page and closes it again. */
const checkDropdown = async (name: string): Promise<void> => {
    const widget = page.locator('.ids-dropdown__widget:visible:not([aria-disabled="true"])').first();

    if (!(await widget.count())) {
        return;
    }

    const panel = page.locator('.ids-dropdown__items-container:visible');

    await widget.click();
    await expect(panel).toHaveCount(1);
    await expect(panel).toBeInViewport({ ratio: 1 });
    await saveScreenshot(`${name}-dropdown`);
    await page.keyboard.press('Escape');
    await expect(panel).toHaveCount(0);
};

/** The page is the wanted one and not the form to sign in, its components work, and no script has failed. */
const checkPage = async (name: string): Promise<void> => {
    await page.waitForLoadState('load');
    await saveScreenshot(name);
    await expect(page.locator('input[name="_password"]')).toHaveCount(0);

    const used = await checkComponents();
    console.log(`${name}: ${used.join(' ')}`);
    expect(used).toContain('ids-icon');

    await checkDropdown(name);
    expect(errors).toEqual([]);
};

test('login', async ({ browser }) => {
    const signedIn = page;

    page = await browser.newPage();
    await page.goto(`${ADMIN}/login`);
    await saveScreenshot('login');
    expect(await checkComponents()).toContain('ids-input-text');
    await page.close();
    page = signedIn;
});

test('content', async () => {
    await page.goto(`${ADMIN}/dashboard`);

    const address = await page.locator('a[href*="/view/content/"]').first().getAttribute('href');
    const response = await page.goto(address ?? '');
    const knownFault = process.env['CONTENT_PAGE_FAULT'];

    if (knownFault) {
        await expect(page.getByText(knownFault)).toBeVisible();

        return;
    }

    expect(response?.status()).toBe(200);
    await checkPage('content');
});

for (const [name, address] of Object.entries(PAGES)) {
    test(name, async () => {
        const response = await page.goto(`${ADMIN}${address}`);

        expect(response?.status()).toBe(200);
        await checkPage(name);
    });
}

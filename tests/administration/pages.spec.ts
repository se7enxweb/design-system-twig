/**
 * @copyright Copyright (C) 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

const PAGES = {
    dashboard: '/admin/dashboard',
    content: '/admin/view/content/52/full/1/2',
    sections: '/admin/section/list',
    languages: '/admin/language/list',
    roles: '/admin/role/list',
    policy: '/admin/role/1/policy/create',
    'content-type-groups': '/admin/contenttypegroup/list',
    'content-types': '/admin/contenttypegroup/1/1',
    'content-type': '/admin/contenttypegroup/1/contenttype/add',
    trash: '/admin/trash/list',
    states: '/admin/state/groups',
    links: '/admin/url-management',
    bookmarks: '/admin/bookmark/list',
    drafts: '/admin/contentdraft/list',
    settings: '/admin/user/settings/list',
    notifications: '/admin/notifications/render/all',
    search: '/admin/search?search%5Bquery%5D=a',
};

let page: Page;
let errors: string[] = [];

test.beforeAll(async ({ browser }) => {
    page = await browser.newPage();
    page.on('pageerror', (error) => errors.push(error.stack ?? error.message));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`${message.text()} ${message.location().url}`);
        }
    });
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

test('login', async () => {
    await page.goto('/admin/login');
    await saveScreenshot('login');
    expect(await checkComponents()).toContain('ids-input-text');

    await page.locator('input[name="_username"]').fill('admin');
    await page.locator('input[name="_password"]').fill('publish');
    await page.locator('button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin\/dashboard/);
    expect(errors).toEqual([]);
});

for (const [name, address] of Object.entries(PAGES)) {
    test(name, async () => {
        const response = await page.goto(address);
        await page.waitForLoadState('load');
        await saveScreenshot(name);
        expect(response?.status()).toBe(200);

        const used = await checkComponents();
        console.log(`${name}: ${used.join(' ')}`);
        expect(used).toContain('ids-icon');

        await checkDropdown(name);
        expect(errors).toEqual([]);
    });
}

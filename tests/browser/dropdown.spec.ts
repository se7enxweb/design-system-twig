/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

import { expect, test } from '@playwright/test';
import type { Locator, Page } from '@playwright/test';

import { getSelectedValues, openPage, takeEvents } from './support';

const getParts = (page: Page, id: string): Record<'dropdown' | 'items' | 'panel' | 'search' | 'widget', Locator> => {
    const dropdown = page.locator(`#${id}`);

    return {
        dropdown,
        items: dropdown.locator('.ids-dropdown__items .ids-dropdown__item'),
        panel: dropdown.locator('.ids-dropdown__items-container'),
        search: dropdown.locator('.ids-dropdown__search input'),
        widget: dropdown.locator('.ids-dropdown__widget'),
    };
};

test('chooses an item in a single dropdown', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, items, panel, widget } = getParts(page, 'single');

    await widget.click();
    await expect(panel).toBeVisible();
    await expect(widget).toHaveAttribute('aria-expanded', 'true');

    await items.filter({ hasText: 'Three' }).click();
    await expect(panel).toBeHidden();
    await expect(widget).toBeFocused();
    await expect(widget).toHaveAttribute('aria-expanded', 'false');
    await expect(widget).toHaveText('Three', { useInnerText: true });
    await expect(items.filter({ hasText: 'Three' })).toHaveAttribute('aria-pressed', 'true');
    await expect(dropdown.locator('.ids-dropdown__item--selected')).toHaveCount(1);
    expect(await getSelectedValues(dropdown)).toEqual(['3']);
    expect(await takeEvents(page)).toEqual(['change']);

    await widget.click();
    await items.filter({ hasText: 'Three' }).click();
    await expect(panel).toBeHidden();
    expect(await takeEvents(page)).toEqual([]);
});

test('shows the placeholder for an unknown value', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, items, widget } = getParts(page, 'unknown');

    expect(await getSelectedValues(dropdown)).toEqual([]);
    await expect(widget).toHaveText('Select an item', { useInnerText: true });

    await widget.click();
    await items.first().click();
    expect(await getSelectedValues(dropdown)).toEqual(['1']);
    await expect(widget).toHaveText('One', { useInnerText: true });
});

test('follows a change of the select element', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, widget } = getParts(page, 'single');

    await dropdown.locator('select').selectOption('1', { force: true });
    await expect(widget).toHaveText('One', { useInnerText: true });
});

test('chooses items in a multi dropdown and deletes a chip', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, items, panel, widget } = getParts(page, 'multi');

    await widget.click();
    await items.nth(3).click();
    await expect(panel).toBeVisible();
    expect(await getSelectedValues(dropdown)).toEqual(['b', 'd']);
    expect(await takeEvents(page)).toEqual(['change']);

    // The checkbox itself does the same as the rest of the item
    await items.nth(4).locator('input').click();
    await expect(items.nth(4).locator('input')).toBeChecked();
    expect(await getSelectedValues(dropdown)).toEqual(['b', 'd', 'e']);
    expect(await takeEvents(page)).toEqual(['change']);

    await page.keyboard.press('Escape');
    await widget.locator('.ids-chip[data-id="b"] .ids-chip__delete').click();
    await expect(panel).toBeHidden();
    await expect(widget).toBeFocused();
    await expect(items.nth(1).locator('input')).not.toBeChecked();
    await expect(widget.locator('.ids-chip[data-id]')).toHaveText(['Letter D', 'Letter E']);
    expect(await getSelectedValues(dropdown)).toEqual(['d', 'e']);
    expect((await takeEvents(page)).filter((name) => name === 'change')).toHaveLength(1);
});

test('counts the chips that do not fit', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, widget } = getParts(page, 'multi');
    const chips = widget.locator('.ids-overflow-list__items > [data-id]');
    const more = widget.locator('.ids-dropdown__selected-item--more');

    await dropdown.locator('.ids-dropdown').evaluate((element) => {
        const instance = window.api.getInstance<InstanceType<typeof window.api.DropdownMultiInput>>(element);

        instance.setValues(['a', 'c', 'd', 'e', 'f', 'g']);
    });

    for (const width of [600, 400, 250]) {
        await dropdown.evaluate((element, value) => (element.style.width = `${value}px`), width);
        await page.waitForTimeout(400);

        const visibleCount = await chips.filter({ visible: true }).count();
        const isFitting = await widget.locator('.ids-overflow-list__items').evaluate((list) => list.scrollWidth <= list.clientWidth);

        expect(isFitting).toBe(true);
        expect(visibleCount).toBeGreaterThan(0);
        expect(visibleCount).toBeLessThan(7);
        await expect(more).toHaveText(`+${7 - visibleCount}`);
    }

    await dropdown.evaluate((element) => (element.style.width = '80px'));
    await expect(widget.locator('.ids-overflow-list__items--shrink-first')).toHaveCount(1);
    await expect(more).toHaveText('+6');

    await dropdown.evaluate((element) => (element.style.width = '990px'));
    await expect(more).toBeHidden();
    await expect(chips.filter({ visible: true })).toHaveCount(7);
});

test('works with the keyboard alone', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, items, panel, search, widget } = getParts(page, 'groups');

    await widget.focus();
    await page.keyboard.press('Enter');
    await expect(search).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(items.first()).toBeFocused();
    await page.keyboard.press('ArrowUp');
    await expect(search).toBeFocused();

    await page.keyboard.type('LEM');
    await expect(items.filter({ visible: true })).toHaveText(['Lemon']);
    await expect(dropdown.locator('.ids-dropdown__group').filter({ visible: true })).toHaveCount(2);
    await page.keyboard.type('x');
    await expect(dropdown.locator('.ids-dropdown__no-results')).toBeVisible();
    await page.keyboard.press('Enter');
    await expect(page).not.toHaveURL(/\?/);
    await page.keyboard.press('Backspace');
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Space');
    await expect(panel).toBeHidden();
    await expect(widget).toBeFocused();
    await expect(widget).toHaveText('Lemon', { useInnerText: true });
    expect(await getSelectedValues(dropdown)).toEqual(['lemon']);
    expect(await takeEvents(page)).toEqual(['change']);

    await page.keyboard.press('Space');
    await expect(search).toHaveValue('');
    await expect(items.filter({ visible: true })).toHaveCount(4);
    await page.keyboard.press('Escape');
    await expect(panel).toBeHidden();
    await expect(widget).toBeFocused();
});

test('closes when the user goes somewhere else', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { panel, widget } = getParts(page, 'single');
    const other = getParts(page, 'multi');

    await widget.click();
    await other.widget.click();
    await expect(panel).toBeHidden();
    await expect(other.panel).toBeVisible();

    await page.evaluate(() => window.dispatchEvent(new Event('blur')));
    await expect(other.panel).toBeHidden();
});

test('does not open while it is disabled', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, panel, widget } = getParts(page, 'disabled');

    await widget.click({ force: true });
    await expect(panel).toBeHidden();

    await dropdown.locator('select').evaluate((select: HTMLSelectElement) => (select.disabled = false));
    await expect(widget).toHaveAttribute('aria-disabled', 'false');
    await widget.click();
    await expect(panel).toBeVisible();
});

test('opens to the side with more space', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, items, panel, widget } = getParts(page, 'multi');
    const getBoxes = async (): Promise<{ panelBox: DOMRect; widgetBox: DOMRect }> => ({
        panelBox: await panel.evaluate((element) => element.getBoundingClientRect().toJSON() as DOMRect),
        widgetBox: await widget.evaluate((element) => element.getBoundingClientRect().toJSON() as DOMRect),
    });

    await widget.click();
    const below = await getBoxes();
    expect(below.panelBox.top - below.widgetBox.bottom).toBeCloseTo(4, 0);
    expect(below.panelBox.left).toBeCloseTo(below.widgetBox.left, 0);
    expect(below.panelBox.width).toBeCloseTo(600, 0);
    await page.keyboard.press('Escape');

    await page.setViewportSize({ width: 1000, height: 220 });
    await dropdown.evaluate((element) => {
        element.style.position = 'fixed';
        element.style.bottom = '10px';
    });
    await widget.click();
    const above = await getBoxes();
    expect(above.widgetBox.top - above.panelBox.bottom).toBeCloseTo(4, 0);
    expect(above.panelBox.top).toBeGreaterThanOrEqual(0);
    expect(await dropdown.locator('.ids-dropdown__items').evaluate((list) => list.scrollHeight > list.clientHeight)).toBe(true);

    await items.last().click();
    expect(await getSelectedValues(dropdown)).toEqual(['b', 'l']);
});

test('gives scripts control over a single dropdown', async ({ page }) => {
    await openPage(page, 'dropdowns');

    const result = await page.evaluate(() => {
        const instance = window.api.getInstance<InstanceType<typeof window.api.DropdownSingleInput>>(
            document.querySelector('#single .ids-dropdown')!,
        );
        const getState = (): (string | undefined)[] => [
            instance.getSelectedItems()[0]?.value,
            instance.getContainer().querySelector('.ids-dropdown__selection-info-items')!.textContent!,
            String(window.events.splice(0).length),
        ];
        const states = [getState()];
        const run = (action: () => void): void => {
            action();
            states.push(getState());
        };

        run(() => instance.setValue(3));
        run(() => instance.setValue('unknown'));
        run(() => instance.selectOption('2'));
        run(() => instance.clearCurrentSelection());
        run(() => instance.setItems([{ label: 'Group', items: [{ id: 5, label: 'Five <i>' }, { label: 'Inner', items: [{ id: 1, label: 'New one' }] }] }]));
        run(() => instance.setItems([{ id: 7, label: 'Seven' }]));

        return { canSelectOnlyOne: instance.canSelectOnlyOne, item: instance.getItemById(7), states };
    });

    expect(result).toEqual({
        canSelectOnlyOne: true,
        item: { id: '7', label: 'Seven' },
        states: [
            ['2', 'Two <b>', '0'],
            ['3', 'Three', '0'],
            ['3', 'Three', '0'],
            ['2', 'Two <b>', '1'],
            ['1', 'One', '1'],
            ['1', 'New one', '0'],
            ['7', 'Seven', '0'],
        ],
    });
});

test('builds groups for new items', async ({ page }) => {
    await openPage(page, 'dropdowns');
    const { dropdown, search, widget } = getParts(page, 'groups');
    const getLists = (): Promise<string[]> =>
        dropdown.evaluate((element) => ['select', '.ids-dropdown__items'].map((selector) => element.querySelector(selector)!.innerHTML.replace(/\s+/g, ' ')));

    await dropdown.locator('.ids-dropdown').evaluate((element) => {
        window.api.getInstance<InstanceType<typeof window.api.DropdownSingleInput>>(element).setItems([
            { id: '', label: 'None' },
            {
                label: 'Fruit',
                items: [
                    { id: 'apple', label: 'Apple' },
                    { label: 'Citrus', items: [{ id: 'lemon', label: 'Lemon' }] },
                ],
            },
            { label: '<Trees>', items: [{ id: 'oak', label: 'Oak' }] },
        ]);
    });

    const [source, list] = await getLists();
    expect(source).toContain('<optgroup label="Fruit"><option value="apple">Apple</option><option value="lemon">Lemon</option></optgroup>');
    expect(new Set(list!.match(/ id="ids-dropdown-[0-9a-f]{8}-group-[0-9-]+"/g)).size).toBe(3);
    await widget.click();
    await expect(search).toBeVisible();
    await expect(dropdown.locator('.ids-dropdown__group-label')).toHaveText(['Fruit', 'Citrus', '<Trees>']);
});

test('switches the items of a multi dropdown', async ({ page }) => {
    await openPage(page, 'dropdowns');

    const states = await page.evaluate(() => {
        const instance = window.api.getInstance<InstanceType<typeof window.api.DropdownMultiInput>>(
            document.querySelector('#multi .ids-dropdown')!,
        );
        const getState = (): string => `${instance.getSelectedItems().map(({ value }) => value).join('')} ${window.events.splice(0).length}`;
        const actions = [
            () => instance.setValue('c'),
            () => instance.setValue('b'),
            () => instance.setValues(['a', 'c']),
            () => instance.setItems([{ id: 'a', label: 'New A' }, { id: 'z', label: 'Z' }]),
            () => instance.clearCurrentSelection(),
        ];

        return [String(instance.canSelectOnlyOne), ...actions.map((action) => (action(), getState()))];
    });

    expect(states).toEqual(['false', 'bc 0', 'c 0', 'a 0', 'a 0', ' 1']);
});

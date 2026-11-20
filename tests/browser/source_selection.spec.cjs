const {test, expect} = require('@playwright/test');
const path = require('node:path');

test('bulk choice is scoped, keyboard accessible and reflects saved and partial selections', async ({page}) => {
    const group = (id, saved) => `
        <div data-aicoach-selection-group id="${id}">
            <div class="form-check" hidden>
                <input type="checkbox" id="all-${id}" class="form-check-input" data-aicoach-select-all>
                <label for="all-${id}">All</label>
            </div>
            <input type="checkbox" name="sources[${id}1]" ${saved ? 'checked' : ''}>
            <input type="checkbox" name="sources[${id}2]">
            <input type="checkbox" name="sources[${id}3]" disabled>
        </div>`;
    await page.setContent(`<main id="aicoach-preparation"><form>
        ${group('record1', true)}${group('record2', false)}${group('folder', false)}${group('glossary', false)}${group('lesson', false)}
        </form></main>`);
    await page.addScriptTag({path: path.join(__dirname, '../../prepare.js')});
    for (const id of ['record1', 'record2', 'folder', 'glossary', 'lesson']) {
        const box = page.locator('#' + id);
        const toggle = box.getByRole('checkbox', {name: 'All'});
        const items = box.locator('input[name]:enabled');
        await expect(toggle).toHaveJSProperty('indeterminate', id === 'record1');
        await toggle.focus();
        await page.keyboard.press('Space');
        await expect(toggle).toBeChecked();
        await expect(items.nth(0)).toBeChecked();
        await expect(items.nth(1)).toBeChecked();
        await expect(box.locator(':disabled')).not.toBeChecked();
        await expect(page.locator('[data-aicoach-select-all]:checked')).toHaveCount(1);
        await items.nth(0).uncheck();
        await expect(toggle).toHaveJSProperty('indeterminate', true);
        await toggle.click();
        await toggle.click();
        await expect(items.nth(0)).not.toBeChecked();
        await expect(items.nth(1)).not.toBeChecked();
    }
});

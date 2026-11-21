const {test, expect} = require('@playwright/test');
const path = require('node:path');

test('bulk choice is scoped, keyboard accessible and reflects saved and partial selections', async ({page}) => {
    const group = (id, saved) => `
        <div data-aicoach-selection-group id="${id}">
            <div class="form-check" hidden>
                <input type="checkbox" id="all-${id}" class="form-check-input" data-aicoach-select-all>
                <label for="all-${id}">Tout sélectionner</label>
            </div>
            <input type="checkbox" name="sources[${id}1]" ${saved ? 'checked' : ''}>
            <input type="checkbox" name="sources[${id}2]">
            <input type="checkbox" name="sources[${id}3]" disabled>
        </div>`;
    const ids = ['record1', 'record2', 'folder', 'glossary', 'lesson', 'wiki1', 'wiki2'];
    await page.setContent(`<main id="aicoach-preparation"><form>
        ${ids.map(id => group(id, id === 'record1')).join('')}
        </form></main>`);
    await page.addScriptTag({path: path.join(__dirname, '../../prepare.js')});
    for (const id of ids) {
        const box = page.locator('#' + id);
        const toggle = box.getByRole('checkbox', {name: 'Tout sélectionner', exact: true});
        const items = box.locator('input[name]:enabled');
        await expect(toggle).toHaveJSProperty('indeterminate', id === 'record1');
        await toggle.focus();
        await page.keyboard.press('Space');
        await expect(toggle).toBeChecked();
        await expect(items.nth(0)).toBeChecked();
        await expect(items.nth(1)).toBeChecked();
        await expect(box.locator(':disabled')).not.toBeChecked();
        await expect(page.locator('input[name]:checked')).toHaveCount(2);
        await expect(page.locator('[data-aicoach-select-all]:checked')).toHaveCount(1);
        await items.nth(0).uncheck();
        await expect(toggle).toHaveJSProperty('indeterminate', true);
        await toggle.click();
        await toggle.click();
        await expect(items.nth(0)).not.toBeChecked();
        await expect(items.nth(1)).not.toBeChecked();
    }
});

test('database master selects all fifty fields across collapsed records in that activity', async ({page}) => {
    const group = (id, contents) =>
        '<div data-aicoach-selection-group id="' + id + '"><div hidden>' +
        '<input type="checkbox" data-aicoach-select-all id="all-' + id + '">' +
        '<label for="all-' + id + '">Tout sélectionner</label></div>' + contents + '</div>';
    const database = (id, count) => {
        const records = Array.from({length: count}, (_, record) => {
            const key = id + '-' + record;
            const fields = Array.from({length: 5}, (_, field) =>
                '<input type="checkbox" name="sources[' + key + '-' + field + ']"' +
                (id === 'db' && record === 0 && field === 0 ? ' checked' : '') + '>');
            return '<details><summary>Fiche ' + (record + 1) + '</summary>' +
                group(key, fields.join('')) + '</details>';
        });
        return group(id, records.join(''));
    };
    await page.setContent('<main id="aicoach-preparation"><form>' + database('db', 10) +
        database('other', 1) + '</form></main>');
    await page.addScriptTag({path: path.join(__dirname, '../../prepare.js')});
    const db = page.locator('#db');
    const master = db.locator('#all-db');
    const records = db.locator('details');
    const first = records.first();
    await expect(master).toHaveJSProperty('indeterminate', true);
    await expect(first.locator('[data-aicoach-select-all]')).toHaveJSProperty('indeterminate', true);
    await master.focus();
    await page.keyboard.press('Space');
    await expect(db.locator('input[name]:checked')).toHaveCount(50);
    await expect(db.locator('details [data-aicoach-select-all]:checked')).toHaveCount(10);
    await expect(db.locator('details[open]')).toHaveCount(0);
    await expect(page.locator('#other :checked')).toHaveCount(0);
    await expect(master).toBeChecked();
    expect(await page.locator('form').evaluate(form => Array.from(new FormData(form).keys()))).toHaveLength(50);
    await first.locator('summary').click();
    await first.locator('input[name]').first().uncheck();
    const recordToggle = first.getByRole('checkbox', {name: 'Tout sélectionner', exact: true});
    await expect(recordToggle).toHaveJSProperty('indeterminate', true);
    await expect(master).toHaveJSProperty('indeterminate', true);
    await expect(records.nth(1).locator('[data-aicoach-select-all]')).toBeChecked();
    await recordToggle.click();
    await expect(master).toBeChecked();
    await recordToggle.click();
    await expect(db.locator('input[name]:checked')).toHaveCount(45);
    await expect(master).toHaveJSProperty('indeterminate', true);
    await master.click();
    await master.click();
    await expect(db.locator(':checked')).toHaveCount(0);
    await expect(master).toHaveJSProperty('indeterminate', false);
    await expect(page.locator('#other :checked')).toHaveCount(0);
});

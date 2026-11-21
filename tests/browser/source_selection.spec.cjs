const {test, expect} = require('@playwright/test');
const path = require('node:path');

function group(id, title, contents) {
    return `<div class="aicoach-selection-group" data-aicoach-selection-group role="group" aria-labelledby="${id}-title">
        <label class="aicoach-bulk-check" hidden>
            <input type="checkbox" data-aicoach-select-all aria-labelledby="${id}-action ${id}-title">
            <span id="${id}-action" class="accesshide">Tout sélectionner</span>
        </label>
        <details id="${id}" class="aicoach-source-group"><summary id="${id}-title">
            <span class="aicoach-source-label">${title}</span></summary>
            <div class="aicoach-source-children">${contents}</div>
        </details></div>`;
}

async function render(page, rows) {
    await page.setContent('<main id="aicoach-preparation"><form class="aicoach-source-tree">' + rows + '</form></main>');
    await page.addStyleTag({path: path.join(__dirname, '../../styles.css')});
    // The Boost theme supplies the accesshide utility in Moodle.
    await page.addStyleTag({content: '.accesshide {position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%);}'});
    await page.addScriptTag({path: path.join(__dirname, '../../prepare.js')});
}

test('collapsed rows show saved selections and keep bulk selection independent from disclosure', async ({page}) => {
    const names = ['Forum', 'H5P', 'Dossier', 'Glossaire', 'Leçon', 'Wiki'];
    const rows = names.map((name, i) => group('g' + i, name,
        `<input type="checkbox" name="sources[${i}a]" ${i < 2 ? 'checked' : ''}>
         <input type="checkbox" name="sources[${i}b]" ${i === 1 ? 'checked' : ''}>
         <input type="checkbox" name="sources[${i}c]" disabled>`));
    await render(page, rows.join(''));
    for (const [i, name] of names.entries()) {
        const details = page.locator('#g' + i);
        const toggle = page.getByRole('checkbox', {name: 'Tout sélectionner ' + name, exact: true});
        await expect(toggle).toBeVisible();
        await expect(toggle).toHaveJSProperty('checked', i === 1);
        await expect(toggle).toHaveJSProperty('indeterminate', i === 0);
        await expect(details).toHaveJSProperty('open', false);
    }
    const forum = page.locator('#g0');
    const summary = forum.locator('summary');
    const toggle = page.getByRole('checkbox', {name: 'Tout sélectionner Forum', exact: true});
    await toggle.focus();
    await page.keyboard.press('Space');
    await expect(toggle).toBeChecked();
    await expect(forum.locator('input[name]:checked')).toHaveCount(2);
    await expect(forum.locator(':disabled')).not.toBeChecked();
    await expect(forum).toHaveJSProperty('open', false);
    await summary.click({position: {x: 4, y: 12}});
    await expect(forum).toHaveJSProperty('open', true);
    await expect(toggle).toBeChecked();
    await forum.locator('input[name]').first().uncheck();
    await summary.locator('span').click();
    await expect(forum).toHaveJSProperty('open', false);
    await expect(toggle).toHaveJSProperty('indeterminate', true);
    await toggle.click();
    await toggle.click();
    await expect(forum.locator('input[name]:checked')).toHaveCount(0);
    await expect(forum).toHaveJSProperty('open', false);
    await summary.focus();
    await page.keyboard.press('Enter');
    await expect(forum).toHaveJSProperty('open', true);
    await expect(page.locator('#g1 input[name]:checked')).toHaveCount(2);
});

test('database master and collapsed record controls synchronise in both directions', async ({page}) => {
    const database = (id, count) => {
        const records = Array.from({length: count}, (_, record) => {
            const key = id + '-' + record;
            const fields = Array.from({length: 5}, (_, field) =>
                '<input type="checkbox" name="sources[' + key + '-' + field + ']"' +
                (id === 'db' && record === 0 && field === 0 ? ' checked' : '') + '>');
            return group(key, 'Fiche ' + (record + 1), fields.join(''));
        });
        return group(id, id, records.join(''));
    };
    await render(page, database('db', 10) + database('other', 1));
    const db = page.locator('#db');
    const master = page.getByRole('checkbox', {name: 'Tout sélectionner db', exact: true});
    const record = db.getByRole('checkbox', {name: 'Tout sélectionner Fiche 1', exact: true});
    await expect(master).toHaveJSProperty('indeterminate', true);
    await master.click();
    await expect(db).toHaveJSProperty('open', false);
    await expect(db.locator('input[name]:checked')).toHaveCount(50);
    expect(await page.locator('form').evaluate(form => [...new FormData(form).keys()])).toHaveLength(50);
    await db.locator(':scope > summary').click();
    await expect(db.locator('details[open]')).toHaveCount(0);
    await expect(record).toBeChecked();
    await record.click();
    await expect(db.locator('input[name]:checked')).toHaveCount(45);
    await expect(master).toHaveJSProperty('indeterminate', true);
    await expect(db.locator('details[open]')).toHaveCount(0);
    await master.click();
    await master.click();
    await expect(db.locator(':checked')).toHaveCount(0);
    await expect(master).toHaveJSProperty('indeterminate', false);
    await expect(page.locator('#other :checked')).toHaveCount(0);
});

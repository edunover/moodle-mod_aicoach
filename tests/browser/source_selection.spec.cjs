const {test, expect} = require('@playwright/test');
const path = require('node:path');
const fs = require('node:fs');

function group(id, title, contents) {
    return `<div class="aicoach-selection-group" data-aicoach-selection-group role="group" aria-labelledby="${id}-title">
        <div class="aicoach-selection-heading" hidden>
        <button type="button" class="aicoach-disclosure" id="${id}-disclosure" aria-controls="${id}"
            aria-expanded="false" aria-labelledby="${id}-title"></button>
        <label class="aicoach-bulk-check">
            <input type="checkbox" class="form-check-input" data-aicoach-select-all aria-labelledby="${id}-action ${id}-title">
            <span id="${id}-action" hidden>Tout sélectionner</span>
        </label><label for="${id}-disclosure" class="aicoach-disclosure-title"></label></div>
        <details id="${id}" class="aicoach-source-group"><summary id="${id}-title">
            <span class="aicoach-source-label">${title}</span></summary>
            <div class="aicoach-source-children">${contents}</div>
        </details></div>`;
}

async function render(page, rows) {
    await page.setContent('<main id="aicoach-preparation"><form class="aicoach-source-tree">' + rows + '</form></main>');
    await page.addStyleTag({path: path.join(__dirname, '../../styles.css')});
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
    const disclosure = page.getByRole('button', {name: 'Forum', exact: true});
    const toggle = page.getByRole('checkbox', {name: 'Tout sélectionner Forum', exact: true});
    await toggle.focus();
    await page.keyboard.press('Space');
    await expect(toggle).toBeChecked();
    await expect(forum.locator('input[name]:checked')).toHaveCount(2);
    await expect(forum.locator(':disabled')).not.toBeChecked();
    await expect(forum).toHaveJSProperty('open', false);
    await disclosure.click();
    await expect(disclosure).toHaveAttribute('aria-expanded', 'true');
    await expect(forum).toHaveJSProperty('open', true);
    await expect(toggle).toBeChecked();
    await forum.locator('input[name]').first().uncheck();
    await page.locator('#g0-title').click();
    await expect(forum).toHaveJSProperty('open', false);
    await expect(toggle).toHaveJSProperty('indeterminate', true);
    await toggle.click();
    await toggle.click();
    await expect(forum.locator('input[name]:checked')).toHaveCount(0);
    await expect(forum).toHaveJSProperty('open', false);
    await disclosure.focus();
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
    await page.getByRole('button', {name: 'db', exact: true}).click();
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

test('bulk checkbox aligns with the disclosure, icon and title', async ({page}) => {
    const fixture = process.env.AICOACH_TEST_FORM_HTML;
    let panel;
    if (fixture) {
        // Load the server-rendered QuickForm markup and the Boost CSS for this Moodle checkout.
        await page.route('**/*', route => route.abort());
        await page.setContent('<main id="aicoach-preparation">' + fs.readFileSync(fixture, 'utf8') + '</main>');
        await page.addStyleTag({path: process.env.AICOACH_TEST_BOOST_CSS});
        await page.addStyleTag({path: path.join(__dirname, '../../styles.css')});
        await page.addScriptTag({path: path.join(__dirname, '../../prepare.js')});
        panel = page.locator('details[id^="aicoach-lesson-"]').first();
    } else {
        const title = 'Critical thinking in practice: observe before drawing conclusions';
        const icon = '<img alt="" class="aicoach-source-icon" width="20" height="20">';
        const caption = '<span class="aicoach-source-caption"><span class="aicoach-source-name">' + title + '</span></span>';
        await render(page, group('row', icon + caption, group('nested', 'Discussion', '<input name="sources[n]" type="checkbox">')));
        panel = page.locator('#row');
    }
    const owner = panel.locator('..');
    const heading = owner.locator(':scope > .aicoach-selection-heading');
    const button = heading.getByRole('button');
    const checkbox = heading.getByRole('checkbox');
    await expect(checkbox).toBeVisible();
    for (const width of [320, 960]) {
        await page.setViewportSize({width, height: 720});
        for (const open of [false, true]) {
            await expect(panel).toHaveJSProperty('open', open);
            const metrics = await heading.evaluate(row => {
                const rect = selector => row.querySelector(selector).getBoundingClientRect();
                const arrow = rect('button');
                const box = rect('input');
                const icon = rect('img');
                const name = row.querySelector('.aicoach-source-name');
                const range = document.createRange();
                range.selectNodeContents(name);
                const text = range.getBoundingClientRect();
                const centre = r => r.top + r.height / 2;
                return {
                    arrowOffset: Math.abs(centre(box) - centre(arrow)),
                    iconOffset: Math.abs(centre(box) - centre(icon)),
                    textOffset: Math.abs(centre(box) - centre(text)),
                    ordered: arrow.right <= box.left && box.right <= icon.left && icon.right <= text.left,
                    wrapped: range.getClientRects().length > 1
                };
            });
            expect(metrics.arrowOffset).toBeLessThanOrEqual(1);
            expect(metrics.iconOffset).toBeLessThanOrEqual(1);
            expect(metrics.textOffset).toBeLessThanOrEqual(2);
            expect(metrics.ordered).toBe(true);
            expect(metrics.wrapped).toBe(width === 320);
            await checkbox.click();
            await expect(panel).toHaveJSProperty('open', open);
            await button.click();
        }
    }
});

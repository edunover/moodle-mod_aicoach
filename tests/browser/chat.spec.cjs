const {test, expect} = require('@playwright/test');
const {randomUUID} = require('node:crypto');
async function open(page, options = {}) {
    const key = randomUUID();
    await page.goto('/session.php?' + new URLSearchParams({case: key, ...options}));
    await expect(page.locator('[data-chat-shortcuts]')).toBeVisible();
    return key;
}
test.afterEach(async ({page}, info) => {
    if (info.status !== info.expectedStatus) {
        console.log('Layout on failure:', await page.evaluate(() => ({
            viewport: [innerWidth, innerHeight, window.visualViewport && window.visualViewport.height],
            active: document.activeElement && document.activeElement.id,
            elements: ['#page', '#aicoach-chat-root', '.aicoach-chat', '[data-chat-thread]', '.aicoach-chat-composer', '#sticky-footer']
                .map(selector => {
                    const el = document.querySelector(selector);
                    return el && {selector, rect: el.getBoundingClientRect().toJSON(), scroll: el.scrollTop,
                        height: el.scrollHeight, maxHeight: getComputedStyle(el).maxHeight,
                        paddingBottom: getComputedStyle(el).paddingBottom};
                })
        })));
    }
});
async function stats(page, key) {
    return page.request.get('/stats?case=' + key).then(r => r.json());
}
test('Send updates real templates in place, with POST fields and a fresh revision', async ({page}) => {
    const key = await open(page);
    const initialUrl = page.url();
    let navigations = 0;
    page.on('framenavigated', () => navigations++);
    await page.locator('#aicoach-answer').fill('La politique d’expansion.');
    await page.getByRole('button', {name: 'Envoyer ma réponse'}).click();
    await expect(page.locator('.aicoach-message-learner .aicoach-message-text').last()).toHaveText('La politique d’expansion.');
    await expect(page.locator('#aicoach-answer')).toHaveValue('');
    await expect(page.locator('[data-chat-action="answer"] [name="revision"]')).toHaveValue('2');
    await expect(page.locator('[data-chat-network-error]')).toHaveCount(0);
    const state = await stats(page, key);
    expect(state.posts).toBe(1); expect(state.analyses).toBe(1);
    expect(state.payload.chatrequest).toBe('1'); expect(state.payload.sesskey).toBe('synthetic-session');
    expect(page.url()).toBe(initialUrl); expect(navigations).toBe(0);
});
for (const mode of ['next', 'nextfail']) {
    test(`${mode}: next question updates counter and content, with automatic replacement on validation failure`, async ({page}) => {
        const key = await open(page, {mode});
        const initialUrl = page.url();
        await expect(page.locator('.aicoach-chat-progress')).toHaveText('Question 1 sur 10');
        await page.locator('#aicoach-answer').fill('Une cause identifiée.');
        await page.getByRole('button', {name: 'Envoyer ma réponse'}).click();
        const next = page.getByRole('button', {name: 'Passer à la question suivante'});
        await expect(next).toBeVisible();
        await expect(page.locator('#aicoach-answer')).toHaveCount(0);
        await next.click();
        await expect(page.locator('.aicoach-chat-progress')).toHaveText('Question 2 sur 10');
        await expect(page.locator('.aicoach-message-coach').last()).toContainText('Quelle conséquence observez-vous ?');
        await expect(page.locator('#aicoach-answer')).toBeVisible();
        await expect(page.locator('[data-chat-error]')).toHaveCount(0);
        const state = await stats(page, key);
        expect(state.payload.action).toBe('next');
        expect(state.payload.chatrequest).toBe('1');
        expect(state.payload.answer).toBeUndefined();
        expect(state.analyses).toBe(1);
        expect(state.posts).toBe(2);
        expect(state.generations).toBe(mode === 'nextfail' ? 2 : 1);
        expect(page.url()).toBe(initialUrl);
        await page.reload();
        await expect(page.locator('.aicoach-chat-progress')).toHaveText('Question 2 sur 10');
    });
}
test('Enter submits once; double submit is ignored; Shift+Enter is a newline', async ({page}) => {
    const key = await open(page, {mode: 'slow'});
    const answer = page.locator('#aicoach-answer');
    await answer.fill('Une cause'); await answer.press('Shift+Enter'); await answer.press('B');
    await expect(answer).toHaveValue('Une cause\nB');
    await answer.press('Enter');
    await page.locator('[data-chat-action="answer"]').evaluate(form => form.requestSubmit());
    await expect(answer).toBeEnabled();
    await expect(answer).toHaveValue('');
    expect((await stats(page, key)).posts).toBe(1);
});
for (const [mode, message] of [['server', 'Le serveur n’a pas pu traiter'], ['invalid', 'Le serveur a répondu'],
    ['login', 'La session Moodle a expiré'], ['identity', 'La session Moodle a expiré']]) {
    test(`${mode}: explain failure, retain draft and do not retry automatically`, async ({page}) => {
        const key = await open(page, {mode});
        await page.locator('#aicoach-answer').fill('Mon texte à conserver.');
        await page.getByRole('button', {name: 'Envoyer ma réponse'}).click();
        await expect(page.locator('[data-chat-network-error]')).toContainText(message);
        await expect(page.locator('#aicoach-answer')).toHaveValue('Mon texte à conserver.');
        await expect(page.locator('#aicoach-answer')).toBeEnabled();
        await expect(page.locator('body')).not.toContainText('PRIVATE_RESPONSE');
        expect((await stats(page, key)).posts).toBe(1);
        await expect(page.locator('.aicoach-chat-refresh')).toHaveAttribute('href', /id=3&attempt=7$/);
    });
}
test('Lost response after acceptance: manual retry refreshes without a second analysis', async ({page}) => {
    const key = await open(page);
    let loseResponse = true;
    await page.route('**/session.php?**', async route => {
        if (route.request().method() === 'POST' && loseResponse) {
            loseResponse = false;
            await route.fetch();
            await route.abort('failed');
        } else {
            await route.continue();
        }
    });
    await page.locator('#aicoach-answer').fill('Réponse déjà acceptée.');
    await page.getByRole('button', {name: 'Envoyer ma réponse'}).click();
    await expect(page.locator('[data-chat-network-error]')).toContainText('Connexion interrompue');
    await expect(page.locator('#aicoach-answer')).toHaveValue('Réponse déjà acceptée.');
    await page.getByRole('button', {name: 'Envoyer ma réponse'}).click();
    await expect(page.locator('[data-chat-error]')).toContainText('déjà été traitée');
    expect((await stats(page, key)).posts).toBe(2);
    expect((await stats(page, key)).analyses).toBe(1);
});
for (const [label, width, height, footer, internal] of [
    ['desktop 5.3', 1440, 1000, 64, '1'], ['stacked footer', 1280, 800, 128, '1'],
    ['mobile', 390, 844, 64, '1'], ['legacy without footer', 1280, 800, 0, '']]) {
    test(`${label}: last message and composer remain above the fixed footer`, async ({page}) => {
        await page.setViewportSize({width, height});
        await open(page, {footer: String(footer), ...(internal ? {internal} : {})});
        await page.locator('#aicoach-answer').focus();
        await expect.poll(() => page.evaluate(() => {
            const footer = document.getElementById('sticky-footer');
            const bottom = footer ? footer.getBoundingClientRect().top : innerHeight;
            const composer = document.querySelector('.aicoach-chat-composer').getBoundingClientRect();
            const thread = document.querySelector('[data-chat-thread]');
            const last = thread.querySelector('li:last-child').getBoundingClientRect();
            return composer.bottom <= bottom - 1 && last.bottom <= thread.getBoundingClientRect().bottom &&
                thread.scrollHeight - thread.scrollTop - thread.clientHeight < 3;
        })).toBe(true);
        // Simulate a smaller visual area, e.g. the keyboard or a resized window.
        await page.setViewportSize({width, height: Math.max(480, height - 240)});
        await expect.poll(() => page.evaluate(() => {
            const footer = document.getElementById('sticky-footer');
            return Math.ceil(document.querySelector('.aicoach-chat-composer').getBoundingClientRect().bottom -
                (footer ? footer.getBoundingClientRect().top : innerHeight));
        })).toBeLessThanOrEqual(0);
    });
}

test('Admin presets fill read-only CSS; Custom retains the last palette and accepts edits', async ({page}) => {
    const fs = require('node:fs');
    const path = require('node:path');
    await page.setContent(`<select name="s_mod_aicoach_chatstyle">
        <option value="green">Green</option><option value="blue">Blue</option>
        <option value="burgundy">Burgundy</option><option value="purple">Purple</option>
        <option value="custom">Custom</option></select><textarea name="s_mod_aicoach_chatcss">Saved CSS</textarea>`);
    await page.addScriptTag({content: fs.readFileSync(path.resolve(__dirname, '../../adminstyles.js'), 'utf8')});
    await page.evaluate(() => M.mod_aicoach.init_chat_styles({green: 'Green CSS', blue: 'Blue CSS',
        burgundy: 'Burgundy CSS', purple: 'Purple CSS'}));
    const choice = page.locator('select');
    const css = page.locator('textarea');
    await expect(css).toHaveValue('Green CSS');
    await expect(css).toHaveJSProperty('readOnly', true);
    await choice.selectOption('blue');
    await expect(css).toHaveValue('Blue CSS');
    await choice.selectOption('custom');
    await expect(css).toHaveValue('Blue CSS');
    await expect(css).toHaveJSProperty('readOnly', false);
    await css.fill('#aicoach-chat-root { color: #123456; }');
    await choice.selectOption('burgundy');
    await expect(css).toHaveValue('Burgundy CSS');
    await expect(css).toHaveJSProperty('readOnly', true);
    await choice.selectOption('custom');
    await expect(css).toHaveValue('Burgundy CSS');
});

test('Admin custom CSS is kept when reopening the settings', async ({page}) => {
    const fs = require('node:fs');
    const path = require('node:path');
    await page.setContent('<select name="s_mod_aicoach_chatstyle"><option value="custom" selected>Custom</option></select>' +
        '<textarea name="s_mod_aicoach_chatcss">#aicoach-chat-root { color: #123456; }</textarea>');
    await page.addScriptTag({content: fs.readFileSync(path.resolve(__dirname, '../../adminstyles.js'), 'utf8')});
    await page.evaluate(() => M.mod_aicoach.init_chat_styles({green: 'Green CSS'}));
    await expect(page.locator('textarea')).toHaveValue('#aicoach-chat-root { color: #123456; }');
    await expect(page.locator('textarea')).toHaveJSProperty('readOnly', false);
});

test('Custom coach name survives sending and reloading without being interpreted as HTML', async ({page}) => {
    const coachname = 'Socrate <script>evil</script>';
    await open(page, {coachname});
    await expect(page.locator('.aicoach-chat-title')).toHaveText(coachname);
    await expect(page.locator('.aicoach-message-coach .aicoach-message-author').last()).toHaveText(coachname);
    await page.locator('#aicoach-answer').fill('Une idée.');
    await page.getByRole('button', {name: 'Envoyer ma réponse'}).click();
    await expect(page.locator('#aicoach-answer')).toHaveValue('');
    await expect(page.locator('.aicoach-chat-title')).toHaveText(coachname);
    await page.reload();
    await expect(page.locator('.aicoach-chat-title')).toHaveText(coachname);
    await expect(page.locator('.aicoach-chat-title script')).toHaveCount(0);
});

test('Teaching indicators stay readable after sending and leave the composer above the fixed footer', async ({page}) => {
    await page.setViewportSize({width: 390, height: 844});
    await open(page, {mode: 'next', markers: '1'});
    await expect(page.locator('.aicoach-teaching-marker').last()).toContainText('Langage : Adulte');
    await page.locator('#aicoach-answer').fill('Une cause identifiée.');
    await page.getByRole('button', {name: 'Envoyer ma réponse'}).click();
    const marker = page.locator('.aicoach-teaching-marker').last();
    await expect(marker).toContainText('niveau supérieur (2/3 → 3/3)');
    await marker.scrollIntoViewIfNeeded();
    await expect(marker).toBeVisible();
    const bounds = await marker.boundingBox();
    expect(bounds.x).toBeGreaterThanOrEqual(0);
    expect(bounds.x + bounds.width).toBeLessThanOrEqual(390);
    const next = page.getByRole('button', {name: 'Passer à la question suivante'});
    const button = await next.boundingBox();
    const footer = await page.locator('#sticky-footer').boundingBox();
    expect(button.y + button.height).toBeLessThanOrEqual(footer.y);
    await next.click();
    await expect(page.locator('.aicoach-chat-progress')).toHaveText('Question 2 sur 10');
    await expect(page.locator('.aicoach-teaching-marker').last()).toContainText('Langage : Adulte');
});
test('Ordinary conversation templates contain no teaching indicator elements', async ({page}) => {
    await open(page);
    await expect(page.locator('.aicoach-teaching-marker')).toHaveCount(0);
});

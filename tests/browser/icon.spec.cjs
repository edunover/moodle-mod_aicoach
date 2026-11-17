const {test, expect} = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');

test('selected robot keeps transparent details under Moodle monochrome filters', async ({page}) => {
    const svg = fs.readFileSync(path.join(__dirname, '../../pix/icon.svg'), 'utf8');
    expect(fs.readFileSync(path.join(__dirname, '../../pix/monologo.svg'), 'utf8')).toBe(svg);
    const samples = await page.evaluate(async markup => {
        const image = new Image();
        image.src = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(markup)));
        await image.decode();
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 64;
        const ctx = canvas.getContext('2d');
        const results = [];
        for (const filter of ['none', 'brightness(0) saturate(100%) invert(1)']) {
            ctx.clearRect(0, 0, 64, 64);
            ctx.filter = filter;
            ctx.drawImage(image, 0, 0, 64, 64);
            const pixel = (x, y) => Array.from(ctx.getImageData(x, y, 1, 1).data);
            results.push({eyes: [pixel(26, 32), pixel(38, 32)], smile: pixel(32, 42),
                interior: pixel(22, 16), face: pixel(32, 30), outside: pixel(1, 1)});
        }
        return results;
    }, svg);
    for (const sample of samples) {
        for (const pixel of [...sample.eyes, sample.smile, sample.interior, sample.outside]) {
            expect(pixel[3]).toBe(0);
        }
        expect(sample.face[3]).toBe(255);
    }
    expect(samples[1].face.slice(0, 3)).toEqual([255, 255, 255]);
});

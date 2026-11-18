const {test, expect} = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');

test('outline robot stays open and legible at small sizes under Moodle monochrome filters', async ({page}) => {
    const svg = fs.readFileSync(path.join(__dirname, '../../pix/icon.svg'), 'utf8');
    expect(fs.readFileSync(path.join(__dirname, '../../pix/monologo.svg'), 'utf8')).toBe(svg);
    const samples = await page.evaluate(async markup => {
        const image = new Image();
        image.src = 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(markup)));
        await image.decode();
        const results = [];
        for (const size of [24, 32, 64]) {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = size;
            const ctx = canvas.getContext('2d');
            for (const filter of ['none', 'brightness(0) saturate(100%) invert(1)']) {
                ctx.clearRect(0, 0, size, size);
                ctx.filter = filter;
                ctx.drawImage(image, 0, 0, size, size);
                const pixel = (x, y) => Array.from(ctx.getImageData(
                    Math.floor(x * size / 24), Math.floor(y * size / 24), 1, 1).data);
                results.push({size, filter, empty: [pixel(12, 12.5), pixel(19, 11), pixel(1, 1)],
                    ink: [pixel(9.75, 11.75), pixel(14.25, 11.75), pixel(12, 14.9), pixel(12, 2.5)]});
            }
        }
        return results;
    }, svg);
    for (const sample of samples) {
        for (const pixel of sample.empty) {
            expect(pixel[3], `transparent interior at ${sample.size}px`).toBe(0);
        }
        for (const pixel of sample.ink) {
            expect(pixel[3], `visible details at ${sample.size}px`).toBeGreaterThan(64);
            if (sample.filter !== 'none') {
                expect(pixel.slice(0, 3)).toEqual([255, 255, 255]);
            }
        }
    }
});

const {defineConfig} = require('@playwright/test');
module.exports = defineConfig({
    testDir: '.', testMatch: '*.spec.cjs', workers: 1, retries: 0, timeout: 20000,
    reporter: 'list', use: {baseURL: 'http://127.0.0.1:4173', trace: 'retain-on-failure',
        channel: process.env.AICOACH_TEST_BROWSER_CHANNEL || undefined},
    webServer: {command: 'node server.cjs', url: 'http://127.0.0.1:4173', reuseExistingServer: false}
});

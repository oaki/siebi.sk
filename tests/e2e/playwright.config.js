// Browser tests of the contact form. Run `npm run build` in the project first, then `npm test` here.
// Kept apart from the project's package.json so the server's `npm install` never sees it.
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
    testDir: '.',
    workers: 1,
    use: { baseURL: 'http://127.0.0.1:8766' },
    webServer: {
        command: 'php artisan serve --port=8766',
        cwd: '../..',
        url: 'http://127.0.0.1:8766/sk/kontakt',
        // Every test posts from one address; the in-memory cache keeps the rate limit out of the way.
        env: { MAIL_MAILER: 'log', CACHE_STORE: 'array' },
    },
});

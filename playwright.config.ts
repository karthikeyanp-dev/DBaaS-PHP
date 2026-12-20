import { defineConfig, devices } from '@playwright/test';

// Browser tests run on the developer computer against the browser-test site of the Docker stack (npm run services:up):
// http://localhost:8401, laid out like the host, with a database, media and page cache of its own that tests/e2e/reset.ts
// empties first. Firefox, WebKit and an iPhone are added with the first visitor-facing pages (BUILD-PLAN.md, Verification).
export default defineConfig({
    testDir: 'tests/e2e',
    globalSetup: './tests/e2e/reset.ts',
    outputDir: 'test-results',
    timeout: 60_000,
    fullyParallel: true,
    reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report' }]],
    use: {
        baseURL: process.env['E2E_BASE_URL'] ?? 'http://localhost:8401',
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
});

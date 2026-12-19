import { defineConfig, devices } from '@playwright/test';

// Browser tests run on the developer computer against the Docker stack (npm run services:up), which is laid out like
// the host. Firefox, WebKit and an iPhone are added with the first visitor-facing pages (BUILD-PLAN.md, Verification).
export default defineConfig({
    testDir: 'tests/e2e',
    outputDir: 'test-results',
    timeout: 60_000,
    fullyParallel: true,
    reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report' }]],
    use: {
        baseURL: process.env['E2E_BASE_URL'] ?? 'http://localhost:8400',
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
});

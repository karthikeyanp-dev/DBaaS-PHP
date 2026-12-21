import { expect, test } from '@playwright/test';

// The speed limits that a browser here can check (docs/site-behaviour.md, "Speed limits for CI"): on a phone, the five
// pages Lighthouse would score stay under 600 KB and 30 requests, and nothing moves while they load. Lighthouse itself
// is not run in Phase 4 (docs/decisions.md, 21 Dec 2026); the time to the largest picture is measured on the host.

const PAGES = ['/', '/it-services', '/it-managed-services', '/careers', '/contact'];
const MOST_BYTES = 600 * 1024;
const MOST_REQUESTS = 30;
const MOST_SHIFT = 0.02;

test.use({ viewport: { width: 375, height: 740 }, isMobile: true, hasTouch: true });

for (const address of PAGES) {
    test(`${address} stays under 600 KB and 30 requests on a phone, and nothing moves`, async ({ page }) => {
        test.slow();
        await page.addInitScript(() => {
            const shifts: number[] = [];
            (window as unknown as { shifts: number[] }).shifts = shifts;
            new PerformanceObserver((list) => {
                for (const entry of list.getEntries() as (PerformanceEntry & { value: number; hadRecentInput: boolean })[]) {
                    if (!entry.hadRecentInput) shifts.push(entry.value);
                }
            }).observe({ type: 'layout-shift', buffered: true });
        });

        // What came over the network, as Lighthouse counts it: headers and the body as sent (compressed).
        const sizes: Promise<number>[] = [];
        page.on('requestfinished', (request) => {
            sizes.push(request.sizes().then((size) => size.responseHeadersSize + size.responseBodySize));
        });

        await page.goto(address, { waitUntil: 'networkidle', timeout: 60_000 });
        await page.waitForTimeout(500);
        const requests = sizes.length;
        const bytes = (await Promise.all(sizes)).reduce((sum, size) => sum + size, 0);

        const shift = await page.evaluate(() => (window as unknown as { shifts: number[] }).shifts.reduce((sum, value) => sum + value, 0));
        expect(requests, 'requests').toBeLessThanOrEqual(MOST_REQUESTS);
        expect(bytes, 'bytes').toBeLessThanOrEqual(MOST_BYTES);
        expect(shift, 'layout shift').toBeLessThanOrEqual(MOST_SHIFT);
    });
}

import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

// WCAG 2.1 AA, as far as a machine can tell (axe-core), on the prepared content: every kind of page, at desktop and
// phone width, with the cookie notice showing and with its window open. A violation lists the rule and the elements.
// What only a person can judge (reading order, wording, keyboard use beyond what the other tests do) stays a review.

const PAGES = [
    '/',
    '/it-services',
    '/it-managed-services',
    '/Software-services',
    '/careers',
    '/accreditations',
    '/contact',
    '/get-quote',
    '/privacy-policy',
    '/search?q=cloud',
    '/no-such-page',
];
const LOAD = { timeout: 30_000 };

async function problems(page: Page): Promise<string[]> {
    const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();

    return result.violations.map(
        (violation) => `${violation.id}: ${violation.help} (${violation.nodes.map((node) => node.target.join(' ')).join(', ')})`,
    );
}

for (const [device, viewport] of [
    ['desktop', { width: 1280, height: 800 }],
    ['phone', { width: 375, height: 740 }],
] as const) {
    test.describe(`on a ${device}`, () => {
        test.use({ viewport });

        for (const address of PAGES) {
            test(`${address} breaks no WCAG 2.1 AA rule`, async ({ page, context, baseURL }) => {
                test.slow();
                // The notice has been answered, so it covers nothing.
                await context.addCookies([{ name: 'cookie_consent', value: 'v1.analytics:0.functional:0', url: baseURL }]);
                await page.goto(address, LOAD);
                expect(await problems(page)).toEqual([]);
            });
        }
    });
}

test('the cookie notice and its window break no WCAG 2.1 AA rule', async ({ page }) => {
    await page.goto('/', LOAD);
    await expect(page.getByRole('region', { name: 'Cookies on this site' })).toBeVisible();
    expect(await problems(page)).toEqual([]);

    await page.getByRole('button', { name: 'Choose cookies' }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    expect(await problems(page)).toEqual([]);
});

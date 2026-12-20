import { expect, test } from '@playwright/test';

// Search as a visitor meets it, on the prepared content: the magnifying glass in the header, the results in order,
// a role found on the page that shows it, and the same page without JavaScript. Every request to PHP takes seconds on
// the Docker stack under Windows, so the answer is waited for longer than a click.

const ANSWER = { timeout: 30_000 };

test('the magnifying glass leads to search, and the best match comes first', async ({ page }) => {
    // Five pages drawn by PHP, one after the other.
    test.slow();
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/');
    await page.getByRole('banner').getByRole('link', { name: 'Search', exact: true }).click();
    await expect(page).toHaveURL(/\/search$/, ANSWER);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Search this site');
    // Outside production every page is kept from search engines; in production the search page still is.
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');

    await page.getByLabel('What are you looking for?').fill('cloud computing');
    await page.getByRole('button', { name: 'Search' }).click();
    await expect(page).toHaveURL(/\/search\?q=cloud\+computing$/, ANSWER);

    const results = page.getByRole('main').getByRole('listitem');
    await expect(results.first().getByRole('link')).toHaveText('Cloud computing');
    await expect(page.getByRole('main').getByRole('heading', { level: 2 })).toHaveText(/results for “cloud computing”/);

    // A role counts for the page that shows it.
    await page.getByLabel('What are you looking for?').fill('Bid writer');
    await page.getByRole('button', { name: 'Search' }).click();
    await expect(page.getByRole('main').getByRole('link', { name: 'Careers' })).toBeVisible(ANSWER);

    await page.getByLabel('What are you looking for?').fill('x');
    await page.getByRole('button', { name: 'Search' }).click();
    await expect(page.getByText('Please enter at least 2 letters.')).toBeVisible(ANSWER);
});

test('on a phone, search is the last line of the menu', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/');
    await page.locator('[data-phone-menu] > summary').click();
    const lines = page.locator('[data-phone-menu] nav > ul > li');
    const search = lines.filter({ has: page.getByRole('link', { name: 'Search', exact: true }) });
    await expect(search).toBeVisible();
    // After it comes only the header button.
    const count = await lines.count();
    await expect(lines.nth(count - 2)).toHaveText('Search');
});

test.describe('without JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('search works', async ({ page }) => {
        await page.goto('/search?q=Microsoft');
        await expect(page.getByRole('main').getByRole('link', { name: 'Microsoft Azure & 365' })).toBeVisible();
    });
});

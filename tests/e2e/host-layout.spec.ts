import { expect, test } from '@playwright/test';

// Phase 0: the Docker stack serves the site through the host's folder layout, and a page reads the database.

test('a page reads the database through the host layout', async ({ page }) => {
    const response = await page.goto('/host-check');

    expect(response?.status()).toBe(200);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Host layout check');
    await expect(page.locator('[data-check="current-release"]')).toHaveText('dev');
    await expect(page.locator('[data-check="database"]')).toContainText('MariaDB');
    await expect(page.locator('[data-check="database"]')).toContainText('Migrations run');
});

test('a public page sets no cookies', async ({ page }) => {
    const response = await page.goto('/host-check');

    expect(response?.headers()['set-cookie']).toBeUndefined();
    expect(await page.context().cookies()).toEqual([]);
});

test('the built stylesheet and script load from the document root', async ({ page }) => {
    await page.goto('/host-check');

    // site.ts ran, and Tailwind's base styles reached the page.
    await expect(page.locator('html')).toHaveClass(/(^|\s)js(\s|$)/);
    expect(await page.evaluate(() => getComputedStyle(document.body).marginTop)).toBe('0px');
});

test('the health check answers', async ({ request }) => {
    const response = await request.get('/up');

    expect(response.status()).toBe(200);
});

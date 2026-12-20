import { expect, test } from '@playwright/test';

// The imported home page (php artisan content:import) as a visitor gets it: no cookies, one heading, and the
// welcome video only loads when the visitor asks for it.

test('a visitor gets the home page without cookies, and the video starts on request', async ({ page, context }) => {
    const videos: string[] = [];
    page.on('request', (request) => {
        if (request.url().endsWith('.mp4')) videos.push(request.url());
    });

    const response = await page.goto('/');
    expect(response?.status()).toBe(200);
    expect(response?.headers()['set-cookie']).toBeUndefined();

    await expect(page.getByRole('heading', { level: 1 })).toHaveText(/Tech powerhouse\.\s*Design visionaries\./);
    await expect(page.getByRole('main').getByRole('link', { name: 'Get a quote' })).toHaveAttribute('href', '/get-quote');
    await expect(page.locator('[data-cms-path]')).toHaveCount(0);
    expect(videos).toEqual([]);

    await page.locator('a[data-video-src]').click();
    const video = page.locator('video');
    await expect(video).toBeVisible();
    await expect(video).toHaveJSProperty('paused', false);
    expect(videos.length).toBeGreaterThan(0);
    expect(await context.cookies()).toEqual([]);
});

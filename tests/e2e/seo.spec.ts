import { expect, test } from '@playwright/test';

// What search engines and other sites get from the browser-test site, which is not production: the robots file keeps
// them out, the sitemap lists the 42 pages, a page kept in the cache (served by Apache without PHP) carries the same
// security headers as one drawn by PHP, built files are kept for a year, and a shared link shows a JPEG.

test('robots.txt keeps search engines out, and the sitemap lists every page', async ({ request }) => {
    const robots = await request.get('/robots.txt');
    expect(await robots.text()).toBe('User-agent: *\nDisallow: /\n');

    const sitemap = await (await request.get('/sitemap.xml')).text();
    const addresses = [...sitemap.matchAll(/<loc>([^<]+)<\/loc>/g)].map((found) => new URL(found[1] ?? '').pathname);
    expect(addresses).toHaveLength(42);
    expect(addresses).toContain('/Software-services');
    expect(addresses).toContain('/');
});

test('a page kept in the cache gets the same security headers as one drawn by PHP', async ({ request }) => {
    test.slow();
    const drawn = await request.get('/contact');
    const kept = await request.get('/contact');

    // Only the cache folder's own rules send exactly "no-cache"; PHP adds "private".
    expect(kept.headers()['cache-control']).toBe('no-cache');
    for (const response of [drawn, kept]) {
        const headers = response.headers();
        expect(headers['x-content-type-options']).toBe('nosniff');
        expect(headers['x-frame-options']).toBe('SAMEORIGIN');
        expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');
        expect(headers['permissions-policy']).toBe('camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        expect(headers['content-security-policy']).toBe("base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'");
        expect(headers['x-robots-tag']).toBe('noindex, nofollow');
        expect(headers['strict-transport-security']).toBeUndefined();
    }
});

test('built files are kept by browsers for a year, and never sniffed', async ({ page, request }) => {
    await page.goto('/');
    const stylesheet = await page.locator('link[rel="stylesheet"][href*="/build/assets/"]').first().getAttribute('href');
    const headers = (await request.get(new URL(stylesheet ?? '', page.url()).pathname)).headers();

    expect(headers['cache-control']).toBe('public, max-age=31536000, immutable');
    expect(headers['x-content-type-options']).toBe('nosniff');
});

test('a shared page shows a JPEG, and the tab a PNG', async ({ page, request }) => {
    await page.goto('/');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');

    const shared = await page.locator('meta[property="og:image"]').getAttribute('content');
    expect(shared).toMatch(/\.jpg$/);
    const jpeg = await request.get(new URL(shared ?? '').pathname);
    expect(jpeg.status()).toBe(200);
    expect(jpeg.headers()['content-type']).toBe('image/jpeg');

    const icon = await page.locator('link[rel="icon"]').getAttribute('href');
    const png = await request.get(icon ?? '');
    expect(png.status()).toBe(200);
    expect(png.headers()['content-type']).toBe('image/png');
});

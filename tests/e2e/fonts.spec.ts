import { expect, test } from '@playwright/test';

// Phase 1: both fonts come from our own server, are preloaded, and the fallback takes the same room as the font.
// The Phase 0 check page (/host-check) carries the preload until the real layout arrives in Phase 3.

test('the fonts are self-hosted and preloaded', async ({ page, baseURL }) => {
    const origin = new URL(baseURL ?? '').origin;
    const outside: string[] = [];
    page.on('request', (request) => {
        if (new URL(request.url()).origin !== origin) outside.push(request.url());
    });

    await page.goto('/host-check');
    await page.evaluate(() => document.fonts.ready);

    const preloads = page.locator('link[rel="preload"][as="font"]');
    await expect(preloads).toHaveCount(2);
    for (const href of await preloads.evaluateAll((links) => links.map((link) => (link as HTMLLinkElement).href))) {
        expect(href.startsWith(`${origin}/build/assets/`)).toBe(true);
        expect(href).toMatch(/\/(plus-jakarta-sans|inter)-latin-[\w-]+\.woff2$/);
        const response = await page.request.get(href);
        expect(response.status()).toBe(200);
    }

    expect(await page.evaluate(() => document.fonts.check('700 42px "Plus Jakarta Sans"'))).toBe(true);
    expect(await page.evaluate(() => document.fonts.check('400 17px Inter'))).toBe(true);
    expect(outside).toEqual([]);
});

test('headings use Plus Jakarta Sans and text uses Inter', async ({ page }) => {
    await page.goto('/host-check');

    expect(await page.locator('h1').evaluate((h1) => getComputedStyle(h1).fontFamily)).toMatch(/^"Plus Jakarta Sans"/);
    expect(await page.locator('body').evaluate((body) => getComputedStyle(body).fontFamily)).toMatch(/^Inter/);
});

test('the fallback takes the same room as the font', async ({ page }) => {
    await page.goto('/host-check');
    await page.evaluate(() => document.fonts.ready);

    // The width of a line of real content in each font and in its fallback, at the sizes the design uses.
    const widths = await page.evaluate(() => {
        const line = 'Managed IT services that keep your business secure, compliant and running.';
        const measure = (family: string, weight: number, size: number) => {
            const span = document.createElement('span');
            span.style.cssText = `font: ${weight} ${size}px ${family}; white-space: nowrap; position: absolute`;
            span.textContent = line;
            document.body.append(span);
            const box = span.getBoundingClientRect();
            span.remove();
            return { width: box.width, height: box.height };
        };
        return [
            [measure('Inter', 400, 17), measure('"Inter fallback"', 400, 17)],
            [measure('"Plus Jakarta Sans"', 800, 42), measure('"Plus Jakarta Sans fallback"', 800, 42)],
            [measure('"Plus Jakarta Sans"', 700, 21), measure('"Plus Jakarta Sans fallback"', 700, 21)],
        ];
    });

    for (const [font, fallback] of widths) {
        // Within 4% in width, and the same line height, so a paragraph wraps at nearly the same places.
        expect(Math.abs(fallback!.width / font!.width - 1)).toBeLessThan(0.04);
        expect(Math.abs(fallback!.height - font!.height)).toBeLessThanOrEqual(1);
    }
});

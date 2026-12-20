import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';

// Every address of the old site, in exact case (content/pages.json), and the redirects of the prepared content
// (content/site-content.json): the 42 pages answer, the 5 old addresses move for good, and nothing scrolls sideways
// at the widths of BUILD-PLAN.md, Phase 3.

type Crawl = { pages: { url: string }[] };
type Prepared = { redirects: { from: string; to: string | { $ref: string } }[] };

const crawl = JSON.parse(readFileSync('content/pages.json', 'utf8')) as Crawl;
const prepared = JSON.parse(readFileSync('content/site-content.json', 'utf8')) as Prepared;
// A redirect leads to an address, or to a document by kind and address, such as { "$ref": "page/about" }.
const target = (to: string | { $ref: string }): string => (typeof to === 'string' ? to : `/${to.$ref.split('/')[1]}`);
const moved = new Map(prepared.redirects.map((redirect) => [redirect.from, target(redirect.to)]));
const pages = crawl.pages.map((page) => page.url).filter((url) => !moved.has(url));
const widths = [320, 360, 390, 768, 1024, 1366, 1920];

// Each page is drawn once: on the Docker stack that takes seconds (about 6 s), and the editor's tests, which run at the
// same time, empty the page cache when they publish. So the pages are asked for six at a time, and each page is measured
// at every width by resizing its window, which lays it out again by the same CSS.
test('every page of the old site answers at its exact address, and the old addresses move for good', async ({ request }) => {
    test.setTimeout(300_000);
    expect(pages).toHaveLength(42);
    expect(moved.size).toBe(5);

    for (let start = 0; start < pages.length; start += 6) {
        const urls = pages.slice(start, start + 6);
        const responses = await Promise.all(urls.map((url) => request.get(url, { maxRedirects: 0 })));
        responses.forEach((response, index) => expect(response.status(), urls[index]).toBe(200));
    }
    for (const [from, to] of moved) {
        const response = await request.get(from, { maxRedirects: 0 });
        expect(response.status(), from).toBe(301);
        expect(response.headers()['location'], from).toBe(to);
    }
    expect((await request.get('/IT-services', { maxRedirects: 0 })).status()).toBe(404);
});

test(`no page scrolls sideways at ${widths.join(', ')} px`, async ({ context }) => {
    test.setTimeout(300_000);
    const wide: string[] = [];

    for (let start = 0; start < pages.length; start += 6) {
        await Promise.all(
            pages.slice(start, start + 6).map(async (url) => {
                const page = await context.newPage();
                await page.setViewportSize({ width: widths[0], height: 900 });
                await page.goto(url);
                for (const width of widths) {
                    await page.setViewportSize({ width, height: 900 });
                    const overflow = await page.evaluate(
                        () =>
                            new Promise<number>((done) =>
                                requestAnimationFrame(() => done(document.documentElement.scrollWidth - document.documentElement.clientWidth)),
                            ),
                    );
                    if (overflow > 0) wide.push(`${url} at ${width} px (${overflow} px)`);
                }
                await page.close();
            }),
        );
    }
    expect(wide).toEqual([]);
});

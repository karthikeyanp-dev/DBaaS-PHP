import { expect, test, type FrameLocator, type Page } from '@playwright/test';

import { openEditor, saveStatus, signIn } from './support';

// Phase 2: the editor on the proof pages (php artisan cms:proof-content). Only the first test publishes, and only the
// contact page, so the visitor tests of the home page are never disturbed; the others leave drafts behind, which the
// next npm run test:e2e empties. The tests run one after another because they share pages, and have two minutes each:
// signing in and opening the editor are slow on the Docker stack of the developer computer.

test.describe.configure({ mode: 'serial', timeout: 120_000 });

async function cardTitles(canvas: FrameLocator): Promise<string[]> {
    return canvas.locator('[data-cms-list$=".cards"] [data-cms-path$=".title"]').allInnerTexts();
}

async function typeInto(page: Page, canvas: FrameLocator, path: string, words: string): Promise<void> {
    await canvas.locator(`[data-cms-path="${path}"]`).click();
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.type(words);
}

test('an editor types on the page and publishes it, and visitors see it at once', async ({ page, browser }) => {
    await signIn(page);
    const canvas = await openEditor(page, 'contact');
    await expect(saveStatus(page)).toHaveText('Saved. Everything is live.');

    const words = `Talk to us ${Date.now()}`;
    await typeInto(page, canvas, 'hero.heading', words);
    await expect(saveStatus(page)).toHaveText('Saved. Not live yet.', { timeout: 15_000 });

    await page.getByRole('button', { name: 'Publish', exact: true }).click();
    const window = page.getByRole('dialog', { name: 'Publish this page' });
    await expect(window.getByText('Top of the page › Main heading')).toBeVisible({ timeout: 15_000 });
    const started = Date.now();
    await window.getByRole('button', { name: 'Publish now' }).click();
    await expect(page.getByText(/Visitors see the changes now\. Publishing took [\d.]+ seconds?\./)).toBeVisible({ timeout: 30_000 });
    const took = Date.now() - started;
    test.info().annotations.push({ type: 'publish', description: `Publish to "published" in the editor: ${took} ms` });
    expect(took).toBeLessThan(10_000);
    await expect(saveStatus(page)).toHaveText('Saved. Everything is live.');

    // A visitor, with no cookies of the editor's, gets the new words without any of the editor's marks.
    const visitor = await browser.newContext();
    const visit = await visitor.newPage();
    const response = await visit.goto('/contact');
    expect(response?.headers()['set-cookie']).toBeUndefined();
    await expect(visit.getByRole('heading', { level: 1 })).toContainText(words);
    await expect(visit.locator('[data-cms-path]')).toHaveCount(0);
    await visitor.close();
});

test('an editor moves cards by keyboard, by the arrows and by dragging, and undoes and redoes it', async ({ page }) => {
    await signIn(page);
    const canvas = await openEditor(page, 'home');
    const first = await cardTitles(canvas);
    expect(first.length).toBeGreaterThanOrEqual(3);
    const [a, b, c] = first as [string, string, string, ...string[]];

    // The keyboard: the Move button and the arrow keys. The focus stays on the card that moved.
    const move = canvas.getByRole('button', { name: `Move card 1 of ${first.length}` });
    await move.focus();
    await page.keyboard.press('ArrowRight');
    expect((await cardTitles(canvas)).slice(0, 3)).toEqual([b, a, c]);
    await expect(canvas.getByRole('button', { name: `Move card 2 of ${first.length}` })).toBeFocused();
    await expect(page.getByRole('status').filter({ hasText: 'Card moved to place 2.' })).toBeAttached();

    // The arrows on the card's bar.
    await canvas.locator('[data-cms-list$=".cards"] [data-cms-item]').nth(1).hover();
    await canvas.getByRole('button', { name: 'Move card 2 one place earlier' }).click();
    expect((await cardTitles(canvas)).slice(0, 3)).toEqual([a, b, c]);

    // Dragging the Move handle of the first card past the third.
    await canvas.locator('[data-cms-list$=".cards"] [data-cms-item]').first().hover();
    const handle = await canvas.getByRole('button', { name: `Move card 1 of ${first.length}` }).boundingBox();
    const third = await canvas.locator('[data-cms-list$=".cards"] [data-cms-item]').nth(2).boundingBox();
    if (!handle || !third) throw new Error('The cards are not on the screen.');
    await page.mouse.move(handle.x + handle.width / 2, handle.y + handle.height / 2);
    await page.mouse.down();
    await page.mouse.move(third.x + third.width * 0.75, third.y + third.height / 2, { steps: 20 });
    await page.mouse.move(third.x + third.width * 0.8, third.y + third.height / 2, { steps: 5 });
    await page.mouse.up();
    await expect.poll(async () => (await cardTitles(canvas)).slice(0, 3)).toEqual([b, c, a]);
    await expect(saveStatus(page)).toHaveText('Saved. Not live yet.', { timeout: 15_000 });

    // The server has the new order: the Publish window lists it.
    await page.getByRole('button', { name: 'Publish', exact: true }).click();
    const window = page.getByRole('dialog', { name: 'Publish this page' });
    await expect(window.getByText(/› Cards: in a new order/)).toBeVisible({ timeout: 15_000 });
    await window.getByRole('button', { name: 'Not now' }).click();

    // Undo takes the drag back, Redo does it again, and undoing everything gives what visitors see.
    const undo = page.getByRole('button', { name: 'Undo' });
    const redo = page.getByRole('button', { name: 'Redo' });
    await undo.click();
    expect((await cardTitles(canvas)).slice(0, 3)).toEqual([a, b, c]);
    await redo.click();
    expect((await cardTitles(canvas)).slice(0, 3)).toEqual([b, c, a]);
    await undo.click();
    await undo.click();
    await undo.click();
    expect(await cardTitles(canvas)).toEqual(first);
    await expect(undo).toBeDisabled();
    await expect(saveStatus(page)).toHaveText('Saved. Everything is live.', { timeout: 15_000 });
});

test('an editor replaces a picture with one added from the computer', async ({ page }) => {
    await signIn(page);
    const canvas = await openEditor(page, 'home');
    const picture = canvas.locator('[data-cms-path="hero.poster"]');
    const before = await picture.locator('img').getAttribute('src');

    // The video's play button sits in the middle of the cover picture: a person changing the picture clicks beside it.
    await picture.click({ position: { x: 40, y: 40 } });
    const window = page.getByRole('dialog', { name: 'Choose a picture' });
    await expect(window.getByText('For: Top of the page › Cover picture')).toBeVisible();
    await window.locator('input[type="file"]').setInputFiles('assets/editorial/about-hero.webp');

    await expect(window).toBeHidden({ timeout: 30_000 });
    await expect(canvas.locator('[data-cms-path="hero.poster"] img')).not.toHaveAttribute('src', before ?? '', { timeout: 15_000 });
    await expect(saveStatus(page)).toHaveText('Saved. Not live yet.', { timeout: 15_000 });

    // It is in Pictures & files now, and Undo puts the first picture back.
    await page.getByRole('button', { name: 'Undo' }).click();
    await expect(canvas.locator('[data-cms-path="hero.poster"] img')).toHaveAttribute('src', before ?? '', { timeout: 15_000 });
    await expect(saveStatus(page)).toHaveText('Saved. Everything is live.', { timeout: 15_000 });
    await picture.click({ position: { x: 40, y: 40 } });
    await expect(window.getByRole('button', { name: /about-hero\.webp/ })).toBeVisible({ timeout: 15_000 });
});

test('a save whose answer is lost is sent again, and applied once', async ({ page }) => {
    await signIn(page);
    const canvas = await openEditor(page, 'get-quote');

    // The first save reaches the server, but its answer never comes back.
    const sent: { batch: string; version?: number; repeated?: boolean }[] = [];
    await page.route('**/admin/editor/save', async (route) => {
        const batch = (route.request().postDataJSON() as { batch: string }).batch;
        const response = await route.fetch();
        const answer = (await response.json()) as { version: number; repeated?: boolean };
        sent.push({ batch, version: answer.version, ...(answer.repeated ? { repeated: true } : {}) });
        if (sent.length === 1) await route.abort('connectionreset');
        else await route.fulfill({ response });
    });

    await typeInto(page, canvas, 'hero.heading', `Results ${Date.now()}`);
    await expect(page.getByRole('alert')).toHaveText('Not saved yet: there is no connection. Trying again…', { timeout: 15_000 });
    await expect(saveStatus(page)).toHaveText('Saved. Not live yet.', { timeout: 30_000 });

    expect(sent).toHaveLength(2);
    expect(sent[1]?.batch).toBe(sent[0]?.batch);
    expect(sent[1]?.repeated).toBe(true);
    expect(sent[1]?.version).toBe(sent[0]?.version);
    await expect(page.getByRole('alert')).toBeHidden();
});

test('when two people change the same words, the second is asked which to keep', async ({ page, browser }) => {
    await signIn(page);
    const mine = await openEditor(page, 'get-quote');

    const other = await browser.newContext();
    const theirPage = await other.newPage();
    await signIn(theirPage);
    const theirs = await openEditor(theirPage, 'get-quote');

    const theirWords = `Their words ${Date.now()}`;
    await typeInto(theirPage, theirs, 'hero.lead', theirWords);
    await expect(saveStatus(theirPage)).toHaveText('Saved. Not live yet.', { timeout: 15_000 });

    await typeInto(page, mine, 'hero.lead', 'My words');
    const clash = page.getByRole('dialog', { name: 'Somebody else changed this at the same time' });
    await expect(clash).toBeVisible({ timeout: 15_000 });
    await expect(clash).toContainText('My words');
    await expect(clash).toContainText(theirWords);

    await clash.getByRole('button', { name: 'Keep theirs' }).click();
    await expect(clash).toBeHidden();
    await expect(mine.locator('[data-cms-path="hero.lead"]')).toHaveText(theirWords);
    await expect(saveStatus(page)).toHaveText('Saved. Not live yet.', { timeout: 15_000 });
    await other.close();
});

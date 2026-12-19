import { readFileSync, writeFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';

// Phase 1: a 50 MB video goes through the real "Pictures & files" screen: Livewire's temporary upload (its limit raised
// to the media limits), then MediaLibrary. The local editor comes from database/seeders/DatabaseSeeder.php
// (php artisan db:seed on the developer computer).

function localEditor(): { email: string; password: string } {
    const seeder = readFileSync('database/seeders/DatabaseSeeder.php', 'utf8');
    const match = seeder.match(/'Local Editor', '([^']+)', '([^']+)'/);
    if (!match?.[1] || !match[2]) throw new Error('The local editor is missing from DatabaseSeeder.php.');

    return { email: match[1], password: match[2] };
}

/** The prepared welcome video, padded to just under 50 MB with an MP4 "free" box, which players skip. */
function videoOf50Megabytes(path: string): number {
    const video = readFileSync('assets/video/dbaas-welcome.mp4');
    const padding = Buffer.alloc(50 * 1024 * 1024 - 4096 - video.length);
    padding.writeUInt32BE(padding.length, 0);
    padding.write('free', 4, 'latin1');
    writeFileSync(path, Buffer.concat([video, padding]));

    return video.length + padding.length;
}

test('an editor uploads a 50 MB video through Pictures & files', async ({ page }, testInfo) => {
    test.setTimeout(180_000);
    const path = testInfo.outputPath('welcome-50mb.mp4');
    const bytes = videoOf50Megabytes(path);
    expect(bytes).toBeGreaterThan(49 * 1024 * 1024);

    const editor = localEditor();
    await page.goto('/admin/login');
    await page.waitForFunction(() => 'Livewire' in window);
    await page.getByLabel('Email address').fill(editor.email);
    await page.getByRole('textbox', { name: 'Password' }).fill(editor.password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).toHaveURL(/\/admin$/, { timeout: 30_000 });

    await page.goto('/admin/pictures-and-files/upload');
    await expect(page.getByRole('heading', { name: 'Upload a file' })).toBeVisible();
    await page.waitForFunction(() => 'Livewire' in window);
    await page.locator('input[type="file"]').setInputFiles(path);
    await expect(page.getByText('Upload complete', { exact: true })).toBeVisible({ timeout: 120_000 });

    await page.getByLabel('Alt text').fill('Welcome to DBaaS Ltd (test video, 50 MB)');
    await page.getByRole('button', { name: 'Upload', exact: true }).click();

    await expect(page).toHaveURL(/\/admin\/pictures-and-files$/, { timeout: 120_000 });
    // A second run finds the same file already there and stores nothing new; the row is the same either way.
    const row = page.getByRole('row', { name: /welcome-50mb\.mp4/ });
    await expect(row).toContainText('Video');
    await expect(row).toContainText('50.0 MB');
});

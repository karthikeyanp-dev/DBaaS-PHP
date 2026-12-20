import { createHmac } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { expect, type FrameLocator, type Page } from '@playwright/test';

// What the browser tests share: the local editor of database/seeders/DatabaseSeeder.php (php artisan db:seed on the
// developer computer), signing in, and the editor with the page in its frame.

export function localEditor(): { email: string; password: string } {
    const seeder = readFileSync('database/seeders/DatabaseSeeder.php', 'utf8');
    const match = seeder.match(/'Local Editor', '([^']+)', '([^']+)'/);
    if (!match?.[1] || !match[2]) throw new Error('The local editor is missing from DatabaseSeeder.php.');

    return { email: match[1], password: match[2] };
}

/** The person only the password-reset test uses (see the seeder). */
export function resetTester(): { email: string; password: string } {
    const seeder = readFileSync('database/seeders/DatabaseSeeder.php', 'utf8');
    const match = seeder.match(/'Reset Tester', '([^']+)', '([^']+)'/);
    if (!match?.[1] || !match[2]) throw new Error('The reset tester is missing from DatabaseSeeder.php.');

    return { email: match[1], password: match[2] };
}

/** The local admin, with the authenticator app the browser-test site gives it (app/Console/Commands/ResetBrowserTestSite.php). */
export function localAdmin(): { email: string; password: string; secret: string } {
    const seeder = readFileSync('database/seeders/DatabaseSeeder.php', 'utf8');
    const match = seeder.match(/'Local Admin', '([^']+)', '([^']+)'/);
    const reset = readFileSync('app/Console/Commands/ResetBrowserTestSite.php', 'utf8');
    const secret = reset.match(/ADMIN_APP_SECRET = '([A-Z2-7]+)'/);
    if (!match?.[1] || !match[2] || !secret?.[1]) throw new Error('The local admin or its app secret is missing.');

    return { email: match[1], password: match[2], secret: secret[1] };
}

/** The code an authenticator app shows now for a Base32 secret (RFC 6238: SHA-1, 6 digits, 30 seconds). */
export function codeFor(secret: string, at: number = Date.now()): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';
    for (const letter of secret) bits += alphabet.indexOf(letter).toString(2).padStart(5, '0');
    const key = Buffer.from((bits.match(/.{8}/g) ?? []).map((byte) => parseInt(byte, 2)));

    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(at / 30_000)));
    const hash = createHmac('sha1', key).update(counter).digest();
    const offset = hash[hash.length - 1]! & 0xf;

    return ((hash.readUInt32BE(offset) & 0x7fffffff) % 1_000_000).toString().padStart(6, '0');
}

/** Signs in as the local admin, with the code of its app. */
export async function signInAsAdmin(page: Page): Promise<void> {
    const admin = localAdmin();
    await page.goto('/admin/login');
    await page.waitForFunction(() => 'Livewire' in window);
    await page.getByLabel('Email address').fill(admin.email);
    await page.getByRole('textbox', { name: 'Password' }).fill(admin.password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    // Six boxes, one digit each, sent as soon as the last is filled.
    const code = page.getByRole('textbox', { name: 'Enter the 6-digit code from the authenticator app' });
    await code.waitFor({ timeout: 30_000 });
    await code.pressSequentially(codeFor(admin.secret));
    await expect(page).toHaveURL(/\/admin$/, { timeout: 30_000 });
}

export async function signInAs(page: Page, person: { email: string; password: string }): Promise<void> {
    await page.goto('/admin/login');
    await page.waitForFunction(() => 'Livewire' in window);
    await page.getByLabel('Email address').fill(person.email);
    await page.getByRole('textbox', { name: 'Password' }).fill(person.password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).toHaveURL(/\/admin$/, { timeout: 30_000 });
}

export async function signIn(page: Page): Promise<void> {
    await signInAs(page, localEditor());
}

/** Opens the editor of a page and waits until the page in its frame can be edited. */
export async function openEditor(page: Page, slug: string): Promise<FrameLocator> {
    await page.goto(`/admin/editor?page=${slug}`);
    const canvas = page.frameLocator('iframe[title="The page you are editing"]');
    await expect(canvas.locator('[data-cms-editable]').first()).toBeVisible({ timeout: 30_000 });

    return canvas;
}

export function saveStatus(page: Page) {
    return page.getByTestId('save-status');
}

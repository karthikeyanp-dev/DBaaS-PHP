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

import { expect, test } from '@playwright/test';

// The imported pages with something to press (php artisan content:import): the team buttons and "Apply now" of
// Careers, "Request a copy" of Accreditations, and the questions that open without a script.

test('the team buttons of Careers show one team, and "Apply now" chooses the role on the CV form', async ({ page }) => {
    await page.goto('/careers');
    const board = page.locator('[data-job-board]');
    const roles = board.getByRole('listitem').filter({ has: page.locator('details') });
    const all = await roles.count();
    expect(all).toBeGreaterThan(1);

    const teams = board.getByRole('group');
    await expect(teams.getByRole('button', { name: 'All roles' })).toHaveAttribute('aria-pressed', 'true');
    await teams.getByRole('button', { name: 'Engineering' }).click();
    await expect(teams.getByRole('button', { name: 'Engineering' })).toHaveAttribute('aria-pressed', 'true');
    await expect(roles.filter({ visible: true })).toHaveCount(1);
    await expect(board.getByText('1 open role', { exact: true })).toBeVisible();

    await teams.getByRole('button', { name: 'All roles' }).click();
    await expect(roles.filter({ visible: true })).toHaveCount(all);

    const role = roles.filter({ hasText: 'Bid Writer' });
    await role.locator('summary').first().click();
    await role.getByRole('link', { name: 'Apply now' }).click();
    await expect(page).toHaveURL(/\/careers\?role=bid-writer#apply$/);
    await expect(page.getByLabel('Role', { exact: true })).toHaveValue('bid-writer');
    await expect(page.getByLabel('Role', { exact: true })).toBeFocused();

    // The same address, opened from elsewhere, chooses the role too.
    await page.goto('/careers?role=graphic-designer#apply');
    await expect(page.getByLabel('Role', { exact: true })).toHaveValue('graphic-designer');
});

test('"Request a copy" ticks the certificate on the request form', async ({ page }) => {
    await page.goto('/accreditations');
    await page.getByRole('link', { name: 'Request a copy' }).first().click();
    await expect(page.getByRole('checkbox', { name: 'ISO 9001 quality management' })).toBeChecked();
    await expect(page.getByRole('checkbox', { name: /ISO 14001/ })).not.toBeChecked();
});

test('questions open and close without a script', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto('/it-services');

    const questions = page.getByRole('main').locator('details');
    const second = questions.nth(1);
    await expect(questions.first()).toHaveAttribute('open', '');
    await expect(second).not.toHaveAttribute('open', '');
    await second.locator('summary').click();
    await expect(second).toHaveAttribute('open', '');
    await context.close();
});

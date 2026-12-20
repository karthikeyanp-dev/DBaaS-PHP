import { expect, test, type Page } from '@playwright/test';

// The cookie notice as a visitor meets it, on the prepared content: there from the first paint until they choose, with
// "Accept all" and "Reject all" alike, a settings window, the footer link to change their mind, and the one cookie
// the site sets. Every request to PHP takes seconds on the Docker stack under Windows, so loads wait longer.

const LOAD = { timeout: 30_000 };

async function consentCookie(page: Page): Promise<string | undefined> {
    return (await page.context().cookies()).find((cookie) => cookie.name === 'cookie_consent')?.value;
}

test('the notice shows until a choice is made, with both answers alike, and sets the one cookie', async ({ page }) => {
    await page.goto('/');
    const notice = page.getByRole('region', { name: 'Cookies on this site' });
    await expect(notice).toBeVisible();

    // The page itself set nothing.
    expect(await page.context().cookies()).toEqual([]);

    const accept = notice.getByRole('button', { name: 'Accept all' });
    const reject = notice.getByRole('button', { name: 'Reject all' });
    const look = async (button: typeof accept) =>
        button.evaluate((element) => {
            const style = getComputedStyle(element);
            return [style.backgroundColor, style.color, style.fontSize, style.fontWeight, style.paddingTop, style.paddingLeft, element.getBoundingClientRect().height];
        });
    expect(await look(accept)).toEqual(await look(reject));

    await reject.click();
    await expect(notice).toBeHidden();
    expect(await consentCookie(page)).toBe('v1.analytics:0.functional:0');
    const cookie = (await page.context().cookies()).find((each) => each.name === 'cookie_consent');
    expect(cookie?.sameSite).toBe('Lax');
    expect((cookie?.expires ?? 0) - Date.now() / 1000).toBeGreaterThan(181 * 24 * 60 * 60);

    await page.goto('/contact');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible(LOAD);
    await expect(notice).toBeHidden();
});

test('a choice in the settings window is kept, and taking one back reloads the page', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('button', { name: 'Choose cookies' }).click();
    const window = page.getByRole('dialog', { name: 'Your cookie choices' });
    await expect(window).toBeVisible();
    await expect(window.getByText('Always on', { exact: true })).toBeVisible();

    await window.getByRole('checkbox', { name: 'Analytics' }).check();
    await window.getByRole('button', { name: 'Save my choice' }).click();
    await expect(window).toBeHidden();
    await expect(page.getByRole('region', { name: 'Cookies on this site' })).toBeHidden();
    expect(await consentCookie(page)).toBe('v1.analytics:1.functional:0');

    // The footer link opens the window again, with the choice in it.
    await page.getByRole('contentinfo').getByRole('button', { name: 'Cookie settings' }).click();
    await expect(window.getByRole('checkbox', { name: 'Analytics' })).toBeChecked();
    await expect(window.getByRole('checkbox', { name: 'Extra features' })).not.toBeChecked();

    // Escape closes it without a change.
    await page.keyboard.press('Escape');
    await expect(window).toBeHidden();
    expect(await consentCookie(page)).toBe('v1.analytics:1.functional:0');

    await page.getByRole('contentinfo').getByRole('button', { name: 'Cookie settings' }).click();
    await window.getByRole('checkbox', { name: 'Analytics' }).uncheck();
    const reload = page.waitForEvent('framenavigated', LOAD);
    await window.getByRole('button', { name: 'Save my choice' }).click();
    await reload;
    expect(await consentCookie(page)).toBe('v1.analytics:0.functional:0');
});

test('a choice that cannot be read, or lacks a kind, is asked again', async ({ page }) => {
    for (const value of ['v1.analytics:1', 'v2.analytics:1.functional:1', 'nonsense']) {
        await page.context().addCookies([{ name: 'cookie_consent', value, url: 'http://localhost:8401' }]);
        await page.goto('/');
        await expect(page.getByRole('region', { name: 'Cookies on this site' })).toBeVisible();
    }

    await page.context().addCookies([{ name: 'cookie_consent', value: 'v1.analytics:1.functional:0', url: 'http://localhost:8401' }]);
    await page.goto('/');
    await expect(page.getByRole('region', { name: 'Cookies on this site' })).toBeHidden();
});

test.describe('without JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('there is no notice and no footer link, as nothing optional can load', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByRole('region', { name: 'Cookies on this site' })).toBeHidden();
        await expect(page.getByRole('button', { name: 'Cookie settings' })).toBeHidden();
    });
});

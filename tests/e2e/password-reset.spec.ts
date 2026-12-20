import { expect, test, type Page } from '@playwright/test';
import { resetTester, signInAs } from './support';

// The reset email, the way a person meets it: asked for on the real page, delivered under the site's normal queue
// settings (QUEUE_CONNECTION=database and no worker, as on the host), opened from the inbox, used once, and every
// older sign-in ended. Mailpit is the inbox (http://localhost:8027).
//
// Only the reset tester takes part (see the seeder): a reset signs a person out everywhere, and the other specs run at
// the same time with the local editor.

const MAILPIT = 'http://localhost:8027/api/v1';
const EMAIL_WITHIN_MS = 15_000;

type Message = { ID: string; Subject: string };

async function inboxOf(email: string): Promise<Message[]> {
    const answer = await fetch(`${MAILPIT}/search?query=${encodeURIComponent(`to:${email}`)}`);
    expect(answer.ok).toBe(true);
    const found = (await answer.json()) as { messages: Message[] };

    return found.messages;
}

async function emptyInboxOf(email: string): Promise<void> {
    const answer = await fetch(`${MAILPIT}/search?query=${encodeURIComponent(`to:${email}`)}`, { method: 'DELETE' });
    expect(answer.ok).toBe(true);
}

/** The reset link of the one email, as a path and query: the host name in an email is the site's own setting. */
async function linkOf(message: Message): Promise<string> {
    const answer = await fetch(`${MAILPIT}/message/${message.ID}`);
    const body = (await answer.json()) as { Text: string; HTML: string };
    const found = (body.Text + '\n' + body.HTML.replaceAll('&amp;', '&')).match(/https?:\/\/[^\s<>"')\]]+\/password-reset\/reset\?[^\s<>"')\]]+/);
    expect(found, 'the email holds a reset link').not.toBeNull();
    const link = new URL(found![0]);

    return link.pathname + link.search;
}

async function askForReset(page: Page, email: string): Promise<void> {
    await page.goto('/admin/password-reset/request');
    await page.waitForFunction(() => 'Livewire' in window);
    await page.getByLabel('Email address').fill(email);
    await page.getByRole('button', { name: 'Send email' }).click();
}

async function chooseNewPassword(page: Page, link: string, password: string): Promise<void> {
    await page.goto(link);
    await page.waitForFunction(() => 'Livewire' in window);
    await page.getByRole('textbox', { name: 'Password', exact: true }).fill(password);
    await page.getByRole('textbox', { name: 'Confirm password', exact: true }).fill(password);
    await page.getByRole('button', { name: 'Reset password' }).click();
}

test('a person who forgot their password gets one email, sets a new password once, and is signed out everywhere', async ({ browser }) => {
    test.setTimeout(120_000);

    const person = resetTester();
    const newPassword = 'a-brand-new-password-for-the-test';
    await emptyInboxOf(person.email);

    // Signed in on another computer.
    const elsewhere = await browser.newContext();
    const elsewherePage = await elsewhere.newPage();
    await signInAs(elsewherePage, person);

    // On this computer: ask for the email on the real page.
    const here = await browser.newContext();
    const herePage = await here.newPage();
    await askForReset(herePage, person.email);
    await expect(herePage.getByText("If your account doesn't exist, you will not receive the email.")).toBeVisible({ timeout: 60_000 });

    // The email arrives by itself, without anybody running a queue worker, within seconds of the page's answer, and
    // only once. (The wait is counted from the answer: a cold local server takes a while to draw the page itself.)
    const answered = Date.now();
    await expect.poll(async () => (await inboxOf(person.email)).length, { timeout: EMAIL_WITHIN_MS, intervals: [250] }).toBe(1);
    console.log(`The reset email arrived ${Date.now() - answered} ms after the page answered.`);
    await herePage.waitForTimeout(3_000);
    const inbox = await inboxOf(person.email);
    expect(inbox).toHaveLength(1);
    const link = await linkOf(inbox[0]!);

    // The link changes the password.
    await chooseNewPassword(herePage, link, newPassword);
    await expect(herePage).toHaveURL(/\/admin\/login/, { timeout: 30_000 });

    // The sign-in on the other computer has ended.
    await elsewherePage.goto('/admin');
    await expect(elsewherePage).toHaveURL(/\/admin\/login/);

    // The same link does nothing a second time.
    const later = await browser.newContext();
    const laterPage = await later.newPage();
    await chooseNewPassword(laterPage, link, 'another-password-that-must-not-be-taken');
    await expect(laterPage.getByText('This password reset token is invalid.')).toBeVisible({ timeout: 30_000 });
    await expect(laterPage).not.toHaveURL(/\/admin$/);

    // Only the new password works.
    await signInAs(laterPage, { email: person.email, password: newPassword });

    await Promise.all([elsewhere.close(), here.close(), later.close()]);
});

test('an address nobody has gets no email and the same answer', async ({ browser }) => {
    const nobody = 'nobody-has-this@dbaas.test';
    await emptyInboxOf(nobody);

    const context = await browser.newContext();
    const page = await context.newPage();
    await askForReset(page, nobody);
    await expect(page.getByText("If your account doesn't exist, you will not receive the email.")).toBeVisible({ timeout: 30_000 });

    await page.waitForTimeout(3_000);
    expect(await inboxOf(nobody)).toHaveLength(0);

    await context.close();
});

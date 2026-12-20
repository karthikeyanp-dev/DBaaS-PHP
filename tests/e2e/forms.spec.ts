import { readFile } from 'node:fs/promises';
import { expect, test, type Page } from '@playwright/test';
import { signInAsAdmin } from './support';

// The forms the way a visitor meets them, on the prepared pages: checked in the browser first, sent without leaving the
// page, and in the inbox (Mailpit, http://localhost:8027) within seconds. Without JavaScript they work too: the page
// comes back with its answer. The browser-test site has no Turnstile keys (docs/decisions.md, 21 Dec 2026).
//
// Every test sends from the same address, and five valid forms in ten minutes is the limit: these send four. A request
// to PHP takes seconds on the Docker stack under Windows, so the answer is waited for longer than a click.

const ANSWER = { timeout: 30_000 };

const MAILPIT = 'http://localhost:8027/api/v1';

type Message = { ID: string; Subject: string; To: { Address: string }[] };

async function inboxOf(email: string): Promise<Message[]> {
    const answer = await fetch(`${MAILPIT}/search?query=${encodeURIComponent(`to:${email}`)}`);
    expect(answer.ok).toBe(true);

    return ((await answer.json()) as { messages: Message[] }).messages;
}

/** An address of its own for each run, so that its emails can be told apart. */
const visitor = (name: string): string => `${name}.${Date.now()}@example.com`;

const pdf = Buffer.from('%PDF-1.7\n1 0 obj\n<<>>\nendobj\nxref\n0 1\ntrailer\n<<>>\nstartxref\n9\n%%EOF\n');

async function fillContact(page: Page, email: string): Promise<void> {
    await page.locator('#f-contact-firstName').fill('Ada');
    await page.locator('#f-contact-lastName').fill('Lovelace');
    await page.locator('#f-contact-email').fill(email);
    await page.locator('#f-contact-serviceArea').selectOption('IT services');
    await page.locator('#f-contact-message').fill('We would like a new server.');
    await page.locator('#f-contact-consent').check();
}

test('the contact form names every problem, leads to each field, and is sent to the team and the visitor', async ({ page }) => {
    const email = visitor('ada');
    await page.goto('/contact');
    const form = page.locator('form#f-contact');
    const summary = form.locator('[data-form-summary]');

    let posted = 0;
    page.on('request', (request) => {
        if (request.method() === 'POST') posted++;
    });

    // Nothing filled in: every problem at once, and nothing sent.
    await form.getByRole('button', { name: 'Send enquiry' }).click();
    await expect(summary).toBeFocused();
    await expect(summary).toContainText('There is a problem');
    await expect(summary.getByRole('link')).toHaveText([
        'Please complete "First name".',
        'Please complete "Email".',
        'Please choose an option for "Service".',
        'Please complete "Tell us about your project".',
        'Please tick this box to continue.',
    ]);
    const firstName = page.locator('#f-contact-firstName');
    await expect(firstName).toHaveAttribute('aria-invalid', 'true');
    await expect(firstName).toHaveAccessibleDescription('Error: Please complete "First name".');
    expect(posted).toBe(0);

    // A problem in the summary leads to its field.
    await summary.getByRole('link', { name: 'Please choose an option for "Service".' }).click();
    await expect(page.locator('#f-contact-serviceArea')).toBeFocused();

    // A field that was wrong is looked at again as it changes.
    await firstName.fill('Ada');
    await expect(firstName).not.toHaveAttribute('aria-invalid');
    await expect(page.locator('#f-contact-firstName-error')).toHaveCount(0);

    await page.locator('#f-contact-email').fill('ada@');
    await form.getByRole('button', { name: 'Send enquiry' }).click();
    await expect(summary.getByRole('link').first()).toHaveText('Please enter a valid email address, for example name@example.com.');

    await fillContact(page, email);
    await form.getByRole('button', { name: 'Send enquiry' }).click();

    const done = form.locator('[data-form-done]');
    await expect(done).toBeVisible(ANSWER);
    await expect(done).toBeFocused();
    await expect(done).toContainText('Thank you. Your enquiry has been submitted successfully.');
    await expect(form.locator('[data-form-body]')).toBeHidden();
    expect(new URL(page.url()).pathname).toBe('/contact');

    await expect.poll(async () => (await inboxOf(email)).map((message) => message.Subject), ANSWER).toEqual(['We have received your enquiry']);
    await expect
        .poll(async () => (await inboxOf('admin@dbaasltd.com')).some((message) => message.Subject === 'New contact enquiry from Ada Lovelace'), ANSWER)
        .toBe(true);
});

test('a CV is sent with its file, and an admin finds it under Enquiries and downloads it', async ({ page }) => {
    // A visitor, the inbox and an admin with the code step: three times the usual time.
    test.slow();
    const email = visitor('cv');
    await page.goto('/careers');
    const form = page.locator('form#f-cv');

    await page.locator('#f-cv-fullName').fill('Ada Lovelace');
    await page.locator('#f-cv-email').fill(email);
    await page.locator('#f-cv-cv').setInputFiles({ name: 'cv.txt', mimeType: 'text/plain', buffer: Buffer.from('Ada Lovelace') });
    await form.getByRole('button', { name: 'Send my CV' }).click();
    await expect(form.locator('[data-form-summary]')).toContainText('Please attach a PDF, DOC or DOCX file.');

    await page.locator('#f-cv-cv').setInputFiles({ name: 'Ada Lovelace CV.pdf', mimeType: 'application/pdf', buffer: pdf });
    await expect(page.locator('#f-cv-cv-error')).toHaveCount(0);
    await form.getByRole('button', { name: 'Send my CV' }).click();

    await expect(form.locator('[data-form-done]')).toBeFocused(ANSWER);
    await expect.poll(async () => (await inboxOf(email)).length, ANSWER).toBe(1);

    await signInAsAdmin(page);
    await page.goto('/admin/enquiries');
    await page.getByText(email).click();
    await expect(page).toHaveURL(/\/admin\/enquiries\/[0-9A-Z]{26}$/, ANSWER);
    await expect(page.getByText('Ada Lovelace CV.pdf')).toBeVisible();

    const download = page.waitForEvent('download');
    await page.getByRole('link', { name: 'Download the CV' }).click();
    const file = await download;
    expect(file.suggestedFilename()).toBe('Ada Lovelace CV.pdf');
    expect(await readFile(await file.path())).toEqual(pdf);
});

test('a certificate sent by WhatsApp needs a phone number', async ({ page }) => {
    await page.goto('/accreditations');
    const form = page.locator('form#f-certificate-request');

    await page.locator('#f-certificate-request-fullName').fill('Ada Lovelace');
    await page.locator('#f-certificate-request-email').fill(visitor('certificate'));
    await page.locator('#f-certificate-request-organisation').fill('Acme Ltd');
    await page.locator('#f-certificate-request-industry').selectOption({ index: 1 });
    await page.locator('#f-certificate-request-certificates').check();
    await form.getByRole('radio', { name: 'WhatsApp' }).check();
    await page.locator('#f-certificate-request-confirmation').check();
    await form.getByRole('button', { name: 'Submit request' }).click();

    await expect(form.locator('[data-form-summary]')).toContainText('Please enter a phone number so we can reply by WhatsApp.');
    const phone = page.locator('#f-certificate-request-phone');
    await expect(phone).toHaveAttribute('aria-invalid', 'true');

    // Choosing email instead takes the problem away.
    await form.getByRole('radio', { name: 'Email' }).check();
    await expect(phone).not.toHaveAttribute('aria-invalid');

    await form.getByRole('radio', { name: 'WhatsApp' }).check();
    await phone.fill('+44 7700 900123');
    await form.getByRole('button', { name: 'Submit request' }).click();
    await expect(form.locator('[data-form-done]')).toBeVisible(ANSWER);
});

test.describe('without JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('the page comes back with the problems and what was typed, and then with the thanks', async ({ page }) => {
        const email = visitor('nojs');
        await page.goto('/contact');
        const form = page.locator('form#f-contact');

        // The browser's own check is the first: the summary is the server's.
        await page.locator('#f-contact-firstName').fill('Ada');
        await page.locator('#f-contact-email').fill(email);
        await page.locator('#f-contact-serviceArea').selectOption('IT services');
        await page.locator('#f-contact-message').fill('x'.repeat(10));
        await page.locator('#f-contact-consent').check();
        await page.locator('#f-contact-phone').fill('12');
        await form.getByRole('button', { name: 'Send enquiry' }).click();

        await expect(page).toHaveURL(/\/contact#f-contact$/, ANSWER);
        await expect(form.locator('[data-form-summary]')).toBeVisible();
        await expect(form.locator('[data-form-summary]').getByRole('link')).toHaveText(['Please enter a valid phone number, for example +44 1632 960123.']);
        await expect(page.locator('#f-contact-firstName')).toHaveValue('Ada');
        await expect(page.locator('#f-contact-consent')).toBeChecked();

        await page.locator('#f-contact-phone').fill('+44 1632 960123');
        await form.getByRole('button', { name: 'Send enquiry' }).click();
        await expect(form.locator('[data-form-done]')).toBeVisible(ANSWER);
        await expect(form.locator('[data-form-body]')).toBeHidden();
        await expect.poll(async () => (await inboxOf(email)).length, ANSWER).toBe(1);
    });
});

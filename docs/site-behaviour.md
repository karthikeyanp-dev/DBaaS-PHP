# Site behaviour: forms, email, search, SEO and settings

How the parts behave that a mockup cannot show. Settled and tested in the earlier project, written down here on 15 Dec 2026 so
that this folder can stand on its own. The reasons are in `docs/decisions.md`, the field names in `docs/content-model.md`.
Labels, choices and messages are content: they are in `site-content.json` under `wording.forms` and `wording.emails`.

## Forms

The form and its check are built from the same description, so they cannot disagree. The kind of form is fixed by the server
action and never read from the request.

### Fields

Contact and quote. "Both" means required in both forms.

| Field | Label in `wording.forms.contact` | Kind, most characters | Required |
| --- | --- | --- | --- |
| `firstName` | `firstName` | one line, 80 | both |
| `lastName` | `lastName` | one line, 80 | no |
| `email` | `email` | email, 254 | both |
| `phone` | `phone` | phone, 30 | quote |
| `company` | `company` | one line, 150 | quote |
| `country` | `country` | choice: `countryOptions` | quote |
| `serviceArea` | `serviceArea` | choice: `wording.serviceCategories` | both |
| `service` | `specificService` | choice: every published service by name, then `forms.otherOption` | quote |
| `message` | `message`, hint `messageHint` | several lines, 1,000 | both |
| `attachment` | `attachment` | file | no |
| `consent` | the form section's `consentLabel`, else `consentLinks.consentIntro`, followed by the policy links | tick box | when shown |

Certificate request.

| Field | Label in `wording.forms.certificateRequest` | Kind, most characters | Required |
| --- | --- | --- | --- |
| `fullName` | `fullName` | one line, 120 | yes |
| `email` | `workEmail` | email, 254 | yes |
| `phone` | `phone` | phone, 30 | only when the chosen delivery contains "WhatsApp" |
| `organisation` | `organisation` | one line, 150 | yes |
| `industry` | `industry` | choice: `industryOptions` | yes |
| `isoStatus` | `isoStatus` | choice: `isoStatusOptions` | no |
| `certificates` | `certificates` | several: certificates of kind `iso` and `security`, as "ISO 9001 quality management" | yes, at least one |
| `delivery` | `delivery` | choice: `deliveryOptions` | no |
| `confirmation` | the section's `consentLabel` | tick box: the details are accurate. Stored as that, not as consent | when shown |

CV.

| Field | Label in `wording.forms.cv` | Kind, most characters | Required |
| --- | --- | --- | --- |
| `fullName` | `fullName` | one line, 120 | yes |
| `email` | `email` | email, 254 | yes |
| `role` | `role`, first choice `roleAny` | choice: open vacancies | no |
| `expertise` | `expertise` | several: `expertiseOptions` | no |
| `cv` | `cv` | file | yes |
| `consent` | the section's `consentLabel` | tick box | when shown |

The CV and certificate forms also show a line that links to the privacy policy (`consentLinks.privacyNote`).

### Rules for every field

- A field with an empty label, or a choice without options, is not shown, and whatever is sent for it is dropped. First name,
  full name, email and the CV file are always asked for, so the editor must not let their labels be emptied.
- One-line values: control characters and line breaks become one space, so a value can never add a mail header. Messages keep
  their line breaks. A line break counts as one character.
- A choice that is not in the list is refused. Values are trimmed before they are checked.
- A phone number has 7 to 20 digits, with spaces, `+ ( ) . - /` and an ending such as "ext 12" allowed.
- One message per field. Every problem shows at once, the file included. `{field}`, `{max}` and `{min}` in messages are filled in.
- If a vacancy closed after the page was opened, the role is still taken and kept by its name. One that never was is refused.

### Files

PDF, DOC and DOCX, 5 MB at most. Check the size first, then the extension, then the content, which must match the extension:

- PDF: starts with `%PDF-` and has `xref` and `%%EOF` in the last 1,024 bytes.
- DOC: a compound file with a `WordDocument` stream (so not an old Excel or PowerPoint file), and without `_VBA_PROJECT` (macros).
- DOCX: a ZIP with `[Content_Types].xml` and `word/document.xml`, and without `word/vbaProject.bin` (macros).

The stored name has no path, no control characters and none of `\ / : * ? " < > |`, and is at most 100 characters. If saving
the enquiry fails, the stored file is removed again.

### What an enquiry stores

Kind, status, name, email, phone, company, country, service area and specific service (as the words the visitor saw), message,
industry, ISO 27001 status, certificates, delivery, role, expertise, whether the tick box was ticked and what it meant, the
file, the page it was sent from, internal notes, and when. Statuses: new and handled for enquiries; new, reviewing and closed
for CVs. The page comes from the Referer header, only if it is on this site, as a path without query string. The visitor's
address is not stored.

### Visitor address and rate limit

Five valid submissions per address in ten minutes, in memory, for at most 10,000 addresses. The address is the last entry of
X-Forwarded-For or the header named in `CLIENT_IP_HEADER`. An IPv6 address counts by its first 64 bits. When no address can be
read, all visitors share one limit and a warning is logged once.

### Turnstile

Token field `cf-turnstile-response`, verified on the server with a 5 second limit. Without a secret key the check is skipped
outside production and every form is refused in production. The honeypot field is called `website`.

## Email

Two emails per form: one to the team, one to the visitor. Both as plain text and HTML, with the header
`Auto-Submitted: auto-generated`.

- **To the team:** to `site.formRecipients`, with the visitor as reply-to. The subject has `{name}`. It lists the fields in form
  order with the labels of the form, then the page, the note about an attached file, the message, and a link to the enquiry in
  the CMS. No recipient: no email, the enquiry is only stored, and that is logged.
- **To the visitor:** the greeting (`{name}`), the text and the sign-off (`{company}`), with the public address as reply-to. Not
  sent when its subject or text is empty. A name is left out when it looks like a link or is longer than 80 characters.
- Placeholders are filled in one pass, so a value that contains `{company}` stays as it is. Subjects are one line, 200
  characters at most.
- Connection limits of 10 seconds. The sender comes from `SMTP_FROM`.

## Search

- At least 2 letters or digits, at most 100 characters. Capitals, curly quotes and "&" or "and" make no difference. Every word
  must be found.
- Order, best first: the phrase in the title; every word in the title; words that start a word of the title; parts of the title;
  the name of a vacancy or certificate shown on the page; the title or description; the phrase in the text; whole words in the
  text; starts of words; parts of words. Equal results: pages, then services, then policies, then A to Z.
- A page appears once. At most 30 results, each with about 160 characters around the best match.
- Only text that visitors can read is searched, published versions only. Vacancies and certificates count for the page that
  shows them, so a closed vacancy is gone at once.

## Pages, breadcrumbs and SEO

- `seo.title` is used as it is. Without one: the page title plus `site.defaultSeo.titleSuffix`.
- Description: `seo.description`, else the page's own introduction (whole sentences up to 160 characters, for a policy its first
  paragraph of 60 characters or more), else `site.defaultSeo.description`.
- Share picture: `seo.image`, else the hero picture or video poster, else `site.defaultSeo.image`. It is sent as a JPEG of 1280 px
  at most; a drawing (SVG) is skipped.
- Every page has a canonical address, Open Graph tags (`en_GB`) and schema.org Organization data, built from `site` only.
- Breadcrumbs: home, then the parents of the page; for a service the hub of its category (`it` is /it-services, `web` is
  /website-services, `company` has none); for a policy "Policies" without a link. The home page has none.
- Policies: the "On this page" list comes from the h2 headings of the text. Dates are shown as "15 September 2025", in London
  time. The other policies come from `menu.policyLinks`.
- Redirects match the exact address, capitals included, and keep the query string unless the target has its own. One that would
  lead to itself is ignored. A trailing slash makes no difference.

## Header, footer and cookies

- The top bar needs an email address, a phone number and a phone link. The phone bar needs the call label, the phone link and the
  quote link. A menu item whose page is not published disappears.
- The cookie notice needs all its words except the text of the choices, "Always on" and the link to the policy. While one is missing,
  or when no optional kind has a name, there is no notice and nothing optional is loaded.
- The cookie `cookie_consent` holds, for example, `v1.analytics:1.functional:0`, for 182 days. A value that cannot be read, or a
  kind of cookie that was added later, makes the bar appear again.

## Environment settings

All of them are in `.env.example`, with what they do.

The PHP column was added on 19 Dec 2026 for `DBaaS-PHP`, whose `.env.example` uses those names; on the host its `.env` is
`dbaas/data/.env`, outside the document root. Where this page names a setting elsewhere (such as `SMTP_FROM` under
"Email"), the PHP version uses the setting in this column.

| Setting (Next.js version) | PHP version | For |
| --- | --- | --- |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM` | `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME` (`smtp`, or `smtps` for TLS from the start), `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` | Email. Without a host nothing is sent. Local: Mailpit, `localhost` and 1026 (PHP version: `mailpit` and 1025 inside Docker, inbox on 8027). |
| `NEXT_PUBLIC_TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Turnstile. Both or neither, read when the site runs. Cloudflare publishes test keys for local work. |
| `CLIENT_IP_HEADER` | `CLIENT_IP_HEADER` | The visitor's address behind Cloudflare (`cf-connecting-ip`) or Front Door (`x-azure-clientip`). PHP version: empty means the server's own visitor address; Cloudflare is the only proxy foreseen. |
| `AZURE_STORAGE_CONNECTION_STRING`, `AZURE_STORAGE_CONTAINER_MEDIA`, `AZURE_STORAGE_CONTAINER_PRIVATE` | Not used | Files on Azure. Empty locally: files are stored on disk. PHP version: always on disk, public files in `public_html/media/`, private ones in `dbaas/data/storage/app/private/`. |
| `LOCAL_FILES_DIR` | Not used | The folder for files on disk. Without it and without Azure, uploads stop when `SITE_ENV` is `production`. PHP version: the folders follow from `dbaas/current.php`. |
| `SITE_ENV` | `SITE_ENV` | `production` for the live website, open to search engines; anything else (staging) keeps every page out of them. |
| `NEXT_PUBLIC_SITE_URL` | `APP_URL` | The website's own address, without a slash at the end. |
| (none) | `APP_KEY`, `APP_ENV`, `APP_DEBUG` | Laravel's own. `APP_KEY` is made on the developer computer; `APP_ENV` is `production` and `APP_DEBUG` false on the host, staging included. |
| `DATABASE_URL` | `DB_CONNECTION` (`mysql` or `mariadb`), `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | The database. On cPanel the host is usually `localhost`, and names carry the account's prefix. |
| (none) | `BACKUP_DESTINATION`, `BACKUP_HOST`, `BACKUP_PORT`, `BACKUP_USERNAME`, `BACKUP_PASSWORD`, `BACKUP_PATH`, `BACKUP_ARCHIVE_PASSWORD` | The nightly backup, sent off the server and encrypted. The final names follow the destination chosen in the hosting trial. |
| (none) | `INSTALL_ADMIN_EMAIL` | Only for the one-time install job, which invites the first admin; removed afterwards. |

## Response headers

`X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN`,
`Permissions-Policy` with camera, microphone, location, payment and USB off, and the content policy
`base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'`. In production also
`Strict-Transport-Security: max-age=31536000`, without subdomains.

## Speed limits for CI

Lighthouse on /, /it-services, /it-managed-services, /careers and /contact: phone profile, three runs, the middle one counts,
on a build with `SITE_ENV=production` (any other build is hidden from search engines and fails the SEO score). Fails below 90
for performance and 95 for accessibility and SEO, above 2 s LCP, 0.02 layout shift, 600 KB or 30 requests.

# Prompt for the next session

Start the session in `D:\Workspace\Development\DBaaS-PHP` and type: **"Read docs/next-session-prompt.md and do what it
says."** Everything below the line is the prompt. When a phase is finished, update "Where things stand", "What Phase 4
built" (rename it) and "Do now", so that the next session can start the same way.

---

We are building the DBaaS Ltd website with our own click-to-edit CMS in this folder, in PHP and MySQL, so that it runs on the
client's own cPanel hosting without SSH, Composer or Node on the server. It is the same website and CMS as the Next.js version
in `D:\Workspace\Development\DBaaS-Site`, built again from scratch: never change that folder and never copy its code. The
client's staff are not technical: they open their real page, click what they want to change, change it and press Publish.
Every word, picture, link, card, section, menu item and setting must be editable.

**Read first, in full:** `CLAUDE.md`, `docs/decisions.md`, `BUILD-PLAN.md`, `docs/open-questions.md`, `design/README.md`.
**Read when you need them:** `docs/content-model.md` (every field; the table at its top says what has another name in the
CMS), `docs/site-behaviour.md`, `content/README.md`, `deploy/trial/README.md`, the mockup and screenshot of what you build,
and, for behaviour only, the `DBaaS-Site` files that `BUILD-PLAN.md` names under "What is reused" (the templates and the
import are the ones that matter now).

## Where things stand

- **Phases 0 and 1 are done** and committed on `main` (19 and 20 Dec 2026). Phase 1 was approved at review on 20 Dec 2026.
  The remote `origin` is on GitHub: push `main` after every commit.
- **Phases 2, 3 and 4 are built and committed on `main`** (20 and 21 Dec 2026), **ahead of the hosting trial**, on the
  developer computer only (Arwin's choice, in `docs/decisions.md`). Phase 3 was approved at review on 21 Dec 2026.
  **None of them is done until it has been tried on the host** ("Still to do on the host" below). Phase 4 waits for my
  review.
- **The hosting trial has not run on the client's account,** and nothing has run on the host. That needs the client's
  permission and access, which Arwin is arranging (`docs/open-questions.md`). Never touch the client's hosting without my
  go-ahead.
- `npm run check` passes: Pint, Larastan level 8, the Pest tests on MariaDB 10.11 and again on MySQL 8.4, the TypeScript
  check and the Vite build. `npm run test:e2e` passes in Chromium on the browser-test site, including every address and
  every width from 320 to 1920 px on all 42 pages, the four forms, the cookie notice, search, SEO, headers, axe-core's
  WCAG 2.1 AA rules on every kind of page and the page weight on a phone.
- **The local site on 8400 holds the full prepared content** (rebuilt on 20 Dec 2026 with my go-ahead). The local admin sets
  up an authenticator app again at the first sign-in. Rebuilding it again still needs my yes. The browser-test site on 8401
  is rebuilt by every `npm run test:e2e`.
- The decisions of Phases 2 to 4 are in `docs/decisions.md` under "20 Dec 2026: Phase 2, proof of the editor", "20 Dec
  2026: Phase 3, the whole website" and "21 Dec 2026: Phase 4, forms, enquiries and site features".

## What Phase 4 built (checked in the code)

| Part | Where |
| --- | --- |
| Forms | A form is sent to the page that shows it (`App\Http\Controllers\Site\FormController`, `POST /` and `POST /<address>`). `App\Forms\TakeForm` runs the checks in order: origin, honeypot, fields and file (`FormCheck`, `FormFile`, `CompoundFile` for `.doc`), rate limit (`FormLimit`, `VisitorAddress`), Turnstile (`Turnstile`), then saves the enquiry with its delivery rows. `FormAnswer` is what it came to; without JavaScript the page is drawn again with it |
| Emails | `App\Forms\FormEmails` (team and visitor, plain text and HTML), `App\Forms\Deliveries` (one try after the answer, then `routes/console.php` every minute from cron), `App\Models\Submission`, `Delivery`, `PrivateFile` |
| Browser | `resources/js/forms.ts`: the same checks as the server, an error summary with links, Turnstile loaded on first contact with a form |
| Enquiries | `app/Filament/Resources/Enquiries/` (list and one enquiry, admins only, `App\Policies\SubmissionPolicy`), `App\Http\Controllers\Admin\EnquiryFileController` (download, logged in `audit_log` through `App\Models\AuditEntry`), `App\Filament\Widgets\FailedEmails` |
| Search | `App\Cms\Search` (words, ranking, excerpt), `App\Http\Controllers\Site\SearchController`, `resources/views/site/search.blade.php`; `GoLive` writes rows for the vacancies and certificates a page shows; the magnifying glass in `components/site/header.blade.php` |
| Cookies | `App\Cms\CookieNotice`, `components/site/cookie-notice.blade.php` (with its small script before the first paint), `resources/js/cookies.ts` (window, footer link, `consent()` and the `cookie-consent` event) |
| SEO | `App\Cms\Seo` (every head), `App\Media\ShareFiles` (share JPEG and tab PNG), `App\Http\Controllers\Site\SiteFilesController` (`robots.txt`, `sitemap.xml`), the head in `components/site/layout.blade.php` |
| Headers | `App\Http\Middleware\SecurityHeaders` on every answer; `PageCache::rules()` sends the same for kept pages; `vite.config.ts` writes `public/build/.htaccess` (a year's cache, `nosniff`) |
| Tests | Feature: `Forms/TakeFormTest`, `FormGuardsTest`, `DeliveriesTest`, `Admin/EnquiriesTest`, `Site/SearchTest`, `CookieNoticeTest`, `SeoTest`. e2e: `forms.spec.ts` (all four forms to Mailpit, the CV downloaded by an admin), `search.spec.ts`, `cookies.spec.ts`, `seo.spec.ts`, `accessibility.spec.ts` (axe-core), `speed.spec.ts` (weight, requests and layout shift on a phone) |

## Still to do on the host (Phases 2, 3 and 4)

Run the tests there; run `content:import`; publish from the editor and measure the time until a visitor sees the change;
check that the page cache's `.htaccess` rules work on its Apache or LiteSpeed (with the security headers), and those of
`public/build/`; time a page that is drawn and one that is kept; ask for a password reset and see the email arrive within
seconds; and see whether autosave feels quick. For Phase 4: send all four forms on staging with the client's SMTP,
Turnstile keys and recipients, measure the time to the inbox (cron every minute?), download a CV as an admin and see that
an editor cannot, check the share JPEG, the tab PNG and `robots.txt` there, and run the public-site part of the BRD
checklist (section 15). *Done when* **you, and ideally someone from the client, try it on the host and say it is easy.**
Then the estimate is done again.

## Phase 5: Full page editor (`BUILD-PLAN.md`, Phases, 5)

- Gallery; add, drag, copy, hide and delete sections; section options.
- Menu and footer: the outline window for the main menu, the rest in place.
- Long text with Lexical, loaded only when a page has one, stored as our own tree, never HTML.
- Pages screen in Filament: add, copy, delete to the bin, restore, remove for good (admins).
- Address change: draft and live address, reserved addresses, an automatic redirect at Publish.
- Search-result preview; publish checks (the warnings of the Next.js version's `src/cms/warnings.ts`, for behaviour only);
  History and restore; two people on one page.

Tests: the old address answers until Publish, the new one only after it, then one 301; one person edits while another
deletes; undo after somebody else's change; a page and the menu published from a stale Publish window; an editor's rights
on a page brought back from the bin.

*Done when* any page can be rebuilt from a blank one without a developer.

## Things to know

- **PHP runs only in the `app` container:** `docker compose exec app composer …`, `docker compose exec app php artisan …`.
  `vendor/` is in this folder. In Git Bash put `MSYS_NO_PATHCONV=1` in front when an argument is a container path.
- **Run artisan commands that write files as the web server's user,** `docker compose exec -u www-data app php artisan …`
  (for `tinker` add `-e HOME=/tmp`, and in Git Bash `MSYS_NO_PATHCONV=1` in front, or psysh makes a folder named
  `C:` inside this one). A folder or file made by root in `.local/data/storage` or the page cache cannot be
  written by Apache afterwards: on 20 Dec 2026 a root-owned `storage/framework/page-cache` stopped publishing ("The page
  cache could not be locked") and a root-owned `laravel.log` would have stopped error logging. Pest runs as root but only
  appends to files that exist.
- **Node runs on Windows** (`npm run build`, `npm run test:e2e`). `npm run check` runs everything; use it before saying a step
  is done.
- **Public pages stay cookie-free** (`routes/site.php`, `site` group). The editor and admin use `web`. Admin addresses outside
  Filament go in `routes/web.php` inside the `admin` group, which signs out stale, switched-off and unfinished sessions and
  answers JSON requests with 401 or 403.
- **Filament's own CSS and JS** are copied into `public/` by `composer install` (`filament:upgrade`) and are not in Git.
- **Local people:** `docker compose exec app php artisan db:seed` (local only) makes an admin and an editor; their sign-in is in
  `database/seeders/DatabaseSeeder.php`. The local admin already has an authenticator app: its secret is only in the local
  database, so in a browser either sign in as the editor or work out the current code in the container from that secret.
- **The Docker stack is slow:** a Livewire request can take several seconds. Give Playwright waits room, and wait for
  `window.Livewire` before typing into a Filament form.
- **Browser tests run on their own site,** http://localhost:8401 (`app-e2e`, database `dbaas_e2e`), which every
  `npm run test:e2e` empties and fills again (`tests/e2e/reset.ts`, `php artisan e2e:reset`). Set `E2E_BASE_URL` to skip
  the reset when running a few tests again. The editor's tests publish only the Contact page and run one after another.
- **The editor's tests are slow here** (signing in takes about 12 seconds): they have two minutes each.
- **Pictures and files:** `GoLive` refuses a draft whose pictures or files are not in Pictures & files or are of the wrong
  kind. Every new field or rich text (Lexical) that can hold a picture or a link to a file must be found by
  `App\Cms\FileReferences`, or it escapes the check. Whatever replaces a file's current version must take the same lock
  as an upload (`media-upload:<sha256>`, `MediaLibrary`).
- **Mockups are content-box, our CSS is border-box** (`docs/decisions.md`, Phase 3): a padded column in a mockup is wider
  than its `flex-basis` says. Compare with `design/screenshots/` at the mockup's own width before changing sizes.
- **Pages that are drawn are slow on the Docker stack** (about 6 s each, kept pages at once). Ask for many pages a few at
  a time, as `addresses.spec.ts` does, and do not run `npm run check` and Playwright at the same time.
- **Composer scripts may run 20 minutes** (`process-timeout` in `composer.json`): `composer check` takes about 10.
- **Reset Tester** (`reset-tester@dbaas.test`, in the seeder) is only for `password-reset.spec.ts`: a reset signs a person
  out everywhere, which would end the local editor's session in the other specs. The test changes that password, so run it
  again only after a reset of the browser-test site (not with `E2E_BASE_URL`).
- **No symlinks** on cPanel: public files are written straight into the document root (`public_path()`).
- Larastan runs at level 8: Filament resources and Eloquent models may need generic annotations.
- `composer.json` pins PHP 8.3.0: no PHP 8.4 functions (`array_all`, `array_find`) and no packages that need 8.4.
- Mail from the app lands in Mailpit, http://localhost:8027.
- Files go into Git with LF line endings. Before committing, `git ls-files --eol | grep crlf` should print nothing.
- **Any `npx playwright test` empties and refills the browser-test site first** (`globalSetup`), even when no test file
  matches. Take screenshots with a plain Node script, not with the test runner, and give tests that draw several pages
  `test.slow()`.
- **The browser-test site's admin** (`admin@dbaas.test`) has a known authenticator secret,
  `ResetBrowserTestSite::ADMIN_APP_SECRET`; `tests/e2e/support.ts` signs in with it (`signInAsAdmin`).
- **On 21 Dec 2026 the Docker stack became slow for hours:** artisan took 49 s instead of 8, a drawn page 20 to 40 s, a
  Pest test about 4 s, and listing `vendor/` inside the container 47 s, while the processors and memory were idle.
  Restarting the two app containers did not help. The folder reaches the containers through Windows' Plan 9 file server
  (a `dllhost.exe` whose AppID is "Plan9FileSystem"), which had run since 19 Dec and was the one busy process. After
  the computer had slept and woken, the full Pest run took 6½ minutes again. If it comes back, a restart of Docker Desktop
  (`wsl --shutdown`) is the likely cure; it also stops the DBaaS-Site containers, so ask first. While
  it is slow, `composer check` stops Pest at Composer's 20 minute limit: run `vendor/bin/pest` directly instead. Time
  `docker compose exec app php artisan --version` (about 8 s when well) before changing a test that timed out.
- **Nothing optional loads before consent.** Whatever comes later (statistics, a chat) reads `consent()` from
  `resources/js/cookies.ts` first and listens for the `cookie-consent` event.
- **After changing `SITE_ENV`, empty the page cache** (any publish does it), so kept pages get the right headers.
- **Ask before adding any package not in the plan's table, and before any download.** Firefox, WebKit and the iPhone project
  for Playwright are a download Arwin has not agreed yet (`docs/open-questions.md`). Also ask before emptying a database
  that holds typed content.
- Still open (`docs/open-questions.md`): SMTP details, Turnstile keys and the recipients from the client, for staging;
  statistics and the chat widget (the cookie notice asks about them); the wording we supplied; the staging subdomain; the
  trial and access to the client's hosting; the other browsers for Playwright; Lighthouse CI; the launch scores.

## Do now

1. Read the files above. Run `npm run services:up`, `npm run check` and `npm run test:e2e` to see that everything still
   passes.
2. Ask me whether Phase 4 was approved at review, and whether the hosting trial or staging has run since 21 Dec 2026; if it
   has, read its reports before building and say what they change. Ask whether to build Phase 5 on the developer computer
   first, as Phases 2 to 4 were.
3. Tell me in a few lines how you will build Phase 5, and ask what blocks it. Then start.
4. Build Phase 5 in small commits. Run `npm run check` before saying a step is done, and `npm run test:e2e` when something
   visible changed.
5. Record decisions in `docs/decisions.md` under the date, keep `docs/open-questions.md` current, and update this file for
   Phase 6.
6. Stop for my review at the end of the phase.

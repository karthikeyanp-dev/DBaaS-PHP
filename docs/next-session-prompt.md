# Prompt for the next session

Start the session in `D:\Workspace\Development\DBaaS-PHP` and type: **"Read docs/next-session-prompt.md and do what it
says."** Everything below the line is the prompt. When a phase is finished, update "Where things stand", "What Phase 3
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
  There is no remote: do not push.
- **Phases 2 and 3 are built and committed on `main`** (20 Dec 2026), **ahead of the hosting trial**, on the developer
  computer only (Arwin's choice, in `docs/decisions.md`). **Neither is done until it has been tried on the host** ("Still to
  do on the host" below). Phase 3 waits for my review.
- **The hosting trial has not run on the client's account,** and nothing has run on the host. That needs the client's
  permission and access, which Arwin is arranging (`docs/open-questions.md`). Never touch the client's hosting without my
  go-ahead.
- `npm run check` passes: Pint, Larastan level 8, the Pest tests on MariaDB 10.11 and again on MySQL 8.4, the TypeScript
  check and the Vite build. `npm run test:e2e` passes in Chromium on the browser-test site, including every address and
  every width from 320 to 1920 px on all 42 pages.
- **The local site on 8400 still holds the Phase 2 proof content** (rebuilt on 20 Dec 2026 with `cms:proof-content`, which
  `content:import` replaced). To see the whole website there it must be emptied and imported: **ask me first**, because it
  empties a database that may hold typed content. The browser-test site on 8401 holds the full import after every
  `npm run test:e2e`: look at the website there (http://localhost:8401).
- The decisions of Phases 2 and 3 are in `docs/decisions.md` under "20 Dec 2026: Phase 2, proof of the editor" and
  "20 Dec 2026: Phase 3, the whole website".

## What Phase 3 built (checked in the code)

| Part | Where |
| --- | --- |
| Content | Every section kind in `app/Cms/Sections/`, the documents in `app/Cms/Documents/` (page, service, policy, site, menu, wording, recipients), tables and models for certificates, logos and vacancies (`App\Models\Certificate`, `Logo`, `Vacancy`, `App\Cms\Entries`) |
| Import | `php artisan content:import` (`App\Console\Commands\ImportContent`, `App\Cms\Import\ContentImport`, `Import\Markdown`): checks all of `content/` first, then fills empty tables in one transaction and publishes through `GoLive`. `php artisan e2e:reset` uses it for the browser-test site |
| Pages | `App\Cms\PageData` (one query per kind of thing a page needs), `App\Cms\Draw`, `App\Cms\SiteParts` (header, footer, phone bar), `App\Cms\Breadcrumb`, `App\Cms\PolicyParts`, `App\Cms\Redirects`, `App\Cms\RichTextHtml`, `App\Cms\SearchText`; `App\Http\Controllers\Site\PageController` answers every address, 404 drawn in `bootstrap/app.php` |
| Templates | `resources/views/site/` (page, policy, not-found), `components/site/` (layout, header, footer, phone bar, breadcrumb, menu), one template per section kind in `resources/views/sections/`, the form parts in `sections/parts/` |
| Forms (drawn only) | `App\Cms\FormFields`: the one description of the contact, quote, certificate request and CV fields, used by `sections/form.blade.php` now and by the checks in Phase 4. `Draw::formSources()` gives the services and certificates the forms list |
| Scripts | `resources/js/site.ts`: menu drop-downs, phone menu, video on press, job board team buttons, "Apply now" (`?role=`) and "Request a copy" |
| Tests | Unit: `FormFieldsTest`, `DesignTokensTest`. Feature: `Cms/ContentImportTest`, `ListEntriesTest`, `SiteFrameTest` (header, footer, addresses, the job board crossing midnight in London), `DrawPageTest` (every section kind is editable). e2e: `addresses.spec.ts` (42 pages, 5 redirects, the 404, no sideways scrolling at the seven widths), `pages.spec.ts` (job board, certificates, questions without script) |

## Still to do on the host (Phases 2 and 3)

Run the tests there; run `content:import`; publish from the editor and measure the time until a visitor sees the change;
check that the page cache's `.htaccess` rules work on its Apache or LiteSpeed; time a page that is drawn and one that is
kept (on the Docker stack a drawn page takes about 6 s, see `docs/decisions.md`); ask for a password reset and see the
email arrive within seconds; and see whether autosave feels quick. *Done when* **you, and ideally someone from the client,
try it on the host and say it is easy.** Then the estimate is done again.

## Phase 4: Forms, first enquiries screen and site features (`BUILD-PLAN.md`, Phases, 4)

- Contact, quote, certificate and CV forms from one description each (fields, browser check, server check). The fields
  are already described in `App\Cms\FormFields` and drawn by `sections/form.blade.php`, with `method="post"`, the
  honeypot `website` and `data-form`; nothing receives them yet.
- Checks in this order: honeypot, then all fields and the file together, then rate limit (database, 5 per address in 10
  minutes), then Turnstile (5 s limit, fails closed), then save with the delivery rows, then email.
- File rules for PDF, DOC and DOCX. The DOC check reads the compound file's directory for `WordDocument` and
  `_VBA_PROJECT`; the DOCX check uses `ZipArchive`.
- Email as in `BUILD-PLAN.md`, "Architecture, 6": immediate try, a retry per email, failures shown.
- **Enquiries, first part** (admins only): the list, one enquiry, CV and attachment download (`no-store`, audit log).
- Search from `search_index`, ranked in PHP by the rules of `docs/site-behaviour.md`, with closed vacancies left out when
  it searches; the vacancies and certificates a page shows count for that page.
- Cookie notice; sitemap; robots (search engines kept out unless `SITE_ENV=production`); SEO, Open Graph and schema.org;
  share JPEG and browser-tab PNG; security headers.
- Accessibility and speed checks.

*Done when* all four forms work on the staging host from the visitor to the inbox and to the Enquiries list. The time to the
inbox is measured, and a CV can be downloaded by an admin only. The public-site part of the BRD checklist (section 15) also
passes there. **This shows the public site; it is not a launch.**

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
- **Ask before adding any package not in the plan's table, and before any download.** Firefox, WebKit and the iPhone project
  for Playwright are a download Arwin has not agreed yet (`docs/open-questions.md`). Also ask before emptying a database
  that holds typed content.
- Still open and touching Phase 4 (`docs/open-questions.md`): SMTP details, Turnstile keys and the recipients from the
  client; the cookie notice and chat widget; the form wording we supplied; the staging subdomain; the trial and access to
  the client's hosting; the other browsers for Playwright.

## Do now

1. Read the files above. Run `npm run services:up`, `npm run check` and `npm run test:e2e` to see that everything still
   passes.
2. Ask me whether Phase 3 was approved at review, and whether the hosting trial has run on the client's account since
   20 Dec 2026; if it has, read its reports before building and say what they change. Phase 4 needs a staging host to be
   done: ask whether to build it on the developer computer first, as Phases 2 and 3 were.
3. Tell me in a few lines how you will build Phase 4, and ask what blocks it (SMTP, Turnstile keys, recipients). Then start.
4. Build Phase 4 in small commits. Run `npm run check` before saying a step is done, and `npm run test:e2e` when something
   visible changed.
5. Record decisions in `docs/decisions.md` under the date, keep `docs/open-questions.md` current, and update this file for
   Phase 5.
6. Stop for my review at the end of the phase.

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
- **Phase 2 is built and committed on `main`** (20 Dec 2026), **ahead of the hosting trial**, on the developer computer only
  (Arwin's choice, in `docs/decisions.md`). **It is not done until it has been tried on the host** and someone says it is
  easy ("Phase 2: still to do on the host" below).
- **The outside review of Phases 0 and 1 (conditional approval, six findings) was answered and committed on 20 Dec 2026:**
  the reset email is sent after the page answers, photos are made smaller before they are turned, simultaneous uploads of
  one file make one file, pictures and files are checked on every edit, in the Publish window and at Publish, the backup
  trial removes only what it made, and its disk figure is the real peak. They are in `docs/decisions.md` under "Fixes after
  the review of Phases 0 and 1".
- **Phase 3 starts now, on the developer computer, before the hosting trial** (Arwin, 20 Dec 2026, "Phase 3 next, before
  the trial" in `docs/decisions.md`). That sets aside the reviewer's condition that Phase 3 wait for the trial; it is
  Arwin's call. What the trial finds may still change work already built.
- `npm run check` passes: Pint, Larastan level 8, 404 Pest tests on MariaDB 10.11 and again on MySQL 8.4, the TypeScript
  check and the Vite build. `npm run test:e2e` passes: 16 Playwright tests in Chromium on the browser-test site, five of
  them the editor's and two the password reset's.
- **Neither Phase 1 nor Phase 2 has run on the host,** and **the hosting trial has not run on the client's account.** They
  need their permission and access, which Arwin is arranging (`docs/open-questions.md`). Never touch the client's hosting
  without my go-ahead.
- **The local site on 8400 was rebuilt on 20 Dec 2026** (with Arwin's go-ahead): `migrate:fresh`, `db:seed` and
  `cms:proof-content`. Try the editor at http://localhost:8400/admin/editor as the local editor. The browser-test site on
  8401 is rebuilt by every `npm run test:e2e`.
- Phase 2's decisions are in `docs/decisions.md` under "20 Dec 2026: Phase 2, proof of the editor".

## What Phase 2 built (checked in the code)

| Part | Where |
| --- | --- |
| Content | `documents`, `applied_saves`, `revisions`, `redirects`, `search_index` tables; `App\Models\Document`; `App\Cms\Documents` (the page type), `Hero`, `Sections/CardsGrid.php`, `Sections/Cta.php`; `ListField::one()` names an item |
| Changes | `App\Cms\Operations` (`set`, `insert`, `move`, `remove`, with `from` and ids), `App\Cms\SaveDraft` (batch ids, applied once, the version check, conflicts with `current`), `App\Cms\Changes` (the Publish window's lines) |
| Going live | `App\Cms\GoLive` (revision, 301s, search rebuilt in full, then the cache emptied), `App\Cms\PageCache` (generation number, lock, `.writing-*` temp files), the rules in `public/.htaccess`, `App\Cms\Addresses` (reserved addresses) |
| Templates | `App\Cms\PageData` (the one loader), `App\Cms\Draw`, `App\Cms\EditMarks` (the `data-cms-*` marks, only when `$edit` is set), `resources/views/site/page.blade.php`, `sections/hero`, `cards-grid`, `cta`; the home page at `/`, the Phase 0 check page at `/host-check` |
| Editor | `App\Http\Controllers\Admin\EditorController` (`/admin/editor`, `canvas`, `save`, `publish`, `changes`, `pictures`, `upload`), `App\Policies\DocumentPolicy`, `resources/views/editor/shell.blade.php`, `resources/js/editor.ts` with `editor/content.ts`, `editor/saver.ts`, `editor/types.ts`, `resources/js/canvas.ts` (inside the frame), `resources/css/theme.css` shared by `site.css`, `editor.css` and `canvas.css` |
| Local content | `php artisan cms:proof-content` (local only, empty site only): the home page, Contact and Get a quote from `content/site-content.json`, published through `GoLive`. `php artisan e2e:reset` rebuilds the browser-test site |
| Review fixes | `App\Cms\FileReferences` (every picture, file and link-to-file of a document, checked by `Operations` for what a change brings in and by `GoLive::problemsOf` for the Publish window and Publish), `App\Auth\ResetPasswordNotification` (the reset email on the `deferred` connection), the upload lock in `App\Media\MediaLibrary`, the turn after shrinking in `App\Media\PictureMaker`, the safeguards and disk peak in `deploy/trial/backup-trial.php` |
| Tests | Unit: `Cms/OperationsTest`, `DocumentsTest`. Feature: `Cms/DocumentTableTest`, `SaveDraftTest`, `GoLiveTest`, `DrawPageTest`, `EditorTest`, `ChangesTest`, `ProofContentTest`, and the editor's addresses in `Admin/AdminRoutesTest`. e2e: `home.spec.ts`, `editor.spec.ts` (publish, card moves, undo and redo, a picture, a lost answer, a clash), `password-reset.spec.ts`, sharing `tests/e2e/support.ts`. `tests/Support/picture-probe.php` and `photo-maker.php` run pictures under a real memory limit in a process of their own |

Not built in Phase 2, as agreed: the link, icon and file windows, adding, copying, hiding and deleting cards, Lexical, the
header and footer (Phases 3 and 5).

## Phase 2: still to do on the host

Run the tests there; publish from the editor and measure the time until a visitor sees the change; check that the page
cache's `.htaccess` rules work on its Apache or LiteSpeed; ask for a password reset and see the email arrive within seconds
(the trial's `server-check.php` says whether PHP can answer before it finishes); and see whether autosave feels quick.
*Done when* **you, and ideally someone from the client, try it on the host and say it is easy.** Then the estimate is done
again.

## Phase 3: The whole website (`BUILD-PLAN.md`, Phases, 3)

- All sections and templates; header, footer, phone bar, breadcrumbs.
- `php artisan content:import`: fills empty content tables only and refuses otherwise. It reads `$ref`, `$media` and
  `$markdown` and applies the renames at the top of `docs/content-model.md`. It writes a first version of every document
  ("What the website started with"). Certificate PDFs go to the private store. `cms:proof-content` is replaced by it.
- All 47 addresses in exact case: the 42 documents, the 5 redirects and the finished 404.
- The page cache with its `.htaccess` rule (built in Phase 2). Careers is never cached, and closed vacancies are left out
  when it is read. A test with a fake clock crosses midnight in London.

*Done when* every template matches its mockup at 360, 768, 1280 and 1440 px, with no sideways scrolling at 320, 360, 390,
768, 1024, 1366 and 1920 px.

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
- **Pictures and files for Phase 3:** `GoLive` refuses a draft whose pictures or files are not in Pictures & files or are
  of the wrong kind, so `content:import` must store the media before it publishes. Every new field or rich text (Lexical)
  that can hold a picture or a link to a file must be found by `App\Cms\FileReferences`, or it escapes the check. Whatever
  replaces a file's current version must take the same lock as an upload (`media-upload:<sha256>`, `MediaLibrary`).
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
- Still open and touching Phase 3 (`docs/open-questions.md`): the trial and access to the client's hosting; the content
  items marked for Phase 3 (missing words, pictures and the crawled copy that needs the client's eye); whether certificate
  PDFs are private; the other browsers for Playwright.

## Do now

1. Read the files above. Run `npm run services:up`, `npm run check` and `npm run test:e2e` to see that everything still
   passes.
2. Phase 3 is agreed to start now, before the trial (`docs/decisions.md`). Ask me only whether the hosting trial has run on
   the client's account since 20 Dec 2026; if it has, read its reports before building and say what they change.
3. Tell me in a few lines how you will build Phase 3, and ask what blocks it. Then start.
4. Build Phase 3 in small commits. Run `npm run check` before saying a step is done, and `npm run test:e2e` when something
   visible changed.
5. Record decisions in `docs/decisions.md` under the date, keep `docs/open-questions.md` current, and update this file for
   Phase 4.
6. Stop for my review at the end of the phase.

# Prompt for the next session

Start the session in `D:\Workspace\Development\DBaaS-PHP` and type: **"Read docs/next-session-prompt.md and do what it
says."** Everything below the line is the prompt. When a phase is finished, update "Where things stand", "What Phase 3 starts
from" (rename it) and "Do now", so that the next session can start the same way.

---

We are building the DBaaS Ltd website with our own click-to-edit CMS in this folder, in PHP and MySQL, so that it runs on the
client's own cPanel hosting without SSH, Composer or Node on the server. It is the same website and CMS as the Next.js version
in `D:\Workspace\Development\DBaaS-Site`, built again from scratch: never change that folder and never copy its code. The
client's staff are not technical: they open their real page, click what they want to change, change it and press Publish.
Every word, picture, link, card, section, menu item and setting must be editable.

**Read first, in full:** `CLAUDE.md`, `docs/decisions.md`, `BUILD-PLAN.md`, `docs/open-questions.md`, `design/README.md`.
**Read when you need them:** `docs/content-model.md` (every field; the table at its top says what has another name in the
CMS), `docs/site-behaviour.md`, `content/README.md`, `deploy/trial/README.md`, the mockup and screenshot of what you build,
and, for behaviour only, the `DBaaS-Site` files that `BUILD-PLAN.md` names under "What is reused" (the editor's are the ones
that matter now).

## Where things stand

- **Phases 0 and 1 are done** and committed on `main` (19 and 20 Dec 2026). Phase 1 was approved at review on 20 Dec 2026.
  There is no remote: do not push.
- `npm run check` passes: Pint, Larastan level 8, 278 Pest tests on MariaDB 10.11 and again on MySQL 8.4, the TypeScript
  check and the Vite build. `npm run test:e2e` passes: 8 Playwright tests in Chromium, one of them a 50 MB video uploaded
  through the real admin screen.
- **Phase 1 has not run on the host,** and **the hosting trial has not run on the client's account.** Both need their
  permission and access, which Arwin is arranging (`docs/open-questions.md`). **Phase 2 needs the trial passed.** Never
  touch the client's hosting without my go-ahead.
- Phase 1's decisions are in `docs/decisions.md` under "20 Dec 2026: Phase 1, foundations": versions, tokens, fonts, sign-in,
  sessions, and everything about Pictures & files (limits, the 40-megapixel measurement, SVG rules, `media/.htaccess`).

## What Phase 2 starts from (checked in the code)

| Part | There already | Missing for Phase 2 |
| --- | --- | --- |
| Local stack | `docker-compose.yml`: PHP 8.3 + Apache, MariaDB 10.11, MySQL 8.4, Mailpit, laid out like the host. `npm run services:up` | Nothing |
| Admin | Filament at `/admin` (`app/Providers/Filament/AdminPanelProvider.php`): sign-in, reset, authenticator codes for admins, People (list only), Pictures & files (list and upload). The `admin` middleware group and its empty group in `routes/web.php` | The editor's own pages, `/admin/editor?page=<address>` and the canvas `/admin/editor/canvas?doc=<id>`, in that group. `tests/Feature/Admin/AdminRoutesTest.php` fails until each new address is listed with its rules |
| Content definitions | `app/Cms/`: `Field`, 15 kinds in `Fields/`, `Section::define`, `Sections`, `Ids` (uppercase ULIDs), `Path`, `Problems`, `Check` (save or publish), `Shape`, `RichText`, `Icons`. One definition: `Sections/CardsGrid.php` | The home hero and the call to action, from `docs/content-model.md`; the four operations (`set`, `insert`, `move`, `remove`) with `from`, ids and batch ids; applying them against a definition |
| Database | users (role, switched off, app secret), sessions, cache, jobs, `media`, `media_versions` | `documents`, `applied_saves`, `revisions` (`BUILD-PLAN.md`, "Database"); `utf8mb4_bin` slug columns; the live-address generated column |
| Going live | Nothing | `app/Cms/GoLive.php` (revision, 301s, search rebuilt in full, then the page cache emptied), the page cache with its generation number and `.htaccess` rule |
| Templates | `<x-cms.icon>`, `<x-cms.picture>` (data from `App\Media\PictureData::of()`), `<x-site.font-preload>`. Phase 0's check page is still at `/` | `<x-cms.text>`, `<x-cms.rich-text>`, `<x-cms.link-button>`, `<x-cms.items>`, adding `data-cms-*` only when `$edit` is set; the `PageData` loader; the hero, cards and call to action of the home page |
| Files | `App\Media\MediaLibrary::store()`, public files at `/media/<id>/<version>/<name>`, originals private | "Replace a picture" in the editor (a new file, or one from Pictures & files) |
| CSS and JS | Tokens, fonts, `resources/css/site.css`, `resources/js/site.ts` | The editor's own stylesheet and bundle; Alpine.js and SortableJS (in the plan's table, developer computer only) |
| Tests | Unit: tokens, icons, fields, sections, host layout, arch. Feature: sign-in, sessions, admin addresses, media, picture component. `tests/Support/MediaFiles.php` makes test files and temporary media folders. e2e: fonts, host layout, the 50 MB upload | The Phase 2 tests in `BUILD-PLAN.md` (retry applied once, two editors on one heading, a render that straddles a publish) |

## Phase 2: Proof of the editor (`BUILD-PLAN.md`, Phases, 2)

The home page's hero, cards and call to action, from end to end:

- the editor page with the page drawn in an iframe (the canvas), using the website's own CSS and fonts; click and type;
  replace a picture;
- drag a card with SortableJS, plus Move buttons and arrow keys;
- undo, autosave (0.8 seconds after the last change, at the latest after 5) with batch ids and `from`, Publish with the
  version check;
- `GoLive`, the page cache with its generation number, and the public page showing the change.

Tests: a lost answer and then the retry is applied once; two editors change the same heading and the second is asked; a page
drawn before a publish and finished after it does not land in the cache; the time from Publish to the public change is
measured on the host.

*Done when* **you, and ideally someone from the client, try it on the host and say it is easy.** Autosave must feel quick on
shared hosting. Everything else copies this pattern. Then the estimate is done again.

## Things to know

- **PHP runs only in the `app` container:** `docker compose exec app composer …`, `docker compose exec app php artisan …`.
  `vendor/` is in this folder. In Git Bash put `MSYS_NO_PATHCONV=1` in front when an argument is a container path.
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
- **Browser tests use the local `dbaas` database** for now; `dbaas_e2e` comes when pages need fixed content (Phase 3).
- **No symlinks** on cPanel: public files are written straight into the document root (`public_path()`).
- Larastan runs at level 8: Filament resources and Eloquent models may need generic annotations.
- `composer.json` pins PHP 8.3.0: no PHP 8.4 functions (`array_all`, `array_find`) and no packages that need 8.4.
- Mail from the app lands in Mailpit, http://localhost:8027.
- Files go into Git with LF line endings. Before committing, `git ls-files --eol | grep crlf` should print nothing.
- **Ask before adding any package not in the plan's table, and before any download:** Alpine.js and SortableJS are in the
  table but still a download (npm); check their current versions on npm first and tell me. Also ask before emptying a
  database that holds typed content.
- Still open and touching Phase 2 (`docs/open-questions.md`): the trial and access to the client's hosting; who from the
  client can try the editor; what goes live when saved; the Phase 1 review items (upload limits, two admins and no recovery
  codes, scanning the QR code with a real phone).

## Do now

1. Read the files above. Run `npm run services:up`, `npm run check` and `npm run test:e2e` to see that everything still
   passes.
2. Ask me whether the hosting trial has passed on the client's account. **If it has not, do not start Phase 2:** tell me what
   is waiting for it, and what of Phase 1 still has to run on the host.
3. If it has: tell me in a few lines how you will build Phase 2, and ask what blocks it (the npm downloads first).
4. Build Phase 2 in small commits. Run `npm run check` before saying a step is done, and `npm run test:e2e` when something
   visible changed.
5. Record decisions in `docs/decisions.md` under the date, keep `docs/open-questions.md` current, and update this file for
   Phase 3.
6. Stop for my review at the end of the phase.

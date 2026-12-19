# Prompt for the next session

Start the session in `D:\Workspace\Development\DBaaS-PHP` and type: **"Read docs/next-session-prompt.md and do what it
says."** Everything below the line is the prompt. When a phase is finished, update "Where things stand", "What Phase 2 starts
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
and, for behaviour only, the `DBaaS-Site` files that `BUILD-PLAN.md` names under "What is reused".

## Where things stand

- **Phase 0 is done** and committed on `main` (19 Dec 2026). It waits for my review. There is no remote: do not push.
- `npm run check` passes: Pint, Larastan level 8, 16 Pest tests on MariaDB 10.11 and again on MySQL 8.4, the TypeScript check
  and the Vite build. `npm run test:e2e` passes: 4 Playwright tests in Chromium.
- **The hosting trial has not run on the client's account.** It needs their permission and access, which Arwin is arranging
  (`docs/open-questions.md`). Phase 1 may start without it; **Phase 2 needs the trial passed.** Never touch the client's
  hosting without my go-ahead.
- Laravel 13.48.0 on PHP 8.3 (`config.platform.php` 8.3.0). No Filament yet. Only the skeleton's three migrations (users,
  cache, jobs) exist; they have run on the local `dbaas` database.

## What Phase 1 starts from (checked in the code)

| Part | There already | Missing |
| --- | --- | --- |
| Local stack | `docker-compose.yml`: PHP 8.3 + Apache (`docker/php/`), MariaDB 10.11, MySQL 8.4, Mailpit, laid out like the host. `npm run services:up` | Nothing |
| Host layout | `public/index.php`, `deploy/artisan`, `deploy/current.php`, `docker/current.php`, `app/Support/HostLayout.php` (storage and `.env` in `data/`, locally `.local/data/`) | Nothing for Phase 1 |
| Routes | `routes/site.php` in the cookie-free `site` group (`bootstrap/app.php`); `routes/web.php` empty; `/up` | `/admin` (Filament), which uses `web` |
| Pages | Phase 0's check page at `/` (`HostCheckController`, `resources/views/dev/host-check.blade.php`), local and testing only | Everything; the home page replaces the check page in Phase 3 |
| CSS and JS | `resources/css/site.css` (Tailwind 4, `source(none)`, scans `resources/views` and `resources/js`), `resources/js/site.ts`, `vite.config.ts` | Tokens in `@theme` with Tailwind's defaults off, fonts, icons |
| Tests | `tests/Unit/HostLayoutTest.php`, `tests/Unit/ArchTest.php`, `tests/Feature/HostCheckTest.php` (no cookies on a public page), `tests/e2e/host-layout.spec.ts`. Feature tests use `RefreshDatabase`; `tests/TestCase.php` refuses a database not ending in `_test` | The token, icon, sign-in and upload tests |
| Files | `public/media/` is a Docker volume (exact case); private files belong in `data/storage/app/private` (`storage_path('app/private')`) | Media tables, upload, resizing |
| Packages | Laravel, Pest 4, Larastan, Pint; Vite, Tailwind, TypeScript, Playwright (exact versions in `docs/decisions.md`) | Phase 1's, all in the plan's table: `filament/filament` 5, `intervention/image` 3, `enshrined/svg-sanitize`. Check the current versions on Packagist first and record them |

## Phase 1: Foundations (`BUILD-PLAN.md`, Phases, 1)

- Design tokens from `design/README.md` in Tailwind's `@theme`, with Tailwind's own colours, sizes and breakpoints switched
  off. A test compares the tokens with the README.
- Fonts: Plus Jakarta Sans and Inter as self-hosted `woff2`, preloaded, with size-adjusted fallbacks so nothing shifts. **The
  files are not in the pack:** ask me before downloading them (open question).
- Icon set: a Blade component reads `design/icons/`. Editors are offered 31 of the 36 (`menu`, `close`, `plus`, `minus` and
  `chevron-down` are for the interface). A test fails when content names an unknown icon.
- `Field` builders and `Section::define` (`app/Cms/`); the migrations Phase 1 needs; users and roles (Admin, Editor).
  Exact-case address columns use `utf8mb4_bin`; JSON is read in PHP, never queried.
- Filament panel at `/admin`: sign-in, password reset, authenticator codes (Filament's app authentication) for admins, People
  basics. On top of Filament: the sign-in limits, the session limits (12 hours without use, 7 days at most, middleware), the
  person read again at every request, and the middleware that refuses every admin address outside Filament to an admin
  without a finished code. Read Filament 5's documentation (or `vendor/filament`) for the exact API before writing it.
- Media upload: judged by content; SVG cleaning; originals private; WebP in the widths 160, 320, 480, 640, 960, 1280, 1920 and
  2560 up to the picture's own width, and always one at its own width (seven prepared pictures are narrower than 160 px, the
  56 px favicon among them); each picture decoded once, the smaller widths made from the largest; a megapixel limit that
  keeps GD inside 256 MB (aim at 40 megapixels, measured; on the host later). Public files at
  `/media/<id>/<version>/<name>` under the document root.
- Livewire's temporary upload limit (12 MB by default) raised to the media limits (25 MB pictures and PDFs, 50 MB video).
  Try a 50 MB video through the real admin screen. The public form limits stay apart (8 MB a request, 5 MB a file).
- `<x-cms.picture>` announces only the widths that exist.

*Done when* sign-in with an authenticator code works and an upload is stored and resized, the seven small pictures included.
The tests pass locally **and** on the host. The host part waits for access: say so in the report instead of skipping it
silently.

## Things to know

- **PHP runs only in the `app` container.** `docker compose exec app composer require …`, `docker compose exec app php artisan
  …`. `vendor/` is in this folder, so a `composer require` in the container changes `composer.json` and `composer.lock` here.
  In Git Bash put `MSYS_NO_PATHCONV=1` in front when an argument is a container path (`/home/dbaas/...`).
- **Node runs on Windows** (`npm run build`, `npm run test:e2e`). `npm run check` runs everything; use it before saying a step
  is done.
- `php artisan` inside the container runs in `/home/dbaas/dbaas/releases/dev`, which is this folder, with storage and `.env`
  in `.local/data/` through `HostLayout`. Cron on the host will use `php /home/<user>/dbaas/artisan`.
- **Public pages must stay cookie-free.** Filament and the editor use the `web` group; nothing public may. The test in
  `tests/Feature/HostCheckTest.php` shows how to check for `Set-Cookie`; keep such a test for every public route.
- **No symlinks:** cPanel accounts do not always allow them, so no `storage:link`. Public media is written straight into the
  document root's `media/` (`public_path('media')`).
- Larastan runs at level 8: Filament resources and Eloquent models may need generic annotations.
- `composer.json` pins PHP 8.3.0: Composer refuses packages that need 8.4. That is on purpose.
- Mail from the app (password reset, invitations) lands in Mailpit, http://localhost:8027.
- Files go into Git with LF line endings. Before committing, `git ls-files --eol | grep crlf` should print nothing.
- Ask before adding any package not in the plan's table, before any download (fonts, browsers, Docker images), and before
  emptying a database that holds typed content.
- Still open and touching Phase 1 (`docs/open-questions.md`): the font files; the upload limits; two admins at handover and no
  recovery codes; scanning the QR code with a real phone at the end of the phase.

## Do now

1. Read the files above. Run `npm run services:up` and `npm run check` to see that everything still passes.
2. Tell me in a few lines how you will build Phase 1, and ask what blocks it (the font files first).
3. Build Phase 1 in small commits. Run `npm run check` before saying a step is done, and `npm run test:e2e` when something
   visible changed.
4. Record decisions in `docs/decisions.md` under the date, keep `docs/open-questions.md` current, and update this file for
   Phase 2.
5. Stop for my review at the end of the phase.

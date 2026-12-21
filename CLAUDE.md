# DBaaS Ltd website with its own click-to-edit CMS, in PHP and MySQL

The DBaaS Ltd company website (today https://test.dbaasltd.com) built from scratch in Laravel, with an editor of our own.
Staff who are not technical open their real page, click what they want to change, change it and press Publish. Lists,
enquiries, people and settings are Filament screens at `/admin`. It runs on the client's own cPanel hosting (Apache or
LiteSpeed, PHP, MySQL or MariaDB), without SSH, Composer or Node on the server. **That promise depends on the hosting trial
(`deploy/trial/`) passing on the client's account.**

## Read these, in this order of authority

1. `docs/decisions.md`: what was decided and what is superseded. Wins over every other file.
2. `BUILD-PLAN.md`: the approved plan: architecture, sections, phases, verification. `BUILD-PLAN-REVIEW.md` is the review it
   answers.
3. `design/`: the approved look. `design/screenshots/*.png` show each page, `design/mockups/*.html` are the exact markup and
   CSS, `design/README.md` lists tokens and components, `design/icons/` holds the 36 icons.
4. `docs/content-model.md`: every field, choice and limit of every section and document. Read a section's part before you
   write its `Section::define`.
5. `docs/site-behaviour.md`: form rules, emails, search order, SEO fallbacks, environment settings, speed limits.
6. `content/`: `content/README.md` explains the files. `site-content.json` and `media.json` are the prepared content to
   import; `pages.json` and `pages/*.md` are the original crawl. `assets/` holds the source files.
7. `docs/BRD.md`: requirements, defects, acceptance criteria and test checklist (section 15). Its price section is
   superseded.
8. `docs/proposal.md`: scope the client accepted. Its hosting (Azure), CMS (Payload) and timeline are superseded.
9. `docs/open-questions.md`: what is still open, with an owner and a date.

`D:\Workspace\Development\DBaaS-Site` is the Next.js version (Phases 0 to 6 done). Read it **for behaviour only**, in the
files `BUILD-PLAN.md` names under "What is reused". **Never change it and never copy its code**: it is TypeScript, and this
is a new build.

## Stack

- Laravel 13 on PHP 8.3 or newer. `composer.json` pins `config.platform.php` to 8.3.0, the host's version until the trial
  says otherwise, because `vendor/` is built on the developer computer and goes up with the release.
- Filament 5 (Livewire 4) for the admin screens, from Phase 1. Blade templates draw the website and the editor.
- MySQL 8.4 LTS and MariaDB 10.11 LTS. Every test runs on both. JSON is stored and read in PHP, never queried with database
  JSON functions. Addresses use `utf8mb4_bin`, because `/Software-services` and `/software-services` are different.
- Developer computer only: Node 24+, Vite, Tailwind CSS 4 (`@tailwindcss/vite`), TypeScript, later Alpine.js, Lexical and
  SortableJS. The built files go up with the release; the server never runs Node.
- Checks: Pest 4, Larastan (level 8), Laravel Pint, Playwright, later `@axe-core/playwright` and `@lhci/cli`.
- **Ask before adding any package that is not in the plan's table** ("Stack and packages"). Versions are pinned; the
  current ones are in `docs/decisions.md`.
- Laravel 13, Filament 5, Livewire 4, Pest 4 and Tailwind 4 may be newer than your training data. Read their documentation
  (or the code in `vendor/` and `node_modules/`) before using an API you are not sure of.

## Working on this computer

PHP runs only in Docker; Node and Playwright run on Windows. The containers are laid out like the cPanel host
(`BUILD-PLAN.md`, "Folders on the cPanel host"):

| On the host | In the `app` container | From this folder |
| --- | --- | --- |
| `/home/<user>/dbaas/current.php` | `/home/dbaas/dbaas/current.php` | `docker/current.php` (release `dev`) |
| `/home/<user>/dbaas/artisan` | `/home/dbaas/dbaas/artisan` | `deploy/artisan` |
| `/home/<user>/dbaas/releases/<date>/` | `/home/dbaas/dbaas/releases/dev/` | this folder |
| `/home/<user>/dbaas/data/` (`.env`, `storage/`) | `/home/dbaas/dbaas/data/` | `.local/data/` (not in Git) |
| `/home/<user>/public_html/` | `/home/dbaas/public_html/` | `public/` |
| `public_html/media/`, `public_html/page-cache/` | the same | Docker volumes, because Windows folders ignore capitals |

```
npm run services:up                                   # start PHP 8.3 + Apache, MariaDB, MySQL, Mailpit
docker compose exec app php artisan migrate           # artisan of the release, run in this folder's copy
docker compose exec app composer check                # Pint, Larastan, Pest on MariaDB, Pest on MySQL
npm run build                                         # TypeScript check and Vite build
npm run check                                         # both of the above: run it before saying a step is done
npm run test:e2e                                      # empty the browser-test site, then Playwright against it
npm run services:down
```

- Site http://localhost:8400, browser-test site http://localhost:8401 (emptied by every `npm run test:e2e`), Mailpit inbox
  http://localhost:8027, MariaDB on 3407, MySQL on 3408 (user and password `dbaas`). Ports differ from DBaaS-Site, so both
  projects can run at once.
- The first start installs `vendor/` and writes `.local/data/.env` with a new key (`docker/php/entrypoint.sh`).
- Databases: `dbaas` (the site), `dbaas_test` (Pest), `dbaas_e2e` (the browser-test site), `dbaas_trial` and
  `dbaas_trial_restore` (the hosting trial). The test code refuses a database whose name does not end in `_test`.
- In Git Bash, put `MSYS_NO_PATHCONV=1` in front of `docker compose exec` when an argument is a container path such as
  `/home/dbaas/...`, or it is turned into a Windows path.
- `composer check` cannot run `npm run build`, as the plan says, because `node_modules/` is built for Windows. `npm run check`
  runs both.
- Files go in with LF line endings (`.gitattributes`). Pint fixes PHP files.

## Architecture rules

- **One definition per section drives everything:** `Section::define` gives the validation, the editor's panels, the
  gallery, the search text, the import mapping and the "everything is editable" test.
- **Templates are pure.** They get arrays and nothing else: no queries. Shared data is loaded first by one `PageData` loader.
- **The same Blade template draws the website and the editor.** On public pages `$edit` is `null`: no `data-cms-*`
  attributes, no editor script, no editor CSS.
- **Public pages have no session and set no cookies.** Their routes live in `routes/site.php`, in the `site` middleware group
  (bindings only, no session, cookie or CSRF middleware). Admin and editor routes use `web`.
- **Every change is an operation** (`set`, `insert`, `move`, `remove`) addressed by a stable ULID, never by position, with
  `from` on `set` and the whole item on `remove`, and a batch id so a retry is applied once.
- **Everything that changes what visitors see goes through `app/Cms/GoLive.php`:** revision, 301s, search rebuilt in full,
  then the whole page cache emptied.
- **The host layout is found, not configured:** `app/Support/HostLayout.php` sees `current.php` two folders up from a release
  in `releases/` and moves storage and `.env` to `data/`. `public/index.php` and `deploy/artisan` are our own.
- Check sign-in, a finished authenticator code for admins, and the role on the server in every admin page, action and
  download. Hiding a button is not a check.

## Rules carried over

- **Addresses:** keep every URL in `content/pages.json` in exact case (`/Software-services`), plus the 301s.
- **Content:** no words, pictures, links or settings in templates; all of it comes from the CMS. Do not invent facts,
  figures or names; missing content goes to `docs/open-questions.md`.
- **Language:** British English everywhere, editor included, in plain words ("Pictures & files").
- **Visitors only ever get `published`.** Drafts never leave `/admin`. Everything that changes what visitors see goes
  through `GoLive`.
- **Design:**
  - match the mockups, but never paste their inline styles;
  - tokens only, no one-off hex values;
  - icons from `design/icons/` only;
  - breakpoints 1120, 1000 and 640 px; mockups from 360 px up, no sideways scrolling at 320 px;
  - settled details stay settled: error colour #B42318, card numbers #9160A5, step numbers at 45%, "(required)" on the
    label line, two-level sub-menus.
- **Performance:** mobile LCP under 2 s, no layout shift, under 600 KB and 30 requests. Lighthouse scores as agreed (proposed:
  the BRD's 95 for speed, 95 for accessibility and 100 for SEO; see `docs/open-questions.md`).
- **Accessibility:** WCAG 2.1 AA for the site; the editor works by keyboard.
- **Privacy:** UK GDPR cookie consent; nothing optional loads before consent; public pages set no cookies of their own.
- **Security:**
  - validate on the server;
  - recipients come from settings, never from the request;
  - CVs: PDF, DOC or DOCX, 5 MB at most, private, signed-in admins only;
  - check sign-in, a finished code step for admins, and the role on the server in every admin page, action and download.
- **Import:** it never overwrites anything edited in the CMS. It fills empty content tables only.
- **Releases:** migrations only add; nothing in a release folder is changed on the host. No install page, diagnostic or test
  file is ever public, and `deploy/trial/` is never part of a release.

## How to work

- Build one phase of `BUILD-PLAN.md` at a time and **stop for review after each**. Say what you will do first.
- Small commits. Run `npm run check` before saying a step is done and report failures honestly. Run `npm run test:e2e` when
  something visible changed.
- Ask before anything destructive (dropping or emptying a database, deleting files, force-pushing) and **before touching the
  client's hosting**, the hosting trial included.
- Never commit `.env` or secrets. `.local/` and `deploy/trial/config.php` stay out of Git. The remote is `origin`
  (https://github.com/karthikeyanp-dev/DBaaS-PHP.git): push `main` after every commit so it stays up to date, and check the
  commits for secrets first. Never force-push.
- Record decisions at the bottom of their day in `docs/decisions.md`, with the date. Keep `docs/open-questions.md` current:
  move answered items to the decisions with the date.

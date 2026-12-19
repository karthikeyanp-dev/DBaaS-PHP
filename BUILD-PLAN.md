# DBaaS website with its own click-to-edit CMS, in PHP and MySQL for any cPanel hosting: build plan

> Written on 19 Dec 2026, saved as `D:\Workspace\Development\DBaaS-PHP\BUILD-PLAN.md`. Revised the same day after
> `BUILD-PLAN-REVIEW.md` and a second review of my own: see "Changes after review" at the end.
> "The Next.js version" below means `D:\Workspace\Development\DBaaS-Site` (Phases 0 to 6 done). It stays exactly as it is:
> nothing in it is changed, and no application code is copied from it. Its docs, design and content are copied as material.

## Context

The client has only cPanel hosting (Apache or LiteSpeed with PHP and MySQL). The Next.js version needs Node.js and
PostgreSQL, so it would need Azure at about $30 to $55 a month. This plan builds **the same website and the same CMS** in
PHP and MySQL, **from scratch, in a new folder**, so it runs on the hosting they already pay for. **That promise depends on the
hosting trial in Phase 0 passing on the client's own account.**

Same as the Next.js version:

- The approved design (`design/`), all 42 documents (9 pages, 23 services, 10 policies) with their exact addresses, the 5
  redirects (47 addresses in all), the prepared content.
- Click to edit: staff open their real page, click what they want to change, change it, press Publish. Design protected.
- Every rule in `docs/site-behaviour.md` (forms, files, emails, search, SEO, cookies, headers, speed limits).

Decided on 19 Dec 2026:

| Question | Decision |
| --- | --- |
| PHP foundation | **Laravel 13** (needs PHP 8.3+, security fixes until 17 March 2028) |
| Admin screens for lists, enquiries, people, settings | **Filament 5** (open-source Laravel admin panel) |
| Weakest hosting it must run on | **PHP 8.3+, MySQL 8.0+ or MariaDB 10.6+ still patched by the host, cron, no SSH, no Composer or Node on the server** (patch condition added after review) |
| Editor JavaScript | **Sections drawn by the server (Blade) for site and editor; a light TypeScript + Alpine.js editor built with Vite** |

## What is reused, and how

Copied into the new folder in Phase 0, unchanged unless a step says so:

| From `DBaaS-Site` | Use in `DBaaS-PHP` |
| --- | --- |
| `design/` (mockups, screenshots, 36 icons, `README.md` tokens) | The look to match. Same authority as before. |
| `content/` (`site-content.json`, `media.json`, `pages.json`, `pages/*.md`) | Imported once into MySQL by our own import command. |
| `assets/` (17 MB: logos, badges, editorial pictures, video, PDFs) | Source files for the import. |
| `docs/content-model.md`, `docs/site-behaviour.md` | Field list and behaviour rules. `site-behaviour.md` gets a PHP column for its environment settings. |
| `docs/BRD.md`, `docs/proposal.md` | Requirements and acceptance checklist (BRD section 15). Proposal: hosting and timeline superseded. |
| `docs/open-questions.md` | Starting list for the new one; Azure items removed, cPanel items added, an owner and a date for each. |
| `docs/decisions.md` | **Not copied whole.** Its still-valid rules are rewritten into a new `docs/decisions.md` under "Carried over". |

Read in `DBaaS-Site` **for behaviour only** (TypeScript is a different language; nothing is copied):
`src/cms/operations.ts` (operations, their inverses and conflicts), `src/cms/rich-text.ts` (long-text tree),
`src/server/prepared.ts` (prepared names to CMS names, also the table at the top of `content-model.md`), `src/server/search.ts`
(ranking), `src/forms/describe.ts` and `src/forms/check.ts` (form rules), `src/server/media/` (file checks),
`src/server/redirects.ts`, `src/cms/addresses.ts`, `src/cms/warnings.ts` (publish checks), `tests/e2e/*.spec.ts` (what the
browser tests cover).

## What the client will see

| They do | What happens |
| --- | --- |
| Open `/admin`, sign in | Filament dashboard with the left menu: **Pages, Vacancies, Certificates, Logos, Pictures & files, Enquiries, Menu & footer, Settings, People** |
| Pages, then "Change on the page" | Their real page in the editor: slim bar with page name, computer/tablet/phone, undo, "Saved", Publish |
| Click a text, picture, button, icon | Same as the Next.js version: type in the page, small windows for pictures, links and icons |
| Point at a card, section; press "+" | Drag, copy, hide, delete, change look; gallery of ready-made sections with real previews |
| Click the menu, top bar, footer | Edit in place with "This shows on every page"; main menu in an outline window |
| Press Publish | List of what changed and warnings, then live |
| Make a mistake | Undo, or History: open an earlier version and restore it |
| Vacancies, certificates, logos | A Filament table with drag to reorder, a form per entry, status **Draft / Live** (vacancies: **Draft / Open / Closed**), bin and restore |
| Enquiries, People, Settings, Redirects | Filament tables and forms (details below) |

**Different from the Next.js version (to be agreed, see "Before Phase 0"):** these change the website **when saved**, not at
Publish, and have no undo:

- saving, deleting or restoring a vacancy, certificate or logo, and a new order of vacancies or certificates;
- replacing a file, or putting an earlier version back;
- settings and form recipients;
- redirects;
- restoring an earlier version of any of these from History.

Their buttons say so (for example "Save and show on the website"). Each save writes a version, so History can bring an earlier
one back; a list's order is a version of its own, so a whole order can be restored. Pages, services, policies and the menu keep
undo and Publish.

## Hosting the site needs (any cPanel)

| Needed | Why |
| --- | --- |
| PHP 8.3 or newer (cPanel MultiPHP); **8.4 recommended** | Laravel 13. PHP 8.3 has security fixes only until 31 Dec 2027, 8.4 until 31 Dec 2028 |
| Extensions: `pdo_mysql`, `mbstring`, `openssl`, `gd` **with WebP**, `zip`, `fileinfo`, `intl`, `curl`, `ctype`, `tokenizer`, `xml`, `bcmath` | Framework, pictures, Word-file checks |
| `memory_limit` 256M; `upload_max_filesize` and `post_max_size` 64M (MultiPHP INI Editor) | Picture resizing, 50 MB videos |
| **MySQL 8.4 LTS or MariaDB 10.11 / 11.4 LTS**, `utf8mb4` | Database. MySQL 8.0 (end of life April 2026) or MariaDB 10.6 (end of life July 2026) only with the host's written patch cover |
| `mod_rewrite`, `mod_headers`, `.htaccess` allowed (LiteSpeed reads them too) | Addresses, page cache, headers |
| Cron **every minute** (every 5 minutes at the least), with the website's own PHP version | Email, backups, clean-ups. cPanel's cron often runs a different PHP from the website's: the guide names the exact program, such as `/opt/cpanel/ea-php84/root/usr/bin/php` |
| For cron's PHP: `proc_open` allowed and `mysqldump` present, **or** our own PHP dump | Nightly backup |
| Outbound connections from PHP to the SMTP server and port, to `challenges.cloudflare.com` (HTTPS) and to the backup destination | Many cPanel hosts block outside SMTP servers ("SMTP Restrictions"); then the cPanel mailbox must be used |
| An SMTP mailbox (cPanel mail or the client's own) | Form emails |
| AutoSSL (free) | HTTPS |
| About 2 GB disk, checked at the peak of a backup | App, pictures, backups before they leave |

**Not needed:** SSH, Composer, Node, Redis, queue workers, Docker, a change of the document root. Imagick is used when present,
GD otherwise.

### The hosting trial (Phase 0, on the client's account, with their permission)

A test cPanel account gives provisional evidence only. The hosting promise to the client depends on this trial passing on
**their** account:

1. `server-check.php` reports every item in the table above. It is uploaded by hand with a random token in its name, deleted
   afterwards, and is never part of a release. It runs once for the website's PHP and once from a cron job, for cron's PHP.
2. A cron job dumps a test database and packs it with a few test files into an encrypted archive. It sends the archive to the
   chosen off-server destination. The archive is fetched back and restored into a separate database and folder. Peak disk use
   is noted against the quota.
3. An email leaves through the chosen SMTP server and arrives; a Turnstile check reaches Cloudflare.
4. A rewrite, a header and a static file served without PHP are seen in the browser.

If the trial passes, the plan is confirmed for this host. If it fails, we report what failed and what would fix it (another
package from the same host, another host) before building further.

## Architecture

### Stack and packages

Laravel 13 on PHP 8.3+. Check current versions on Packagist and npm before installing, and pin them in Phase 0.
`composer.json` pins `config.platform.php` to the host's PHP version, so the `vendor/` built on the developer computer fits
the host. **Ask before adding anything not in this table.**

| For | Package | Notes |
| --- | --- | --- |
| Admin panel, list screens, sign-in, password reset, authenticator codes | `filament/filament` 5 (brings Livewire 4) | Filament's built-in app authentication (TOTP with QR code) |
| Pictures | `intervention/image` 3 (GD driver; Imagick when present) | WebP widths at upload, JPEG for sharing |
| SVG cleaning | `enshrined/svg-sanitize` | Upload of drawings |
| Markdown in the import | `league/commonmark` (comes with Laravel) | `$markdown` becomes our long-text tree |
| Backups | `spatie/laravel-backup` | Database and files, nightly, kept 30 days, off the server. If cron's PHP cannot run `mysqldump`, our own PHP dump and `ZipArchive` (AES) replace it |
| Off-server destination | One Flysystem adapter: `league/flysystem-sftp-v3`, `league/flysystem-ftp` or `league/flysystem-aws-s3-v3` | **Chosen in Phase 0 with the destination; ask first** |
| Mail, validation, rate limits, sessions, cache, queue, scheduler | Laravel itself | Database drivers for sessions, cache and queue |
| Turnstile, sitemap, robots, CSV, page cache, search | Our own code | Each is small; a package would add more than it saves |
| **Developer computer only:** CSS and editor build | Node 24, Vite, `laravel-vite-plugin`, Tailwind CSS 4 (`@tailwindcss/vite`), TypeScript, Alpine.js, Lexical (core, rich-text, list, link; vanilla, no React), SortableJS (drag) | Built files go up with the release; the server never runs Node |
| **Developer computer only:** checks | Pest 4, Larastan, Laravel Pint, Playwright, `@axe-core/playwright`, `@lhci/cli` | |

### 1. One definition per section drives everything

```php
// app/Cms/Sections/CardsGrid.php
return Section::define('cardsGrid', label: 'Cards')
    ->fields([
        'eyebrow' => Field::text('Small label')->max(60),
        'heading' => Field::text('Heading')->max(120),
        'cards'   => Field::list('Cards')->min(1)->max(12)->item([
            'icon'  => Field::icon(),
            'title' => Field::text('Title')->required(),
            'text'  => Field::longText('Text'),
            'link'  => Field::link(),
        ]),
    ])
    ->options([
        'style'      => Field::choice(['icon' => 'With icons', 'numbered' => 'Numbered', /* … */]),
        'columns'    => Field::choice(['3' => 'Three in a row', '4' => 'Four in a row']),
        'background' => Field::background(),
    ])
    ->sample([/* used by the gallery and the tests */]);
```

The template is `resources/views/sections/cards-grid.blade.php`. The definition gives:

- server validation of every operation and of Publish;
- the editor's panels, sent to the browser as JSON;
- the gallery;
- the search text;
- the import mapping;
- the "everything is editable" test.

PHP has no compile-time types, so the definition is the schema, and Larastan with the tests guards it. Field kinds, choices
and limits come from `docs/content-model.md`.

### 2. The same Blade template draws the website and the editor

- **Building blocks** (`resources/views/components/cms/`): `<x-cms.text>`, `<x-cms.rich-text>`, `<x-cms.picture>`,
  `<x-cms.link-button>`, `<x-cms.icon>`, `<x-cms.items>`. Sections draw text, pictures, links, icons and lists only through
  these.
- **Templates are pure.** They get arrays and nothing else: no queries, no `@php` with database calls. Shared data (services,
  certificates, logos, vacancies, site, menu, wording) is loaded first by one `PageData` loader and passed in. A test
  renders every sample with a database connection that throws.
- **Public pages:** `$edit` is `null`, so they are plain HTML with no editor attributes, no editor script and no editor CSS.
- **Public pages have no session and set no cookies.** Their routes leave out Laravel's session, cookie and CSRF middleware.
  The HTML that PHP draws is then the same as the cached file, and nothing is stored in the browser before consent. A form
  sent without JavaScript gets the page back with its messages, not a redirect that would need a session.
- **Editor:** `$edit` is set, and the building blocks add `data-cms-path="sections.<id>.cards.<id>.title"` and
  `data-cms-kind`. The page is drawn in an iframe (`/admin/editor/canvas?doc=<id>`) with the website's own CSS and fonts,
  so phone and tablet widths are real.
- **HTML over the wire.** Typed text shows at once in the page and is saved as a `set` operation. Any other change goes to
  the server, which applies it and sends back the HTML of that one section. The editor swaps it into the iframe, so the
  design lives in one Blade file only.
- **The editor is a page of its own** at `/admin/editor?page=<address>`, with its own layout, stylesheet and bundle. It
  uses Filament's sign-in session but not Filament's layout, so Livewire and our editor never meet. It needs a screen of at
  least 1001 px, as before.

### 3. Every change is an operation

- **Four operations,** `set`, `insert`, `move`, `remove`. They name things by stable ids (ULIDs), never by position.
- **Each operation says what the person saw,** as in the Next.js version. `set` carries `from`, the value before. `remove`
  carries the whole item. The browser keeps the inverses for undo and redo.
- **Autosave** runs 0.8 seconds after the last change, and at the latest after 5. Each save is a batch with its own id and the
  draft version it started from. Without a connection it keeps trying and says so.
- **A retried save is applied once.** If the answer was lost and the editor sends a batch again, the server gives the earlier
  answer again instead of applying it twice.
- **On the server**, in one transaction: lock the document row (`lockForUpdate()`), check the role, validate each operation
  against the definition, apply it to the draft, note the batch id.
- **Two people on one page:** changes to different things are both kept. Some operations are not applied, and the editor shows
  both versions and asks:
  - a `set` whose `from` is no longer there;
  - a `move` or `remove` of something already gone;
  - a change inside an item somebody else removed.

  Undo after somebody else's change is an operation like any other and gets the same check.
- **Publish checks what was reviewed.** The Publish window shows the changes of the draft versions it lists, and pressing
  Publish sends those versions back. The server publishes only when every ticked document is still at that version. Otherwise
  it shows the new list.
- **Roles per operation:** only admins change a live page's address or delete a live page (rules from the Next.js Phase 5).

### 4. Database (MySQL 8.4 / MariaDB 10.11, Laravel migrations)

| Table | Holds |
| --- | --- |
| `documents` | ULID, kind (`page`, `service`, `policy`, `menu`, `site`, `wording`, `recipients`), `draft_slug` and `live_slug`, `draft` JSON, `published` JSON, schema version, draft version, who and when, `deleted_at` and `deleted_by` (bin) |
| `applied_saves` | Recent batch ids per document with their answer, so a retried save is applied once; cleared after a day |
| `revisions` | A copy at every publish, restore and live save, for History |
| `vacancies`, `certificates`, `logos` | Columns from `content-model.md` plus status, `sort_order`, soft delete (bin) |
| `media`, `media_versions`, `private_files` | Public pictures, PDFs and video with description, focus point and versions; CVs, attachments and certificate PDFs (never public) |
| `submissions`, `deliveries` | Enquiries, quotes, certificate requests, CVs: answers in the words the visitor saw, status, notes, notes version. One delivery row per email of a submission (team, visitor), with its state, tries and last error |
| `redirects` | From, target (a page id, a file or an `https://` address), why it exists (`import`, `address`, `deleted`, `manual`) |
| `users`, `password_reset_tokens`, `invitations`, `sessions`, `cache`, `jobs`, `failed_jobs`, `audit_log` | As named; sessions, cache (rate limits) and queue use the database. The audit log keeps the ids (never names) of deleted enquiries, so they can be deleted again after a restore |
| `search_index` | One row per live document (title, description, visible text), plus one row per vacancy and certificate, tied to the page that shows it and carrying the vacancy's closing date |

- **Two addresses per document.** Visitors are found by `live_slug` only; the editor works on `draft_slug`. A new address
  shows only after Publish. Until then the old address answers as before and the new one gives "Page not found". After
  Publish the old one gives one 301 to the new one.
- **Exact-case addresses.** MySQL compares text without regard to capitals by default, and `/Software-services` and
  `/software-services` must both exist. Both slug columns and the redirect `from` column therefore use `utf8mb4_bin`.
- **One owner per address.** Live addresses are unique in the database, through a stored generated column that is empty for
  binned documents, so a binned page frees its address. A draft address is checked under the document lock against every
  other live and draft address, the redirects and the reserved addresses: `admin`, `livewire`, `filament`, `build`, `media`,
  `page-cache`, `storage`, `css`, `js`, `fonts`, `search`, `page-not-found`, `up`, `sitemap.xml`, `robots.txt`.
  Tests check this on both databases.
- **JSON is stored and read in PHP**, never queried with database JSON functions, so MySQL and MariaDB behave the same. The
  tests run on MySQL 8.4 and MariaDB 10.11, and on the host's exact version if it differs.
- "Where is this file used" reads every document in PHP. That is fine at this size: about 100 documents.

### 5. Going live, the page cache and search

- **One way to go live.** Everything that changes what visitors see goes through one service, `app/Cms/GoLive.php`:
  - Publish;
  - saving, ordering, deleting or restoring a list entry;
  - replacing a file or putting an earlier version back;
  - settings and redirects;
  - a restore from History.

  In one transaction it writes the change and its revision, adds 301s for changed addresses, and rebuilds `search_index` in
  full. The 301s point to the page, so they never make a chain. After the commit it empties the whole page cache. At this
  size (about 60 search rows, about 40 cached pages) that is simpler than working out what is affected, and always right. It
  is timed on the host in Phase 2.
- **Page cache.** The first visit after an emptying writes the finished HTML to `page-cache/<address>.html`. An `.htaccess`
  rule serves that file straight from Apache, so PHP doesn't start at all. That is how a shared host reaches LCP under 2 s.
  The rule applies only to:
  - `GET` and `HEAD` requests without a query string;
  - addresses made of letters, digits, `-`, `_` and `/` only.
- **Not cached:**
  - the 404 and search pages;
  - any request with a query string;
  - every page with a job board or a CV form (today only Careers).

  A vacancy closes at the end of its day, UK time, without anybody publishing. So pages that show vacancies are drawn by PHP
  on every visit, and leave closed vacancies out when they are read. Search leaves them out when it searches.
- **No old page after an emptying.** The cache has a generation number. A render notes it at the start and writes to a
  temporary file. It moves the file into place only when the number has not changed, so a page drawn just before a publish
  can never land in the cache after it.
- **The same headers for cached files.** `.htaccess` sets the security headers and cache times as well, so files that skip PHP
  get them too.
- **Public forms carry no session token**, because cached HTML is the same for everyone. They are protected by:
  - a check that the request comes from our site (`Origin`);
  - the honeypot;
  - Turnstile;
  - the rate limit;
  - the 8 MB body limit.
- **A visitor who opened the CV form before a vacancy closed** can still send it for that role. The role is kept by its name,
  as `site-behaviour.md` says.
- **Media addresses never change content:** `/media/<id>/<version>/<name>`. These are static files under `media/` in the
  document root, cached for a year. Apache handles video byte ranges itself. Replacing a file gives it a new version, and the
  page cache is emptied, so every page links to the new one.

### 6. Email

- **Every submission is saved with its delivery rows** (team, visitor) in one transaction. An enquiry is never lost because an
  email failed.
- **The first try is immediate.** Both emails are tried right after the answer has gone to the visitor. PHP-FPM and LiteSpeed
  can finish an answer early; where the host cannot, the first try is the next cron run.
- **Failed emails are tried again** by cron every minute, each email on its own, with longer waits between tries, for one day.
  A failed email shows on the enquiry ("Email not sent") and as a count on the dashboard.
- **Cron's worker cannot pile up.** It stops when the queue is empty or after 50 seconds, and never runs twice at once.
- **BRD BR-003 wants the enquiry in the inbox within one minute.** This is measured on the host right after a cron run, and
  with the SMTP server switched off. If the host allows cron only every 5 minutes, a new target is agreed with the client.

### 7. Security (ours to own)

- **Sessions and passwords:**
  - Laravel hashing for passwords (Argon2id where PHP has it, else bcrypt).
  - Sessions in the database; cookies HttpOnly, Secure, SameSite=Lax.
  - A session ends after 12 hours without use and after 7 days at the latest, enforced by middleware.
  - Resetting the password signs out everywhere.
  - The person is read again at every request. A switched-off account is signed out at once, and a removed role counts at once.
- **Sign-in limits:** 5 tries per address and place, 20 per address, 30 per place in 15 minutes. Reset emails: 3 an hour,
  and a link works once for 60 minutes. These are added on top of Filament's login.
- **Authenticator code** for admins, by Filament app authentication; editors use the password only. No recovery codes, as
  before. A middleware sends an admin without an app to set-up. The same middleware guards every admin address outside
  Filament: editor, canvas, operations, uploads, CSV and downloads. An admin who has not finished the code or the set-up gets
  nothing there.
- **A lost phone:** another admin uses "New authenticator app". So that there always is one, the handover has at least two
  admins. The last resort for a sole admin is `php artisan person:reset-app <email>`, run once by a cron job set up in cPanel.
  The guide has the steps, and it is rehearsed on staging.
- **Roles:** Admin (everything) and Editor (content only: no enquiries, people, recipients or redirects). Checked by
  Laravel policies:
  - in every Filament resource (`canAccess`);
  - in every editor route and operation;
  - in every download.

  A test walks every admin route signed out, as an editor, as an admin without a finished code and as a switched-off person.
- **Uploads:**
  - judged by content, not name;
  - SVGs rewritten clean;
  - originals, CVs, attachments and certificate PDFs in the private store, outside the web folder (plus `Require all denied`
    as a second lock). `content-model.md` says certificate PDFs are kept for sending verified copies and are not shown
    publicly. They stay private unless the client decides otherwise.
- **CV downloads:** admins only, as a download, `Cache-Control: no-store`, written to the audit log.
- **On the server:** `.env` stays in the data folder, outside the web folder, and `APP_DEBUG` is false in production. No
  install page, diagnostic or test file is ever public: the release zip cannot contain one, and a test checks it.

### 8. Folders on the cPanel host

One layout for every cPanel account. There is one entry point to test, the document root never has to change, and an update
never touches the data:

```
/home/<user>/dbaas/
    current.php          which release runs, and where the data and the document root are; written by the update
    artisan              a small launcher for cron (and Terminal, where there is one): runs the current release's artisan
    releases/<date>/     the code of one release (app/, vendor/, bootstrap/, config/, resources/ …); the last two are kept
    data/                .env and storage/ (originals, CVs, logs, Laravel's caches, database copies): never replaced
/home/<user>/public_html/   the document root: index.php, .htaccess, build/, media/, page-cache/
```

- `public_html/index.php` is our own. It knows only where `dbaas/` is (one line, set at install). It reads `current.php`,
  sets Laravel's public, storage and environment paths, and then starts the release. A staging subdomain on the same account
  has its own `dbaas-staging/` and document root.
- **Switching releases is one small file.** Code in a release folder is never renamed or overwritten. A request that has
  already started finishes on the old release, and the next one starts on the new release. OPcache sees new file paths, so it
  cannot serve old code.
- `build/` keeps the files of the release before (their names carry a hash), so pages in the cache keep their styles while an
  update runs.

### 9. Installing, updating and going back, without SSH

- **Release:** `deploy/build-release` runs on the developer computer:
  - `composer install --no-dev --optimize-autoloader`, for the host's PHP version;
  - `npm run build` and Filament's assets;
  - one zip without tests, `node_modules`, `.env`, `server-check.php` or any install file.

  A test checks the zip's contents.
- **First install (File Manager and cron only):**
  1. Unpack the zip into `dbaas/releases/<date>/`, and put the public files in the document root.
  2. Write `current.php` and `.env` from the guide. `APP_KEY` is made on the developer computer.
  3. Add a one-time cron job, `php dbaas/artisan site:install`. It runs the migrations and the content import. It invites
     the first admin from `INSTALL_ADMIN_EMAIL`, by email, and the link is in the cron output too.
  4. Remove the cron job and the setting. `site:install` refuses to run a second time. There is no install page on the web.
- **The content import fills empty content tables only.** It refuses when documents, lists, media or redirects have rows.
  Users and settings made for the install don't count. So it can never overwrite what was edited in the CMS.
- **Update:**
  1. Unpack the new release into `dbaas/releases/<date>/`.
  2. In the admin, Settings, Maintenance, press "Update the website" and choose the release.
  3. The old release copies the database into `data/` and switches maintenance mode on. It copies the new `.htaccess` and
     `build/` files into the document root, keeping the old build files, and switches `current.php`.
  4. The new release finishes: migrations, Laravel's caches, emptying the page cache, maintenance mode off.

  Cached pages are served all the while (they are published pages, and their styles are kept). Forms answer "back in a minute"
  for those few seconds.
- **Migrations only add** (tables, columns). A release that has to rename or remove something is split in two, so the release
  before it still runs on the new database.
- **Going back, even without a working admin:**
  1. Point `current.php` back to the previous release in File Manager (one line).
  2. Import the database copy in phpMyAdmin if a migration ran.
  3. Empty `public_html/page-cache/`.

  The guide has these steps, and they are rehearsed in Phase 7.

### 10. Backups and restore

- **Nightly by cron:** the database and the files (`data/storage/app`, `public_html/media`), encrypted, kept 30 days, sent off
  the server: FTP/SFTP to another host, or S3-compatible storage such as Cloudflare R2 or Backblaze B2 (the client chooses).
  cPanel's own backups come on top.
- **Deleted enquiries and CVs stay in backups for up to 30 days.** The privacy policy has to say so. After a restore, one
  command deletes again every enquiry the audit log shows as deleted since that backup.
- **A restore is rehearsed on staging before launch:** first into a separate database and folder, then for real.

## Sections and templates to build (from the mockups)

| Section (`docs/content-model.md`) | Mockup |
| --- | --- |
| Hero (tint or dark; beside it: picture, video, key figures, badges or contact cards) | every page |
| `statsCard`, `badgeStrip`, `servicePortfolio`, `serviceCards`, `serviceLists`, `processSteps` (dark), `logoGrid`, `cta` | 01-Home, 10-Home-Phone-360 |
| `imageText`, `cardsGrid` (icon, numbered, plain, dark, horizontal), company profile panel, `video` | 02-About |
| `numberedList`, `slaTables` (service levels), `faq` | 03-IT-Services |
| `processSteps` (timeline; numbered with side panel) | 04-Web-Services, 05-Service-Detail |
| `jobBoard`, `form` (CV) | 06-Careers, 11-Careers-Phone-360 |
| `certificationGrid`, `trustPanels`, `form` (certificate request) | 07-Accreditations |
| `form` (contact and quote, with "what happens next") | 08-Contact |
| `richText`, policy body (contents list, dates, PDF) | 09-Policy-GDPR |

Layout pieces: top bar, sticky header with two-level menus (switches at 1120 px), phone menu, breadcrumb, footer, sticky
phone bar, skip link, cookie notice and settings, search page, finished 404 page.

Documents: 9 pages (home, about, company profile, IT services, website services, careers, accreditations, contact, get a
quote), 23 services, 10 policies. With the 5 redirects that makes 47 addresses.

## Phases (stop for review after each)

Rough time for one developer with AI help: **29 to 38 developer days.** Calendar time also needs the review stops, access to
the hosting and the client's answers on content. So no launch date is promised before the re-estimate after Phase 2. That
re-estimate uses the host's measured speed, the install rehearsal and the first staff trial. The new quote replaces the
proposal's timeline, its 2 to 3 day launch included.

**0. New project, pack and hosting trial (2 to 3 days).**
- Copy the pack (table above) into `DBaaS-PHP`. Write:
  - `CLAUDE.md` (the rules below, for PHP);
  - `docs/decisions.md` (decisions of 19 Dec 2026 plus "Carried over");
  - `docs/open-questions.md`, with an owner and a date for each question.
- Create the Laravel 13 project and `git init`. Add Docker Compose for local work, laid out like the host (`dbaas/` with
  `current.php`, `releases/`, `data/`, and a document root):
  - `php:<the host's version>-apache` (8.3 until we know it);
  - MariaDB 10.11 **and** MySQL 8.4, plus the host's version if it differs;
  - Mailpit.

  `page-cache/` and `media/` live on a Docker volume, because Windows folders ignore capitals and would serve
  `/Software-services` for `/software-services`.
- Our own `index.php`, `artisan` launcher and `current.php`. Add Vite with Tailwind 4, Pest, Larastan, Pint and Playwright.
- Add `composer check`: Pint, Larastan, Pest, `npm run build`.
- **The hosting trial** (see "Hosting"), on the client's account with their permission. A test cPanel account first, if access
  takes time.

*Done when* a page reads the database through the host's layout on the developer computer, and the hosting trial has passed on
the client's account, or its failures are reported with what would fix them. Phase 1 can start while access is arranged.
Phase 2 needs the trial passed.

**1. Foundations (2 to 3 days).**
- Design tokens from `design/README.md` in Tailwind's `@theme`, with Tailwind's own colours, sizes and breakpoints switched
  off. A test compares the tokens with the README.
- Fonts: Plus Jakarta Sans and Inter as self-hosted `woff2`, preloaded, with size-adjusted fallbacks so nothing shifts.
- Icon set: a Blade component reads `design/icons/`. Editors are offered 31 of the 36. A test fails when content names an
  unknown icon.
- `Field` builders and `Section::define`; migrations; users and roles.
- Filament panel at `/admin`: sign-in, reset, authenticator codes for admins, People basics. The middleware for a finished code
  on every admin address outside Filament.
- Media upload:
  - content checks;
  - SVG cleaning;
  - originals kept private;
  - WebP in the widths 160, 320, 480, 640, 960, 1280, 1920 and 2560, up to the picture's own width;
  - always one WebP at the picture's own width, so small pictures get one too. Seven prepared pictures are narrower than
    160 px, the 56 px favicon among them;
  - each picture decoded once, the smaller widths made from the largest;
  - pictures over a megapixel limit refused, to stay inside 256 MB of memory with GD. The limit is set from a measurement on
    the host, aiming at 40 megapixels.
- Livewire's temporary upload limit (12 MB by default) raised to the media limits. A 50 MB video is tried through the real
  admin screen. The public form limits stay apart: 8 MB per request, 5 MB per file.
- `<x-cms.picture>` announces only the widths that exist.

*Done when* sign-in with an authenticator code works and an upload is stored and resized, the seven small pictures included.
The tests pass, locally **and** on the host.

**2. Proof of the editor (4 to 5 days).** Home hero, cards and call to action, from end to end:
- canvas iframe; click and type; replace a picture;
- drag a card (SortableJS, plus Move buttons and arrow keys);
- undo, autosave with batch ids and `from`, Publish with the version check;
- `GoLive`, the page cache with its generation number, and the public page showing the change.

Tests:
- a lost answer, then the retry: applied once;
- two editors change the same heading: the second is asked;
- a page drawn before a publish and finished after it does not land in the cache;
- the time from Publish to the public change is measured on the host.

*Done when* **you, and ideally someone from the client, try it on the host and say it is easy.** Autosave must feel quick on
shared hosting. Everything else copies this pattern. Then the estimate is done again.

**3. The whole website (4 to 5 days).**
- All sections and templates; header, footer, phone bar, breadcrumbs.
- `php artisan content:import`: fills empty content tables only and refuses otherwise. It reads `$ref`, `$media` and
  `$markdown` and applies the renames at the top of `content-model.md`. It writes a first version of every document ("What the
  website started with"). Certificate PDFs go to the private store.
- All 47 addresses in exact case: the 42 documents, the 5 redirects and the finished 404.
- The page cache with its `.htaccess` rule. Careers is never cached, and closed vacancies are left out when it is read.
  A test with a fake clock crosses midnight in London.

*Done when* every template matches its mockup at 360, 768, 1280 and 1440 px. There must be no sideways scrolling at the BRD's
widths: 320, 360, 390, 768, 1024, 1366 and 1920 px.

**4. Forms, first enquiries screen and site features (4 to 5 days).**
- Contact, quote, certificate and CV forms from one description each (fields, browser check, server check).
- Checks in this order: honeypot, then all fields and the file together, then rate limit (database, 5 per address in 10
  minutes), then Turnstile (5 s limit, fails closed), then save with the delivery rows, then email.
- File rules for PDF, DOC and DOCX. The DOC check reads the compound file's directory for `WordDocument` and
  `_VBA_PROJECT`; the DOCX check uses `ZipArchive`.
- Email as in "Architecture, 6": immediate try, a retry per email, failures shown.
- **Enquiries, first part** (admins only): the list, one enquiry, CV and attachment download (`no-store`, audit log). Status,
  notes, filter, CSV and delete follow in Phase 6.
- Search from `search_index`, ranked in PHP by the rules of `site-behaviour.md`, with closed vacancies left out when it
  searches.
- Cookie notice; sitemap; robots (search engines kept out unless `SITE_ENV=production`); SEO, Open Graph and schema.org;
  share JPEG and browser-tab PNG; security headers.
- Accessibility and speed checks.

*Done when* all four forms work on the staging host from the visitor to the inbox and to the Enquiries list. The time to the
inbox is measured, and a CV can be downloaded by an admin only. The public-site part of the BRD checklist (section 15) also
passes there. **This shows the public site; it is not a launch.** Staff cannot change everything yet, and nothing goes live
before Phase 7.

**5. Full page editor (5 to 7 days).**
- Gallery; add, drag, copy, hide and delete sections; section options.
- Menu and footer: the outline window for the main menu, the rest in place.
- Long text with Lexical, loaded only when a page has one, stored as our own tree, never HTML.
- Pages screen in Filament: add, copy, delete to the bin, restore, remove for good (admins).
- Address change: draft and live address, reserved addresses, an automatic redirect at Publish.
- Search-result preview; publish checks (warnings from `src/cms/warnings.ts`); History and restore; two people on one page.

Tests:
- the old address answers until Publish, the new one only after it, then one 301;
- one person edits while another deletes;
- undo after somebody else's change;
- a page and the menu published from a stale Publish window;
- an editor's rights on a page brought back from the bin.

*Done when* any page can be rebuilt from a blank one without a developer.

**6. Lists and settings in Filament (3 to 4 days).**
- **Every save here goes through `GoLive`,** so the page cache is emptied and search rebuilt. Its buttons say that it shows on
  the website at once.
- **Vacancies, certificates, logos:** reorder by drag (the order is a version of its own), Draft/Live, bin and restore. A
  vacancy disappears after its closing date at the end of that day, UK time, worked out when the page is read.
- **Pictures & files:**
  - library and search;
  - "where is this used";
  - replace in place, keeping the id, with earlier versions that can be put back;
  - delete rules: refused while in use, a warning when only History or the bin uses the file.
- **Enquiries, the rest** (admins only):
  - status and notes, with no unseen overwrite;
  - filter and search;
  - CSV of what the filter shows: our own streamed download, UK time, formula cells escaped;
  - delete up to 100 at a time, CVs included, with the ids written to the audit log.
- **People:** invite by email (the link lasts 3 days), switch off and on, role, "New authenticator app", nobody can lock
  everyone out.
- **Settings:** company details, form recipients (admins only, their History too), wording, cookie texts, 404, SEO defaults.
- **Redirects:** admins only, with the refusal rules of the Next.js version.
- "Change" beside each service, certificate and logo in the editor, and "Also shown on: …".

Tests: warm Careers, search, the CV form and a page with a shared file. Then cross midnight in London without publishing, replace
the file and change the phone number. The next requests, with and without a query string, show the new state. A CV form opened
before a vacancy closed can still be sent for it.

*Done when* the "everything is editable" test passes for every field of every kind.

**7. Going live on cPanel (4 to 5 days).** Ask before touching the client's hosting.

*7a. Rehearsal on staging (2 days).* The `staging.` subdomain is kept out of search engines.
- First install from the zip, using only `deploy/`'s guide, without Terminal. The import runs, a second run is refused, and the
  first admin comes from the one-time cron job.
- An update, an update stopped halfway, and the way back to the previous release with its data and uploads intact.
- A backup sent off the server and restored into a separate database and folder. An enquiry with a CV is deleted, the backup
  restored, and the deletion command run again.
- Email time to the inbox, and a failed SMTP server.
- A sole admin's phone reset by the one-time cron job.
- Lighthouse CI against a copy on the host set to `SITE_ENV=production` behind cPanel Directory Privacy (a password). It can be
  scored for SEO there without being indexed.
- Nothing private can be reached from outside: no draft, install file, diagnostic, `.env` or private file.

*7b. Staff trial and training (1 to 2 days).* One hour of training, then the eight-task test with real staff on staging, no
help given, and fixes from it. This covers the BRD's "edits a service page, adds a job and replaces a PDF without help after
training".

*7c. Switch to live (1 day).*
- All High items of the BRD's tracking matrix and the section 15 checklist are signed off on staging.
- The live site starts from staging's checked content. Changes made in training are taken back through History first.
- **HTTPS and mail:** AutoSSL, HTTPS forced in `.htaccess`, HSTS in production. SMTP through the chosen mailbox, with SPF and
  DKIM from cPanel Email Deliverability.
- **Switch on:** cron, nightly backups, `SITE_ENV=production`.
- **Check on the live site:**
  - robots, canonical addresses and the 5 redirects;
  - a link crawl with zero 404s and zero internal redirects;
  - one test enquiry of each kind.
- **Cloudflare (free, optional)** in front, if the host is slow; then `CLIENT_IP_HEADER=cf-connecting-ip`.

**8. After launch (1 day, then support as quoted).**
- A short picture guide.
- The restore guide.
- An update guide: monthly `composer update` and `npm update` on the developer computer, tests, a new release, the update
  button. Moving the host to PHP 8.4 before 31 Dec 2027.
- Fixes from the first weeks of real use.

## Folder layout

```
app/Cms/                 Field, Section::define, operations and inverses, validation, GoLive, rich text, links, references
app/Cms/Sections/        one definition per section (CardsGrid.php, Faq.php …)
app/Http/Controllers/Site/     pages, forms, search, sitemap, robots, share images
app/Http/Controllers/Editor/   editor page, canvas, operations, upload, publish, history
app/Filament/            Resources (Pages, Vacancies, Certificates, Logos, Files, Enquiries, People, Redirects), Settings pages
app/Services/            Media (images, SVG, file checks), Turnstile, RateLimit, PageCache, Search, Import, Mail delivery,
                         Backup, ClientAddress
resources/views/site/          layout, header, footer, phone bar, breadcrumb, cookie notice, page/policy/search/404 bodies
resources/views/sections/      one Blade file per section
resources/views/components/cms/  text, rich-text, picture, link-button, icon, items
resources/css/site.css (tokens in @theme)   resources/css/editor.css   resources/js/site.ts (cookie notice, menu, Turnstile)
resources/js/editor/     canvas bridge, toolbars, windows, operations, undo, autosave, drag, long text
public/                  becomes the document root's contents: index.php, .htaccess, build/, media/, page-cache/
database/migrations/     tests/Unit, tests/Feature (Pest), tests/e2e (Playwright)
deploy/                  release script, install and update guide, current.php and artisan launcher, restore guide
```

On the host, `storage/` (CVs and originals included) lives in `dbaas/data/`, outside every release.

## Environment settings (`.env.example`)

`APP_URL`, `APP_KEY`, `SITE_ENV` (`production` or `staging`), `DB_*`, `MAIL_*` (SMTP host, port, encryption, user,
password, from), `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` (both or neither; read when the site runs),
`CLIENT_IP_HEADER` (empty means the server's own visitor address), `BACKUP_*` (destination and archive password),
`INSTALL_ADMIN_EMAIL` (only for the one-time install, removed afterwards).

## Rules carried over (go into the new `CLAUDE.md`)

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
- **Performance:** mobile LCP under 2 s, no layout shift, under 600 KB and 30 requests. Lighthouse scores as agreed before
  Phase 0 (proposed: the BRD's 95 for speed, 95 for accessibility and 100 for SEO).
- **Accessibility:** WCAG 2.1 AA for the site; the editor works by keyboard.
- **Privacy:** UK GDPR cookie consent; nothing optional loads before consent; public pages set no cookies of their own.
- **Security:**
  - validate on the server;
  - recipients come from settings, never from the request;
  - CVs: PDF, DOC or DOCX, 5 MB at most, private, signed-in admins only;
  - check sign-in, a finished code step for admins, and the role on the server in every admin page, action and download.
- **Import:** it never overwrites anything edited in the CMS.
- **Releases:** migrations only add; nothing in a release folder is changed on the host.
- **How to work:**
  - one phase at a time, stop for review;
  - small commits;
  - `composer check` before saying a step is done;
  - browser tests when something visible changed;
  - ask before anything destructive and before touching the client's hosting;
  - never commit `.env`;
  - record decisions with the date.

## Verification

- **Pest (unit and feature):**
  - definitions and validation; operations and their inverses; `from` conflicts; retried batches; the publish version check;
  - `GoLive`: every kind of live change empties the cache and rebuilds search; a stale render never writes;
  - draft and live addresses, reserved addresses, the bin freeing an address;
  - redirects (exact case, no chains, refusals);
  - file checks, with sample PDF, DOC and DOCX files, with and without macros; pictures narrower than 160 px;
  - the form rules and the order of checks; the email contents; delivery rows and retries;
  - search ranking, closed vacancies left out; SEO fallbacks; vacancy closing dates in UK time;
  - the release zip's contents.
- **Database:** everything runs on MariaDB 10.11 and on MySQL 8.4, and on the host's exact version.
- **Everything is editable (automatic):** every section is drawn in edit mode from its full sample. Each field must have a
  `data-cms-path` or a place in a panel, otherwise the test fails.
- **Public pages stay clean:** no `data-cms-*` attributes, editor script or editor CSS in public HTML, and no `Set-Cookie`.
  Templates make no database calls.
- **Drafts never leak:** a draft change is invisible to visitors and in the cached HTML. Every `/admin` route, Filament
  resource, operation and CV link is refused in these cases:
  - signed out;
  - with the wrong role;
  - as an admin without a finished code;
  - as a switched-off person.
- **Playwright (Chromium, Firefox, WebKit, iPhone)**, covering the same ground as `DBaaS-Site/tests/e2e` but written new:
  - edit, undo and publish a heading; replace a picture; a lost answer during autosave;
  - add, drag, hide and delete a section; change the menu;
  - add and close a vacancy; a vacancy closing at midnight in London; change an address and follow the redirect;
  - restore an old version; two editors on one page;
  - all four forms; the cookie notice; search.
- **By eye:**
  - screenshots next to `design/screenshots` at 360, 768, 1280 and 1440 px;
  - no sideways scrolling at 320, 390, 1024, 1366 and 1920 px;
  - a keyboard-only pass;
  - a screen-reader spot check by a person (NVDA or VoiceOver);
  - Chrome, Edge, Firefox, Safari; real phones and an iPad (see open questions).
- **Links:** a crawl with zero 404s and zero internal redirects, on staging and again on the live site.
- **Speed on the real host:** Lighthouse CI against the production-configured copy on the cPanel host, behind its password.
  It runs on the five pages and with the limits of `site-behaviour.md`, with the scores agreed before Phase 0.
- **cPanel install test:** set it up from the release zip, without SSH or Terminal, using only `deploy/`'s guide (Phase 7a).
- **Recovery:** an update stopped halfway, the way back, and a restore from the off-server backup (Phase 7a).
- **Eight-task test, no help given (Phase 7b):** change a heading, replace a picture, add a card, move a section, add a
  vacancy, replace a PDF, change the phone number, undo a mistake.

## Before Phase 0: to settle with Arwin and the client

- **Tell the client:** the website and CMS will run on their own cPanel hosting, so there is no monthly Azure cost, **if the
  hosting trial passes on their account.** It is a new build with a new quote and timeline, replacing the proposal's, which
  named Azure and Payload and a 2 to 3 day launch.
- **Permission for the hosting trial** on their account, and from the host:
  - PHP versions in MultiPHP; GD with WebP; MySQL or MariaDB version, and patch cover if it is past its end of life;
  - how often cron may run; whether cron's PHP may use `proc_open` and has `mysqldump`;
  - whether outside SMTP servers can be reached ("SMTP Restrictions");
  - Terminal; Git Version Control; disk and memory limits; Apache or LiteSpeed;
  - a staging subdomain.
- **Off-server backup destination,** and who pays for it (often free at this size).
- **Launch scores:** one set for everything. Proposed: the BRD's 95 for speed, 95 for accessibility and 100 for SEO, on
  the five pages of `site-behaviour.md`. The proposal, the plan and the Next.js CI used 90 for speed.
- **What goes live when saved, with no undo** (the list under "What the client will see"; a change from the Next.js version).
  Is that acceptable?
- **First install by a one-time cron job,** with no install page on the web. This replaces the token-protected `/install` page
  of the first draft.
- **Two admins at handover;** a sole admin's lost phone is reset by a one-time cron job. Still no recovery codes?
- **Who looks after it after handover:** monthly updates, and the move to PHP 8.4 before the end of 2027. Does the chat
  widget stay, and with which provider?
- **Privacy:** how long to keep enquiries and CVs, and that deleted ones stay in backups for up to 30 days.
- Everything still open in `DBaaS-Site/docs/open-questions.md`, each with an owner and a date: SMTP details, Turnstile keys,
  form recipients, certificate PDFs (private unless the client says otherwise, decided before Phase 3), vector logo, meta
  descriptions, the empty /aws-cloud page, the policy corrections, which vacancies are still open, and the rest.

## Not included

As in the Next.js version: free placement of elements, per-text fonts and colours, animations, several languages, online
shop, blog, live co-editing with visible cursors, AI writing. The section definitions leave room to add them later.

## Changes after review (19 Dec 2026)

### From `BUILD-PLAN-REVIEW.md`, taken in

| Review point | What changed |
| --- | --- |
| Phase 4 cannot pass the launch checklist | Phase 4 is a demonstration, not a launch. Phase 7 is split into a rehearsal, a staff trial with training, and the switch; training and the eight-task test come before the switch. Phase 8 is after launch. |
| The host check can pass on an unsuitable account | "The hosting trial": cron's own PHP, a real dump sent off and restored, SMTP, Turnstile, headers, peak disk. Database targets MySQL 8.4 and MariaDB 10.11 / 11.4; older versions only with patch cover. The Flysystem adapter is to be asked for. |
| Cached pages and search can outlive what they show | One `GoLive` path for every live change; the whole cache emptied and search rebuilt each time; pages with vacancies never cached; closed vacancies left out when searching; a generation number against stale renders. The tests are spread over Phases 2, 3 and 6, where the features exist. |
| No-SSH release: first-install and recovery gap | One folder layout with code, data and document root apart; our own `index.php`; install by cron and File Manager; the import refuses only when content tables have rows; a way back that needs only File Manager and phpMyAdmin; a rehearsal. |
| Mail delivery within one minute | Delivery rows, an immediate try, retries per email, failures shown, cron every minute, a worker that cannot pile up, measured on the host. |
| Autosave and Publish | `from` on `set` and the item on `remove` (as in the Next.js version), batch ids for retries, the version check at Publish, and the tests the review names. |
| Draft addresses and permissions | `draft_slug` and `live_slug`, reserved addresses, uniqueness in the database, tests. |
| Media limits | A WebP at the picture's own width, Livewire's limit raised, a 50 MB video through the admin screen, the picture limit measured with GD. |
| Access and recovery | The finished-code middleware on every admin address outside Filament; the person read at every request; two admins; a reset by cron; certificate PDFs private. |
| Decisions to record | Scores, what goes live when saved, privacy and backups, upkeep and chat added to "Before Phase 0". Open questions get owners and dates. The estimate is 29 to 38 developer days, with no date before Phase 2. |

### Where this plan differs from the review

- **One folder layout, not an entry point per layout.** It works on every cPanel account without changing the document root,
  and an update cannot touch the data.
- **Cached pages are still served during an update.** They are published pages, and their styles are kept, so the site stays
  up for those seconds. The review asked to block them.
- **Pages that show vacancies are never put in the static cache**, rather than "until exact expiry is proven". Only Careers is
  affected, and PHP draws it quickly.
- **Search is rebuilt in full** at every live change, not only the affected rows. At about 60 rows that is simpler and cannot
  miss a page.
- **No install page at all.** The first install and a sole admin's phone reset run through a one-time cron job.

### Found in my own review

- Public pages ran through Laravel's session middleware by default. Now they set no cookies (consent, and a cached page that is
  the same as the first one), and a form sent without JavaScript gets its messages without a redirect.
- `vendor/` is built on the developer computer, so `composer.json` pins the host's PHP version.
- cPanel's cron often uses a different PHP from the website's; the guide names the exact program.
- cPanel's "SMTP Restrictions" can block an outside mail server such as Microsoft 365. The trial checks it.
- Windows folders ignore capitals, so locally the page cache would serve `/software-services` instead of redirecting it. The
  cache is kept on a Docker volume.
- The cache rule applies only to safe characters in addresses, and to `HEAD` as well as `GET`.
- Old `build/` files are kept for one release, so cached pages keep their styles during an update.
- Switching releases by one small file, never renaming code that is running, rules out half-old requests and stale OPcache.
- Deleted enquiries stay in backups for 30 days: this goes in the privacy policy, and a restore deletes them again.
- The page counts are corrected: 9 pages, 23 services, 10 policies, 47 addresses.
- Laravel and Filament addresses (`livewire`, `filament`, `build`, `up` …) are reserved.
- Certificate PDFs are private by default, because the content model says they are not shown publicly.

## Status

Saved as `D:\Workspace\Development\DBaaS-PHP\BUILD-PLAN.md` and revised after review on 19 Dec 2026. Nothing has been copied
yet, and nothing in `DBaaS-Site` changes. Phase 0 starts on approval.

# Decisions log

Newest decisions win, and this file wins over every other one, `BUILD-PLAN.md` included. It starts with the PHP project of
19 Dec 2026. "Carried over" holds what was settled in the Next.js version (`D:\Workspace\Development\DBaaS-Site`, Phases 0
to 6) and in the Payload project before it, and still applies here. It is rewritten for PHP, not copied: the full logs stay
in those projects' `docs/decisions.md`.

## 19 Dec 2026: the same website and CMS in PHP and MySQL, on the client's cPanel hosting (decided by Arwin)

- **Why:** the client has only cPanel hosting (Apache or LiteSpeed with PHP and MySQL). The Next.js version needs Node.js and
  PostgreSQL, so it would need Azure at about $30 to $55 a month.
- **What stays the same:** the approved design, all 42 documents (9 pages, 23 services, 10 policies) with their exact
  addresses and the 5 redirects (47 addresses), the prepared content, click to edit with the design protected, and every
  rule in `docs/site-behaviour.md`.
- **Foundation:** Laravel 13 (PHP 8.3+, security fixes until 17 March 2028). **Admin screens** for lists, enquiries, people
  and settings: Filament 5. **Editor:** sections drawn by the server (Blade) for the website and the editor, with a light
  TypeScript and Alpine.js editor built with Vite.
- **Weakest hosting it must run on:** PHP 8.3+, MySQL 8.0+ or MariaDB 10.6+ still patched by the host, cron, no SSH, no
  Composer or Node on the server. The targets are MySQL 8.4 and MariaDB 10.11 / 11.4; MySQL 8.0 and MariaDB 10.6 only with
  the host's written patch cover.
- **Built from scratch in `D:\Workspace\Development\DBaaS-PHP`.** `DBaaS-Site` stays exactly as it is: nothing in it is
  changed and no application code is copied. Its design, content and docs are copied as material.
- **The promise to the client depends on the hosting trial** passing on their own account (`BUILD-PLAN.md`, "The hosting
  trial"). A test cPanel account gives provisional evidence only.
- **The plan is `BUILD-PLAN.md`,** revised the same day after `BUILD-PLAN-REVIEW.md` and a second review ("Changes after
  review"). Work stops for review after each phase. 29 to 38 developer days; no launch date before the re-estimate after
  Phase 2. The new quote replaces the proposal's timeline.
- **Settled in the plan, and therefore decisions here too:**
  - one folder layout on every cPanel account: `dbaas/` (with `current.php`, `artisan`, `releases/`, `data/`) beside the
    document root, which never has to change; our own `index.php`; switching releases by one small file;
  - one way to go live (`GoLive`): revision, 301s, search rebuilt in full, then the whole page cache emptied;
  - a static page cache served by `.htaccess` (`GET` and `HEAD`, no query string, safe characters only) with a generation
    number against stale renders; pages that show vacancies are never cached;
  - public pages have no session and set no cookies; public forms carry no session token;
  - every email is a delivery row with an immediate try and retries by cron every minute;
  - first install by a one-time cron job (`site:install`), no install page; the import fills empty content tables only;
  - migrations only add; the way back needs only File Manager and phpMyAdmin;
  - nightly backups by cron, encrypted, kept 30 days, sent off the server.
- **To agree with the client** (in `docs/open-questions.md`): what goes live when saved, without undo (lists, files,
  settings, redirects); the launch scores; two admins at handover; upkeep after handover; how long enquiries are kept.

## 19 Dec 2026: Phase 0 set-up

### The pack

- **Copied unchanged from `DBaaS-Site`:** `design/`, `content/`, `assets/`, `docs/content-model.md`,
  `docs/site-behaviour.md`, `docs/BRD.md` and `docs/proposal.md`; 171 files, compared byte for byte afterwards.
  `docs/site-behaviour.md` then got a PHP column in its environment settings table. `DBaaS-Site` was not changed.
- **Written new:** `CLAUDE.md`, this file and `docs/open-questions.md`. The Laravel skeleton's own `CLAUDE.md` and
  `AGENTS.md` (Laravel Boost) were not used: Boost is not in the plan's package table.

### Versions, pinned on 19 Dec 2026

- **PHP side:** PHP 8.3 (`config.platform.php` 8.3.0), Laravel 13.48.0, Pest 4.7.8 with `pest-plugin-laravel` 4.1.0,
  Larastan 3.16.0 (level 8), Pint 1.33.0. Pest 5 exists but needs PHP 8.4, so the plan's Pest 4 stays. Filament 5 is added
  in Phase 1.
- **Node side** (developer computer only): Vite 8.4.4, `laravel-vite-plugin` 3.2.1, Tailwind CSS 4.3.5 with
  `@tailwindcss/vite` 4.3.5, TypeScript 7.1.2, `@playwright/test` 1.66.0. Exact versions in `package.json`. Node 24 or newer
  (`engines`). Playwright stays at 1.66.0 because 1.66.1 needs a browser build that is not on this computer, and 1.66.0
  uses the Chromium already there, so nothing had to be downloaded.
- **Left out of the skeleton:** `laravel/pail` and `laravel/pao` (not in the plan), the npm packages `concurrently` and
  `@laravel/multiplex` and the Bunny fonts link (the fonts are self-hosted in Phase 1), the example tests and the welcome
  page. `laravel/tinker` is a developer tool only (`require-dev`).

### Local work

- **PHP runs only in Docker,** on `php:8.3-apache` (Debian), with the extensions the plan needs: `pdo_mysql`, `gd` with WebP,
  JPEG and FreeType, `zip`, `intl`, `bcmath`, `opcache` and PHP's own. GD only, no Imagick, as on the weakest host. Composer
  and the MariaDB client (`mysqldump`) are in the image. `memory_limit` 256M, uploads 64M, as asked of the host.
- **Node and Playwright run on Windows.** `node_modules/` holds Windows builds, so the container cannot run Vite. Therefore
  `composer check` (in the container) runs Pint, Larastan, Pest on MariaDB 10.11 and Pest on MySQL 8.4, and `npm run check`
  (on Windows) runs `composer check` in the container and then `npm run build`. **This differs from the plan,** which put
  `npm run build` into `composer check`.
- **Laid out like the host:** this folder is mounted as `dbaas/releases/dev/`, `public/` as `public_html/`,
  `docker/current.php` and `deploy/artisan` beside `releases/`, and `.local/data/` (not in Git) as `data/`. `media/` and
  `page-cache/` are Docker volumes, because Windows folders ignore capitals.
- **Ports:** app 8400, MariaDB 3407, MySQL 3408, Mailpit 1027 (SMTP) and 8027 (inbox), Vite 5173. They differ from
  `DBaaS-Site` (3300, 3320, 3330, 5433, 1026, 8026), so both can run at once.
- **Databases** on both servers: `dbaas`, `dbaas_test`, `dbaas_e2e`, `dbaas_trial` and `dbaas_trial_restore`
  (`docker/db/init.sql`). Tests refuse a database whose name does not end in `_test` (`tests/TestCase.php`).
- Apache hides its version (`ServerTokens Prod`), as the host should.

### How the code finds the host layout

- **`public/index.php` is our own.** It knows only where `dbaas/` is (`dirname(__DIR__).'/dbaas'`, one line to change at
  install), reads `current.php`, checks the release name and starts that release. Without a valid `current.php` it answers
  503 "The website is being set up". In a plain checkout (with `vendor/` beside `public/`) it starts that checkout, so the
  usual Laravel tools still work.
- **`deploy/artisan` is the launcher** for cron: it reads `current.php` and runs that release's artisan.
- **`app/Support/HostLayout.php`** sees `current.php` two folders above a release inside `releases/`, and then moves
  storage to `data/storage`, `.env` to `data/`, and the public path to the document root named in `current.php`. Nothing is
  configured by hand.
- **`bootstrap/cache/` stays inside the release.** It holds that release's compiled config and package lists, which must
  not be shared with the next release.
- **Public routes live in `routes/site.php`,** in a middleware group `site` that has only route bindings: no session, cookie
  or CSRF middleware. A test checks that `/` sets no cookie.
- **Phase 0's page at `/`** (`HostCheckController`) shows that a page reads the database through the host layout. It answers
  only in `local` and `testing` and gives 404 otherwise. Phase 3 replaces it with the home page.
- **`/up`** is Laravel's own health route: 200 when the app starts. Whether it should also check the database, as the
  Next.js `/api/health` did, is settled in Phase 7 with the host's monitoring.
- `config/filesystems.php` has one small change from the skeleton, so that Larastan's level 8 accepts it.
- The skeleton's `public/robots.txt` (which let every search engine in) was removed: `robots.txt` is drawn by the site in
  Phase 4 from `SITE_ENV`, and a file in the document root would be served instead.

### Checks

- Pint with Laravel's preset (not run on `design/`, `content/` or `assets/`); Larastan level 8 over `app/`, `bootstrap/`,
  `config/`, `database/`, `routes/`, `public/index.php`, `deploy/artisan`, `deploy/current.php` and `deploy/trial/`.
- Architecture tests: no `dd`, `dump`, `ray` or `var_dump`; strict comparisons in `app/`.
- Playwright runs Chromium only for now. Firefox, WebKit and the iPhone project, which the plan wants, need a browser
  download first (asked in `docs/open-questions.md`).
- Files go into Git with LF line endings (`.gitattributes`).

### The hosting trial tooling (`deploy/trial/`)

- **`server-check.php`** reports every item of "Hosting the site needs" for the website's PHP and, run from cron, for
  cron's PHP, and compares the two. It answers 404 unless its file name carries a random token
  (`server-check-<16 or more letters and digits>.php`). It also checks the database features the CMS relies on (exact-case
  slugs, a unique stored generated column, emoji, `FOR UPDATE`), SMTP, Turnstile with Cloudflare's test secret, the backup
  destination and the `.htaccess` rules of the page cache.
- **`backup-trial.php`** (cron only) dumps a test table with `mysqldump` and with our own PHP dump, packs it with test files
  into an AES-256 zip, sends it off the server (FTP, FTPS or S3-compatible), fetches it back, restores it into a second
  database and folder and compares checksums. It refuses databases that hold any table at all (changed on 20 Dec 2026, see
  "Fixes after the review of Phases 0 and 1").
- **SFTP is only checked for a connection** by the trial: sending over SFTP from plain PHP needs the `ssh2` extension,
  which cPanel hosts rarely have. The website itself would use `league/flysystem-sftp-v3`, which needs no extension.
- **`mysqldump` from MariaDB 11.8 insists on TLS;** when the server offers none, the trial tries again without it and says
  so.
- **Tried on this computer** against MariaDB 10.11, MySQL 8.4, Mailpit and Apache: both scripts pass. **Not tried yet:**
  SMTP with STARTTLS or TLS, the FTP, FTPS, S3 and SFTP destinations, and LiteSpeed. The trial on the client's account
  waits for their permission (`docs/open-questions.md`). The steps are in `deploy/trial/README.md`.

## 20 Dec 2026: Phase 1, foundations

### Versions, pinned on 20 Dec 2026

- **Filament 5.12.7** with Livewire 4.4.13. It brings `pragmarx/google2fa` 9.1.0, `pragmarx/google2fa-qrcode` 4.0.0 and
  `chillerlan/php-qrcode` 5.0.5 for the authenticator codes and their QR code.
- **`intervention/image` 4.4.4** (with `intervention/gif` 5.0.4) instead of the plan's version 3: Arwin chose the current
  major version. **`enshrined/svg-sanitize` 1.1.1.**
- Filament's own CSS, scripts and fonts are copied into `public/` by `php artisan filament:upgrade` after every
  `composer install` (`composer.json`, `post-autoload-dump`) and kept out of Git (`.gitignore`). On the host they live in
  the document root, so the release steps (Phase 7) must put them there.

### Design tokens, fonts and icons

- **Tokens** are in Tailwind's `@theme` with `--*: initial`, so none of Tailwind's own colours, sizes or breakpoints exist.
  Spacing counts in pixels (`--spacing: 1px`: `p-24` is 24 px). Breakpoints are named by the design's widths and start one
  pixel above them (`640:` from 641 px, `1000:` from 1001 px, `1120:` from 1121 px), so styles are written mobile first. A
  test compares the stylesheet with `design/README.md` and the mockups.
- **Fonts** (answers the open question; Arwin chose Google Fonts): Plus Jakarta Sans v12 (500 to 800) and Inter v21 (400 to
  600), downloaded once from Google Fonts as variable `woff2`, with their OFL licences in `resources/fonts/`. The Latin files
  are preloaded; the extended Latin files load only when a page uses one of their letters. The Arial fallback faces were
  measured against the letters of the prepared content (`resources/fonts/README.md`), so nothing moves when the fonts arrive.
- **Icons** are read from `design/icons/` at run time, so that folder goes up with every release. Editors are offered 31 of
  the 36; `menu`, `close`, `plus`, `minus` and `chevron-down` belong to the interface.

### Content definitions

- Fifteen field kinds in `app/Cms/Fields/`. Unless a definition says otherwise: one line of text holds 200 characters, a
  paragraph 1,000, a list 100 items, a number 0 to 1,000,000; a picture's description 300 characters. The cards grid is the
  first `Section::define`, and every prepared cards grid passes it.

### Sign-in and people

- **Filament's app authentication is switched on as required for everybody,** because Filament decides that once, when
  the routes are made, not per person. Our middleware (`RequireFinishedCode`, Filament's "required" middleware) then decides
  per person: an editor signs in with a password only; an admin must set up an app first and enter a code at every sign-in.
- **The finished code step is kept in the session** as a keyed hash of the person and their app's secret, so a new or
  removed secret ends every session of that person at their next request.
- **No recovery codes** (as planned), and an admin cannot turn their own app off: only "Set up" is offered. A sole admin's
  lost phone is reset by `php artisan person:reset-app`, run by a one-time cron job; it is not built yet (Phase 6, with
  People).
- A code is accepted for one minute either side of its time (two 30-second steps), for phones whose clock is a little off.
- No "Remember me": sessions follow the limits below.
- **Sign-in limits** in 15 minutes: 5 tries for one address from one place (IP address), 20 for one address, 30 from one
  place. A wrong code counts as a try. The cache keys hold keyed hashes, never the address or the IP address.
- **Password reset:** 3 emails an hour for one address; an unknown or switched-off address gets the same answer and no
  email; the link lasts 60 minutes and works once; a new password signs the person out everywhere (their session rows are
  deleted).
- **Sessions** end after 12 hours without use and after 7 days at most (`EndStaleSessions`). The person is read again at
  every request, so switching someone off or changing their role counts at once. `EndStaleSessions` is put ahead of
  Laravel's sign-in check in the middleware order; otherwise a switched-off person got "forbidden" instead of being signed
  out.
- The session cookie is `Secure` whenever `APP_URL` starts with `https://`, unless `SESSION_SECURE_COOKIE` says otherwise.
- **Admin addresses outside Filament** go into `routes/web.php`, in the `admin` middleware group: `EndStaleSessions`,
  Filament's `Authenticate` and `AuthenticateSession`, then `RequireFinishedCode`. A JSON request is answered 401 or 403
  instead of being sent to the sign-in page. A test walks every admin address signed out, switched off, as an admin without
  a code or without an app, as an editor and as an admin, and fails on a new address until its rules are listed.
- Filament's wording is overridden in British English and plain words in `lang/vendor/filament-panels/` ("Sign in", "Enter
  your code", "Set up your authenticator app"). Headings are in sentence case ("Pictures & files").
- Filament's colour is its own purple for now. Bringing the admin screens closer to the design tokens can wait for Phase 6.
- The local people (an admin and an editor) come from `database/seeders/DatabaseSeeder.php`, which refuses to run outside
  the `local` environment.

### Pictures and files (Phase 1 part)

- **Kinds** are named as `FileField` names them: `image`, `svg`, `pdf`, `video`. A file's id is an uppercase ULID like
  every content id. Versions are only added, so the current one is the highest (`media_versions`).
- **Limits:** 25 MB for a picture, drawing or PDF, 50 MB for a video, with **1 MB = 1,048,576 bytes**, as Laravel, Windows
  and our messages count. The upload field (FilePond) counts in thousands unless told otherwise, so it is told to show sizes
  in 1,024s, and its own limit is set to 50 MB and 200 bytes in its units; Livewire's rule and `MediaLibrary` hold the exact
  limits.
- **Largest picture: 40 megapixels** (`MEDIA_MAX_MEGAPIXELS`), measured in Docker with PHP 8.3, its bundled GD and
  `memory_limit` 256M. The framework takes 35 MB; a decoded 40-megapixel JPEG 164 MB. Whole uploads peaked at 233 MB (3:2),
  249 MB (4:3), 235 MB (16:9) and 238 MB (square); a 50-megapixel 3:2 picture ran out of memory. A web request starts higher
  than the command line, so a 4:3 picture near 40 megapixels may be refused there. **To be measured again on the host.**
- **Besides the megapixels, the memory is estimated before a picture is read:** 4 bytes a pixel for the picture, for its
  largest WebP width and for the encoder's copy of that width, plus 5% and 4 MB, against what PHP has left. A tall picture
  keeps a large copy at 2560 px (a 2560 × 15625 picture needed 371 MB), so it is refused with a message instead of stopping
  PHP.
- A picture is decoded once, turned upright from its EXIF orientation by our own small reader (neither Docker nor every
  cPanel host has PHP's `exif` extension), and each smaller width is made from the one before. WebP quality 80 for photos,
  90 for drawings (PNG, GIF, lossless or see-through WebP). The public files carry no EXIF data.
- **AVIF** is taken only where GD can read it. Docker's GD cannot, so there it is refused with "save it as JPEG or PNG".
- **Originals** of pictures and drawings go to the private store (`data/storage/app/private/media/`). PDFs and videos are
  published exactly as uploaded, so no second copy is kept. They are judged by their first bytes only: nothing on a cPanel
  host can open or re-encode a video.
- **SVG:** `enshrined/svg-sanitize` with our own lists of elements and attributes; links only to `#` inside the drawing, or
  a PNG, JPEG, WebP or GIF written into it; a style element that loads anything from elsewhere is refused rather than
  quietly emptied, which would change the colours without anyone noticing; a document that declares entities is refused;
  the size comes from width and height in pixels or the `viewBox`, at most 20,000 either way.
- **The same file is stored once** (SHA-256 of the upload): uploading it again gives back the first, with its own alt text,
  and the screen says so.
- **The public folder `media/`** is outside every release, so the website writes its `.htaccess` itself and writes it again
  if it was changed: no folder listings, no scripts, nothing whose name starts with a dot, a year's `immutable` cache,
  `nosniff`, and for drawings their own strict content policy with `sandbox`. Checked on Docker's Apache: 200 with those
  headers, 206 for byte ranges of a video, 403 for folders and for `.htaccess`.
- An upload is put together in a hidden folder inside `media/` and moved into place at the end, so a refused or failed
  upload leaves nothing behind.
- **Livewire's temporary upload** takes 50 MB (`config/livewire.php`), and its address stays valid for 15 minutes. That
  address is in the `admin` group too, so only people signed in, with a finished code where needed, can upload. The public
  forms do not use Livewire and keep their own limits.
- **The "Pictures & files" screen** in Phase 1 lists files and uploads one with its alt text and caption, for editors and
  admins. Replacing, versions, "where is this used" and deleting come in Phase 6. The field does not filter file types in the
  browser, so HEIC and QuickTime reach the server and get their message.
- **`<x-cms.picture>`** draws from the plain array `PictureData` makes: a `srcset` of the widths that exist (none for a
  single width or a drawing), width and height of the largest file, lazy loading unless it is the page's main picture
  (`priority`), and the focus point as `object-position`. That inline style is the only one, because it is a value of the
  content, not of the design.
- The browser test that uploads a 50 MB video uses the local `dbaas` database for now, so that video stays in the local
  library. Browser tests move to `dbaas_e2e` when the first pages need fixed content (Phase 3).

### Not done on the host yet

- Phase 1 has run only on this computer. On the host it still needs: the tests, the megapixel measurement with the host's
  GD and memory, the `media/.htaccess` rules on Apache or LiteSpeed, `upload_max_filesize` and `post_max_size` of 64 MB,
  and a 50 MB upload through the real screen. That waits for access (`docs/open-questions.md`).

### Review

- **Phase 1 approved** at review on 20 Dec 2026, as built and recorded above. The questions it raised stay open in
  `docs/open-questions.md` until they are answered: the upload limits, two admins at handover without recovery codes,
  scanning the QR code with a real phone, and Phase 1 on the host.

## 20 Dec 2026: Phase 2, proof of the editor

### Built ahead of the hosting trial (decided by Arwin)

- **Phase 2 is built on the developer computer before the hosting trial has run** on the client's account. The plan said
  Phase 2 needs the trial passed; Arwin chose to build it in Docker meanwhile. It cannot be called done until it is tried
  on the host ("Done when"), and the trial still decides whether the plan holds for this account.

### Versions, pinned on 20 Dec 2026

- **Alpine.js 3.17.6** (it brings `@vue/reactivity` 3.5.48 and `@vue/shared` 3.5.48) and **SortableJS 1.15.7**, all MIT,
  developer computer only: the built bundle goes up with the release. Neither ships TypeScript types, so the editor
  declares the few parts it uses itself instead of adding `@types/alpinejs` and `@types/sortablejs`, which are not in the
  plan's table.

### Design (Phase 2)

- **Two outline colours from the mockups become tokens:** `outline` **#C9A3D7** (the border of an outlined button on a
  light background, and of a card under the pointer) and `deep-outline` **#8C6A9A** (the border of an outlined button on
  dark purple). The mockups use each of them on every page; the README leaves them out and calls the card border "brand"
  on hover, which is read as the mockups draw it.

### Editing (Phase 2)

- **Removing something that somebody else has removed already is no clash:** what the person wanted is what happened, so
  it is applied as "nothing to do", as in the Next.js version. A `move` of something gone and any change inside it are
  still asked, as the plan says.
- **"No" and empty count as nothing.** A yes-or-no that is "no" and a text that is empty are stored by leaving them out,
  so `from` matches whether the editor saw nothing or an empty value.

### Page cache (Phase 2)

- **A page that cannot be kept in the cache is still served.** If the cache folder cannot be written (a full disk, a wrong
  owner), the visitor gets the page drawn by PHP and the problem goes to the log. Emptying the cache after a publish never
  fails quietly: it throws, so the person publishing is told.
- **Emptying the cache also deletes half-written cache files** (`.writing-*`). A render that was writing one could no
  longer move it into place after the emptying anyway.

### Proof content and browser tests (Phase 2)

- **`php artisan cms:proof-content` fills an empty local site** with the home page of `content/site-content.json` (its
  top, the "Core operational principles" cards and the call to action, with the cover picture and the welcome video in
  Pictures & files) and with the Contact and Get a quote pages (name, address and top only), so the buttons go somewhere.
  It publishes through `GoLive` with no person and the reason "import". Like the import it grows into in Phase 3, it fills
  empty content tables only, and it refuses to run anywhere but the developer computer.
- **Browser tests run on a site of their own:** `app-e2e` on **http://localhost:8401**, the same image and release folder
  as the local site, with the `dbaas_e2e` database, `.local/data-e2e` as its data folder, and media and page cache on
  Docker volumes of its own. Before every run Playwright empties it with `php artisan e2e:reset` (run as `www-data`, the
  user Apache runs as), which refuses any database whose name does not end in `_e2e`, then adds the local people and the
  proof content. The local site on 8400 and its database are never touched by tests.

### The editor (Phase 2)

- **The editor lives at `/admin/editor?page=<address>`** (the home page is `home`; the address is matched in exact case),
  in the `admin` group. Its page in the frame is `/admin/editor/canvas?doc=<id>`, drawn from the draft by the website's
  own templates, never cached (`no-store, private`). It talks to the server through JSON addresses in the same group:
  `save`, `publish`, `changes` (for the Publish window), `pictures` and `upload`. Signed out, they answer 401; signed in
  without a finished code step, 403; the editor then says so instead of losing anything.
- **Opening, changing and publishing a page is for every signed-in person who is not switched off**
  (`App\Policies\DocumentPolicy`), editors and admins alike, as the BRD's roles say. The check runs on the server in
  every address.
- **Three stylesheets share one set of tokens:** `resources/css/theme.css` holds the `@theme` block, and `site.css` (the
  website), `editor.css` (the editor around the frame) and `canvas.css` (the editor's marks inside the frame) import it.
  The canvas's script and stylesheet are added only when `$edit` is set, so visitors still get `site.css` and `site.ts`
  alone. The token test reads every stylesheet for one-off colours.
- **A list says what one of its items is called** (`ListField::one()`: "Card", "Button", "Figure", "Contact card"). The
  editor uses it in its buttons ("Move card 2 of 4", "Move card 2 one place earlier") and the Publish window in its lines.
- **The Publish window says what changed in the words of the definitions,** with a section named by its heading
  (`App\Cms\Changes`): "Top of the page › Main heading", "Cards “Core operational principles” › Card 2 › Title",
  "… › Cards: in a new order", "A new page: nothing of it is live yet." A list item of one field is named by the item
  alone ("Top of the page › Button 1"). What still stops publishing is listed under it, with "Show me".
- **One question per field when two people change the same words.** If the person typed on after the save that clashed,
  the question shows their last words, and nothing more is sent for that field until they answer: "Use mine" sends their
  words over the other person's, "Keep theirs" drops them. Escape does not close the question.
- **Cards and buttons move three ways:** dragging the Move handle (SortableJS, Escape puts the item back), the arrow keys
  on the Move handle, and the two arrow buttons on the item's bar. The focus stays on the item that moved and a screen
  reader hears "Card moved to place 3."
- **Words are typed as plain text** (`contenteditable="plaintext-only"`): pasting keeps the words only, Enter is ignored
  in a one-line field, and a field's limit stops typing and pasting at its length. Links in the frame lead nowhere: a
  press on one puts the cursor in its words.
- **Undo and Redo** (buttons, Ctrl+Z, Ctrl+Shift+Z and Ctrl+Y, in the frame too) take back one change at a time; typing in
  one field for up to two seconds is one change. When everything is undone the page says "Saved. Everything is live."
  because the draft is what visitors see again.
- **A picture is changed from Pictures & files or from the computer,** in a window of its own; an upload must be a
  picture (JPEG, PNG, WebP, AVIF or GIF) and is chosen as soon as it is stored. Changing the video itself waits for the
  link and file windows of Phase 5.
- **The editor needs a screen at least 1000 px wide;** on a narrower one it says so. The frame can be shown at computer,
  tablet and phone widths.
- **Browser tests of the editor publish only the Contact page,** so the visitor tests of the home page never see their
  changes, and run one after another with two minutes each, because signing in is slow on the Docker stack.

### Fixes after the review of Phases 0 and 1 (20 Dec 2026)

An outside review gave "conditional approval" with six findings. Each was reproduced first (a scratch script or a test that
failed), then fixed. Phase 3 stays on hold until the hosting trial has run on the client's account and the editor has been
tried there; that is the reviewer's condition and Arwin's call. (Arwin chose to go on locally: "Phase 3 next, before the
trial", below.)

- **The reset email is sent after the page has answered** (`App\Auth\ResetPasswordNotification`, bound over Filament's).
  Filament's own notification is queued, the plan has no queue worker, and `QUEUE_CONNECTION=database`, so the email would
  have waited for a worker that never runs. Sending it inside the request is not an option either: Filament pads the
  answer to 200 ms so that it does not tell whether an address has an account, and an SMTP conversation would show the
  difference. It uses Laravel's `deferred` connection: the job runs after the response, in the same PHP process, with no
  worker. A failure goes to the log only (the person can ask again, three times an hour). *Check on the host:* the
  response must really be released before the mail is sent (`fastcgi_finish_request` or LiteSpeed's equivalent), or the
  timing difference comes back; the trial's `server-check.php` is where to see it. Proof: Pest with the queue on `database`,
  and a Playwright journey on the browser-test site (`password-reset.spec.ts`: one email in Mailpit within seconds of the
  answer, the link sets the password once, the other computer is signed out, nothing for an unknown address).
- **A photo is made smaller before it is turned.** Turning a 24-megapixel photo held three full-size copies and ran out of
  PHP's 256 MB (even an upside-down one). Now the width is limited first and the turn works on the small picture, and the
  memory estimate counts the turn's three copies. Measured in separate processes under a real 256 MB: upright 150 MB,
  upside down 150 MB, turned sideways 207 MB. A narrow and very tall picture that would still not fit is refused with the
  usual message instead of stopping PHP. *To be measured again on the host's GD.*
- **One upload of the same file at a time** (`MediaLibrary::store` takes `Cache::lock('media-upload:<sha256>')`). A unique
  index on the hash would be wrong: an older version of a replaced file keeps its hash. Two people uploading the same file
  at once now get one picture, one version and one set of files (checked with three simultaneous processes on the
  database cache); the second says "was already there". If the lock cannot be had within 60 seconds the person is asked to
  look in Pictures & files and try again. Whatever later replaces a file's current version has to take the same lock.
- **Pictures and files are checked on every edit and at Publish** (`App\Cms\FileReferences`). The editor checked only a
  value that was a whole picture, so setting `hero.image.file` to a PDF, or to a file that no longer exists, was accepted
  and Publish did not look. Now every picture, file and link-to-file reference in a document is found by walking the
  type's fields: a change that adds a new reference is checked when it arrives (one lookup for each change that brings one
  in, none for words or moves), Publish checks all of them, and a reference that was already bad does not stop an
  unrelated edit. The problem gives the field's path. The Publish window lists the same problems as Publish
  (`GoLive::problemsOf`, used by both), so it never offers a Publish that is then refused; "Show me" on a picture's file or
  a link's target goes to the picture or the item that holds it.
- **The backup trial removes only what it made.** It dropped a table called `trial_items` that it had not made, even when it
  had refused the database. Now: the table name is new for every run (`trial_items_` and 8 hex digits) and no dump holds a
  DROP; the databases must be two different ones (also when they are spelt differently for one server) and must hold no
  table at all, checked before anything is written; each table, the work folder and the archive are noted as the run's own
  only after the run made them, and only those are removed; a lock file lets one run work at a time, a second one exits with
  code 3 and touches nothing. A `--keep` run or a run killed half way leaves tables, and the next run refuses until they are
  dropped by hand (`deploy/trial/README.md`, "Trial leftovers"): refusing is the safe side.
- **The trial's disk figure is the peak, measured at each stage** (after the test files and dumps, after packing, after
  fetching back, after unpacking), with the free space and the database storage of the test table beside it. It had been
  taken once after packing and reported 8 MB where the folder held 13 MB; the peak is about three times the test files.
- **Reviewed before committing.** The fixes were read and checked again: `npm run check` and `npm run test:e2e` pass, and the
  backup trial was run on the developer computer's two empty trial databases (both dumps came back row for row, and only its
  own tables and folder were removed; a table it had not made, the same database named twice and the same database reached
  by its IP address were each refused with nothing changed). One gap was found and closed: the Publish window still listed
  only what is missing, so a page with a wrong picture showed Publish ready, was refused, and showed the same window again
  with nothing to fix.

### Phase 3 next, before the trial (decided by Arwin, 20 Dec 2026)

- **Phase 3 starts in a new session, on the developer computer, before the hosting trial,** as Phase 2 did. That sets aside
  the outside reviewer's condition (Phase 3 only after the trial and after the editor was tried on the host); it is Arwin's
  call. The risk is the same as for Phase 2: what the trial finds (PHP version, GD and its memory, the database version,
  whether PHP can answer before it finishes, the page cache's `.htaccess` rules, LiteSpeed) may change work already built.
  Phases 1, 2 and 3 are not done until they have been tried on the host.

## 20 Dec 2026: Phase 3, the whole website (on the developer computer, before the trial)

Built on the developer computer, as agreed above: the hosting trial has not yet run on the client's account. Phase 3 is
not done until the site has been tried on the host.

### Content and import

- **Each section kind follows the Next.js schema** of the same name (fields, choices, limits), rewritten as
  `Section::define`. List entries (certificates, logos, vacancies) have tables of their own; the site, the menu and the
  wording are documents without an address.
- **Defaults sit inside their group**, and a `when` may hold several rules (all must hold).
- **`php artisan content:import`** checks all of `content/` first, then writes everything in one transaction, live, once.
  It reads Markdown with league/commonmark, which Laravel already brings (`Str::markdown()`): no new package. Pictures come
  in with their alt text from `media.json`; certificate PDFs go to the private store. A file link inside long text is
  checked at Publish, like a picture. The release must include `content/` and `assets/` for the import to run on the host
  (Phase 7).

### Drawing pages

- **One `PageData` loader** gathers every file, linked document, card, certificate, logo and open role a page and its frame
  need, one query each. The editor shows `published ?? draft` of the documents a page refers to; visitors only ever get
  `published`.
- **Header and footer:** the header is `display: contents` so its two bars stick on their own; drop-downs open on hover and
  focus; the phone menu is a `<details>` from 1120 px down. In the editor they come from the draft menu. The search link
  waits for Phase 4. The phone bar text is shared once (`View::share('spoken')`).
- **Addresses:** pages, services and policies answer at their live address in exact case; old addresses get a 301 that
  follows the live document (a loop is ignored); anything else gets the finished 404 page, drawn by the exception
  renderer. A test asks for all 47 (42 pages, 5 redirects) and checks that `/IT-services` is a 404.
- **The page cache never keeps a page with a job board or a CV form,** so a closed role disappears at midnight in London
  without anyone publishing. A test with a fake clock crosses midnight.
- **Mockups are content-box; our CSS is border-box.** The mockups' `.sec` holds 1280 px of content with 24 px padding
  outside it, and a padded flex item's basis leaves its padding out. So `--container-page` is `calc(1280px + 2 * 24px)`,
  and the padded form columns add their padding to the basis (contact form 690 px, certificate form 640 px). Without this
  every page was 48 px narrower than its mockup.
- **New tokens:** `--radius-10` and `--text-13` (form hints), both from the mockups.
- **A word too long for its column breaks** (`overflow-wrap: break-word` on the body): a step title with
  "(Prometheus/Grafana)," made `/saas-platform` scroll sideways at 320 px.
- **Smaller layout choices:** the time-line rule uses the outline token; badges on a dark panel sit on small white cards;
  long text has 64 px top and bottom; a process step's label is drawn only by the time-line look (as in Next.js), so the
  "everything is editable" test leaves it out for the other looks; a contact card's second line is its own sublabel or else
  the company detail it links to; a video plays in an `<iframe>` made when the play button is pressed, never before.

### Forms (drawn now, sent in Phase 4)

- **`App\Cms\FormFields` is the one description of every form's fields** (contact, quote, certificate request, CV): the
  template draws from it now, and Phase 4 checks against it. A field with an empty label, or a choice with no options, is
  left out.
- **Form sources are loaded only for a page with a form:** published services (then "Other") and the shown certificates.
  Certificates are named "ISO 9001 quality management", with the subtitle's first letter lowered only when it is a capital
  followed by lower case.
- **As in the mockups and Next.js:** the first option of a single choice is chosen; "(required)" is in brand colour on the
  label line; "(optional)" is plain text in the label; the consent links are in brand colour.
- **The job board:** team buttons follow the order of the departments in the wording; the first role is open, as in the
  mockup; "Apply now" leads to `?role=<key>#<form>`, which chooses the role on the same page and from any other page.
  "Request a copy" on a certificate ticks it in the request form. Without the script the links still lead to the form.

### Working on this computer

- **Composer scripts may run for 20 minutes** (`process-timeout: 1200`): `composer check` ran past the default 300 s once
  the content import tests were added.
- **On the Docker stack every page that is drawn takes about 6 s,** a 404 too, while a kept page or a built file comes back
  at once and artisan alone takes 8 s to start. Most likely it is the Windows folder shared into the container (PHP checks
  every file it loads on each request), not the page code; the hosting trial measures the real figure. The address test
  asks for six pages at a time, and the width checks after it read the kept pages.

## 21 Dec 2026: Phase 4, forms, enquiries and site features (on the developer computer, before the trial)

### Answers at the start (Arwin)

- **Phase 3 was approved** at review, as built and recorded above. It is still not done until it is tried on the host.
- **The hosting trial has not run** on the client's account. Phases 1 to 4 wait for it.
- **Phase 4 is built on the developer computer first,** in Docker with Mailpit for email, as Phases 2 and 3 were. It is done
  only when all four forms work on the staging host, from the visitor to the inbox and the Enquiries list.
- **Downloads:** `@axe-core/playwright` (in the plan's table) may be added for the accessibility scan. `@lhci/cli` may not
  be added for now, so Lighthouse is not part of Phase 4's checks; the speed limits wait for a later answer. The browser
  tests do not load Cloudflare's Turnstile script (not even with its published test keys): Turnstile is tested on the
  server with a stand-in for Cloudflare's answer, and the browser tests run without keys, where the check is skipped
  outside production.

### Forms

- **A form is sent to the page that shows it** (`POST /` or `POST /<address>`). Which form it is comes from that page's
  published form section, never from the request. The page stored with an enquiry is that page's live address, not the
  `Referer` header (`docs/site-behaviour.md` said Referer: superseded).
- **The rate limit is counted in the database cache,** the only store a cPanel host shares between requests ("in memory"
  in `docs/site-behaviour.md`: superseded). Its key is a keyed hash of the address; the address itself is never stored.
- **The visitor's address is the one the web server saw** (`REMOTE_ADDR`), unless `CLIENT_IP_HEADER` names a header such
  as `cf-connecting-ip`; then the last entry of that header. Without an address, all such visitors share one limit, and
  that is logged once a day.
- **Without JavaScript the page is drawn again with its messages,** never redirected, because public pages have no
  session to carry them.
- **Emails are rows in `deliveries`,** saved with the enquiry in one transaction. The address an email goes to is fixed
  when the enquiry is saved; its words are made when it is sent. One try right after the answer to the visitor, then cron
  every minute (`Schedule::call` in cron's own process, because a host may not let PHP start a second one; a run lasts
  at most 50 seconds and `withoutOverlapping(2)` lets the next start two minutes after one dies). An email whose words
  are empty is marked "skipped", not failed.
- **SMTP:** a 10 second timeout; with a user name set, the connection must be encrypted (`require_tls`).
- **Turnstile's site key is written into the page,** so changing the keys needs the page cache emptied (any publish does
  it). Without a secret key every form works except on the live site, where each is refused and the log says why.
- **A role that closed while somebody was writing is kept** as the answer to "Role", by its name: the CV form is checked
  against the roles open now plus the one that was chosen (`taking: true`).
- **Commitments are not offered in the certificate request form** (such as an employer scheme): they have no document to
  send.

### Enquiries (first part)

- **Admins only,** checked on the server in the list, the page and the download (`SubmissionPolicy`). The title of an
  enquiry is "Enquiry from <name>" or "CV from <name>". Opening one changes nothing. Status, notes, filters, CSV and
  deleting come in Phase 6.
- **A file is downloaded through PHP** with `Content-Disposition: attachment`, `nosniff`, a content policy of
  `default-src 'none'; sandbox` and `no-store`, and each download is written to the audit log with ids only.
- **The dashboard shows "Emails not sent"** to admins: how many emails failed for good.
- **The browser-test site's admin has a known authenticator secret** (`ResetBrowserTestSite::ADMIN_APP_SECRET`), so the
  browser tests can sign in. It is set on the browser-test site only, never on the local or a real site.

### Search

- **Search reads `search_index` and ranks in PHP,** in ten steps: the phrase in a title, every word whole in a title,
  words that start title words, parts of a title, a vacancy or certificate name, the title and description, then the
  phrase, whole words, starts and parts in all the text. Then pages before services before policies, then by title
  (`Collator` en_GB). 30 results at most, 2 letters at least, 100 characters at most.
- **A vacancy or certificate counts for the page that shows it:** `GoLive` writes one row per open vacancy for each page
  with a job board, and one per chosen certificate for each page with a certificate grid, with the page's address. A
  vacancy row carries its closing date, so it is left out on the day after it closes without anybody publishing.
- **Lines become sentences in the search text** (a full stop is added where a line has no end mark), so a phrase never runs
  from one heading into the next line.
- **The excerpt** under a result is its description when the words were found in the title; otherwise about 160
  characters from the start of the sentence with the phrase (or the longest word), cut at a space, with "…" where it was
  cut.
- **`/search` has `noindex` and `no-store`,** in the page and in a header.
- **The magnifying glass sits before the header button;** in the phone menu, search is the last line before the button.

### Cookies

- **The notice is in every page, hidden, the same for everyone,** so pages can stay in the page cache. A small script right
  after it shows it before the first paint when the visitor has to choose, and takes "Accept all" and "Reject all" until
  the site's script has started. Without JavaScript there is no notice, as nothing optional can load.
- **The footer link "Cookie settings"** is a button that the site's script shows; it opens the same window.
- **The notice is fixed over the bottom of the page,** so it moves nothing; its window is a `<dialog>` (Escape closes it).
- **What comes later reads `consent()`** from `resources/js/cookies.ts` and listens for the `cookie-consent` event.
- The CMS keeps the words under `site.cookies` with `choicesHeading` and `choicesBody` (the prepared file's
  `cookieBanner`, `preferencesHeading` and `preferencesBody`, mapped on import).

### SEO and headers

- **`App\Cms\Seo` makes every head:** the title and description with their fallbacks, a canonical address made from
  `APP_URL`, Open Graph (`og:title` is the whole title) and a Twitter card, the tab icon, and the company as schema.org
  Organization data, escaped so nothing in the company details can end its `<script>`.
- **Outside production every page has `noindex, nofollow`,** in the page and in `X-Robots-Tag`. In production only the
  search page and the 404 have `noindex`, and they have no canonical address.
- **The share JPEG is made from the widest WebP of 1280 px or less** and kept beside it in the public media folder, the first
  time a visitor's page needs it (so once per publish, as pages are kept). See-through parts become white. **The tab icon
  is a 48 px square PNG** made from the narrowest WebP of at least 48 px; a drawing is used as it is. Both go with the
  file's version folder when it is deleted. The host's GD must make JPEG and PNG as well as WebP: added to the hosting
  trial's checks.
- **`robots.txt`:** in production it keeps search engines out of `/admin` and names the sitemap; anywhere else it keeps
  them out of everything. **`sitemap.xml`** lists every live page, service and policy at its exact address, with the
  day it was published.
- **The security headers are added to every answer by one middleware,** which keeps a header an answer already has (a
  download's stricter content policy). The page cache's own rules send the same headers, so a kept page gets them without
  PHP; they are written again when `SITE_ENV` changes, at the next emptying, so the page cache must be emptied after
  `SITE_ENV` is changed (any publish does it).
- **Built files are kept by browsers for a year** (`immutable`) with `nosniff`: the Vite build writes
  `public/build/.htaccess`, because Vite empties that folder on every build.

### Checks

- **Lighthouse is not run in Phase 4** (`@lhci/cli` is not added). Instead the browser tests check, on a phone, that the five
  pages Lighthouse would score stay under 600 KB and 30 requests and that nothing moves while they load, and axe-core
  checks WCAG 2.1 AA on every kind of page. The time to the largest picture is measured on the host.
- **The first axe-core run found one fault, from Phase 3:** the key figures card (`sections/stats-card.blade.php`) put its
  icon inside the `<dl>`'s items, where only `<dt>` and `<dd>` may be. Each figure is now a `<dl>` of its own beside its
  icon; it looks the same. Every other page and both widths passed.
- **axe-core checks the pages with the cookie notice answered,** and once more with the notice and its window open, so
  that the notice cannot hide a fault of the page or bring one of its own.

### Repository

- **The code is pushed to GitHub and kept up to date** (21 Dec 2026): `origin` is
  https://github.com/karthikeyanp-dev/DBaaS-PHP.git, and `main` is pushed after every commit, after a look at the commits
  for secrets. This replaces "there is no remote, do not push". Which Git repository the client wants is still open
  (`docs/open-questions.md`). Never force-push.

## Carried over (still valid)

From the Next.js version and the Payload project before it. Where the PHP plan does something differently, the plan wins
and the old rule is under "Superseded".

### Scope

- Scope is test.dbaasltd.com: DBaaS Ltd, a UK company, 42 documents and 3 PDFs. Package A: everything editable.
- Targets: mobile LCP under 2 s, WCAG 2.1 AA, UK GDPR cookie consent. The Lighthouse scores are to be agreed (proposed: 95
  for speed, 95 for accessibility, 100 for SEO).
- No Payload and no page-builder product. "Click to edit, design protected": all content can be changed, and sections and
  cards can be added, moved, copied, hidden and deleted, with approved looks only. No free placement.

### Design

- The design to build is "test.dbaasltd.com revamp" (v3) in `design/`.
- Owner's review changes, already in the mockups: section intros sit under their heading, left aligned; "(required)" stays on
  the label line; the home stats card straddles the bottom of the hero; the Progress logo is
  `assets/clients/progress-partner.png` in a pill; home "all services" tiles are tinted with a round arrow button.
- The placeholder stepper on the live /website-services page ("Collect Specimen") is dropped.
- Error colour **#B42318** with a screen-reader "Error:" prefix. Card numbers **#9160A5** and step numbers at **45%** opacity,
  because the mockups' values are too pale to read.
- **Tailwind's own colours, sizes, shadows and breakpoints are switched off,** so a class can only use a value of the design.
  A test checks the tokens against `design/README.md`.
- Plus Jakarta Sans for headings, Inter for body.
- **Icons** come from `design/icons/` only; content may use 31 of the 36, the other five belong to the interface. No icon
  library.
- The header switches between phone menu and menu bar at **1120 px**, and the sticky Call / Get a quote bar with it. The bar
  is `position: sticky`, last in the page wrapper.
- Sub-menus have **two levels** (the cloud platforms under "Cloud computing"), open on hover or with an arrow button, and fold
  open on phones. Company profile and Frameworks are under About; Accreditations is its own item.
- Type details measured from the mockups: card titles, eyebrows, 16 px and 14 px text use line height 1.6; form panel titles
  are 30 px; policy h1 is 52 px; hints are 13 px; fields are semibold; submit buttons are 17 px with 28 px sides.
- Two-column sections use the mockups' flex bases and stack when they do not fit: numbered list 420/480 px, FAQ 340/560 px
  (grow 1:2), numbered process steps 360/520 px (grow 1:1.4).
- Card grids of four that do not fill their rows stay three wide until 1308 px. About "Engineered for certainty" and
  "Capabilities & support" are four columns. IT "Value" and Careers "Culture" use unboxed cards.
- "Three in a row" never shows four. "Four in a row" shows three on a smaller computer when the last row would not be full,
  as the mockup of About does.
- Service tiles and related-service cards show the service name; catalogue cards show the longer card title.
- A hero with one paragraph uses the 18 px body style; the bold lead is the short line above it.
- In numbered lists with the heading on the left, the heading stays in view until the list has passed.
- Button labels may wrap on phones. Below 1000 px policy pages keep "Other policies" under the body and hide "On this page".
- Company profile panel: normal section space after a hero or at the end of a page, as in the mockup on About.
- **Colours follow from the place** where a free choice could break the design: trust panels are dark, light, dark; only the
  dark style of the process steps stands on dark purple. Buttons find their colours on dark backgrounds themselves.
- Two logos are white, "HM Government G-Cloud supplier" and "Crown Commercial Service supplier", for dark purple only. On a
  light background the logos of the same names without "supplier" are used.
- Own choices where no mockup shows it: wide text is 1040 px at most, a video 960 px; a process step without a text is drawn
  smaller; numbers stand on the left when no card of the section has an icon; "On this page" in policies does not mark the
  current part. Contact and quote pages: the introduction is in normal text and the names of the four steps end with a full
  stop, as in the mockup.
- Questions, jobs and phone menu groups open without scripts (`<details>`). A video loads nothing before a visitor presses
  play.
- No scroll animations and no promotional pop-up. The search page and the cookie notice have no mockup: both are made from
  the existing colours and building blocks. The magnifying glass stands before "Get a quote"; on phones the search is the
  last line of the menu.

### Pages, addresses and SEO

- Every current URL is kept, matched exactly and case-sensitively. `/home` and deeper paths are 404s.
- Real 301s, with the query string kept: /about-us, /contact-us, /privacy, /profile-download (to the company profile page)
  and /software-services (to `/Software-services`, which must not loop).
- "Cloud computing" is a service. "Get a quote" goes to /get-quote; contact buttons go to /contact.
- Breadcrumbs: Home / hub / service; Home / Policies (no link) / policy; frameworks have no hub.
- An unknown address gets the finished "Page not found" page from the server, header and footer included, with status 404.
- Publishing refreshes the whole public site at once, because shared parts are on every page.
- Without an SEO description a page uses its own introduction, cut to 160 characters. Without a share picture it uses its
  hero picture. A shared link shows a JPEG, because pictures are stored as WebP; the JPEG, and a PNG for the browser's tab,
  are made when first asked for and kept.
- Every page is hidden from search engines unless `SITE_ENV=production`: in the page, in a header and in `robots.txt`. The
  sitemap lists published pages only.
- Links are plain links; a page is small, so a full load is quick.

### Editing

- **The editor shows the real page in a frame,** drawn with the website's own templates and stylesheet, so phone and tablet
  widths are real. The computer width is at least 1120 px and is scaled down on smaller screens. The editor needs a screen of
  at least 1001 px; smaller ones get a message and the links to the other admin pages.
- Words are typed on the page. Icons, links, pictures and the look of a section have a small window beside them. There is no
  form view and no separate preview.
- **Saved by itself** 0.8 seconds after the last change, and at the latest after 5. Without a connection it keeps trying and
  says so. Typing without a pause of a second is one step of undo.
- **Two people on one page:** changes to different things are both kept. When both change the same thing, the second change
  is not saved over the first: the editor shows both versions and asks. That window cannot be closed without an answer.
- **Publish lists what will change** in plain words, and what is still missing with a "Show me" button. Required fields that
  are empty stop publishing; a picture without a description is only pointed out. "Saved. Everything is live" compares the
  content, not version numbers: changes that were taken back count as live.
- **A draft may be unfinished, a published page may not.** Saving checks the shape and the limits; publishing also lists what
  is missing.
- Cards can be moved by dragging (mouse or finger), with the arrow keys on "Move", and with two arrow buttons.
- **Cards and buttons can be hidden.** The server leaves them out of the public page, and they do not count in the numbers on
  the cards.
- **The focus point and the description belong to the place on the page,** starting from those of the file. The same picture
  can be cropped and described differently elsewhere.
- **A field can depend on another** (`when`): the hero asks for a video only when it shows a video.
- **A section is stored flat:** its id, type, "hidden", then its fields and options.
- **Long text is a small tree of our own,** never HTML, so nothing unsafe can be stored. Links to pages and files keep their
  id, so they survive a change of address. In the editor (Lexical) such a link is `https://cms.invalid/document/<id>`, an
  address that can never be followed. Whatever is typed or pasted is reduced to what the tree can hold. Shift+Enter starts a
  new paragraph, because a line break inside one cannot be stored.
- **What a section shows is chosen in that section:** staff pick the services, certificates and logos there and put them in
  order there. Services, certificates, logos and vacancies that are not live are never drawn, also not in the editor.
- A list never carries its own place on the page: width and position belong to an element around it, because the editor puts
  an element around each list for "Add".
- A form and the job board can stand once on a page (`once` in the definition, checked by the server). The gallery shows them
  as "Already on this page". The gallery draws each section from its sample with the real template, in a small frame made
  only when it comes into view.
- **Header, footer and phone bar** are drawn in the editor from the draft menu, each with "Shows on every page". The main menu
  is changed in an outline window beside the header (three levels; Move in and Move out rebuild an item for its new level);
  the header button, the footer and the phone bar are changed in place. Company details are shown in the editor but changed
  in Settings, with the note "Company details are changed in Settings".
- **One Publish for the page and the menu together:** the window lists the changes per document with a tick for each, and
  publishes the ticked ones in one transaction, or none. The menu and any other document beyond the page is ticked only when
  this person made its last change; otherwise it is not ticked and the window says who did.
- **Publish checks** (warnings, publishing still possible): sample words from the gallery left in a section (field by field,
  link words left out); a page going live for the first time that no menu item or link leads to; a search title over 60 or a
  description over 160 characters; a link that types the address of a page of this website instead of choosing the page.
- **History** lists the versions that were live. "Bring this version back" turns it into ordinary operations, so it is one
  step of undo, keeps the address, and is not live until Publish. The import writes a first version of every document,
  called "What the website started with".
- "Change" beside each service, certificate and logo in the list of a section opens a window with its fields and "Also shown
  on: …". Company details, the words of the forms and vacancies carry a link to where they are changed, opened in a new tab.

### Addresses and the bin

- **Only admins change the address of a page that is or was live, or delete such a page,** and only admins bring a live page
  back or remove it for good. Nobody changes the home page's address; anybody may change the address of a page that has never
  been live. The server checks the role for each of these, also when it arrives as an operation.
- **Deleted pages go to a bin** with their history, from which they can be brought back. Before a page is deleted, the
  editor says what links to it, which old addresses lead to it and whether it is live, and asks where its address should
  lead: a live page, or "Page not found". The home page cannot be deleted. Brought back, a page is a draft that is not live,
  with `-2` added when its address was given away. Only "Remove for good" deletes it from the database.
- **A new address goes live with a redirect from the old one.** Redirects point to the page, not to an address, so they never
  make a chain or a circle. A page that takes an address over removes the redirect that had it. Redirects say why they exist
  (`import`, `address`, `deleted`, `manual`).
- New pages get their address from their name (`Our partners & friends` becomes `/our-partners-friends`), start with their
  name as the heading and no sections, and are not live until published. A copy has ids of its own and the address `…-copy`.

### Lists, files and settings

- Editors may delete vacancies, certificates and logos into a bin and bring them back; only admins remove them for good.
  Editors may also delete pages that have never been live.
- Delete takes an entry off the website at once. Pages that had chosen it keep their choice, so it stands in its old place
  when it comes back. A vacancy in the bin keeps its key, so a visitor who still has the old form open never applies for
  another job.
- **A vacancy disappears by itself after its closing date,** at the end of that day in the United Kingdom.
- Warnings: a role that is closed or past its closing date, and a new certificate or logo that no page shows yet.
- **Who gets the forms by email is a record of its own** (recipients). For an editor it does not exist: the server neither
  sends it nor takes changes to it. It is never part of what a page or the editor is drawn with.
- **Only admins delete files and enquiries, and for good.** A file used on a live page or in a draft cannot be deleted: the
  places are listed. When only History or the bin still uses it, there is a warning with the numbers first. "Where is this
  used" looks for the file's id in every document, draft and published, of every kind.
- **Replacing a file keeps its id,** so every page that uses it shows the new one at once, after a window that lists where it
  shows. The old version stays under "Earlier versions" and can be put back; putting back swaps the two, so nothing is lost.
  A picture can only be replaced by a picture, a PDF by a PDF. File search covers the name, the description and the caption.

### Sign-in and people

- **Admins need a code from an authenticator app** as well as the password; editors need the password only. The app is set up
  at the first sign-in. There are no recovery codes (still asked in the open questions). For a lost phone another admin
  chooses "New authenticator app", which clears the app and signs that person out; the window warns to check that it is
  really them asking.
- A session ends after 12 hours without use and after 7 days at the latest. Resetting the password signs out everywhere.
- Limits in 15 minutes: 5 tries for one address from one place, 20 for one address, 30 from one place. Reset emails: 3 an
  hour; the link works once, for 60 minutes. The network address of a try is kept for one day.
- **Admins add people under People.** The person gets an email with a link to choose their own password: it works once, for 3
  days. Nobody sets a password for somebody else. "Send the link again" ends the earlier link. "Forgot your password?" never
  ends an invitation that lasts longer, and whichever link is used first ends the others.
- **Accounts are switched off, never deleted,** so the name stays with what the person changed. Switched off: signed out
  everywhere, links end, sign-in refused. Switched on again: the same password works.
- **Nobody can lock everyone out.** Nobody switches themselves off or takes away their own admin role, and the last admin who
  can sign in cannot be switched off or made an editor. Each change locks the accounts first, so two admins at the same moment
  cannot get round it. A new role counts at once, also for people who are signed in.
- A name or email address cannot be changed (still asked in the open questions).

### Redirects

- Admins add, change and remove redirects under Settings, besides those from the import. A target is a live page chosen from a
  list (it follows the page when its address changes), a file of the website or an `https://` address.
- Refused on the server: the home page, the admin and editor, the reserved addresses, the website's own addresses, an address
  that has a redirect already, a live page or one waiting to go live, a redirect to itself or in a circle, `javascript:` and
  other kinds of address, `http://` of another website, and addresses with a name or password in them.
- Chains are never stored: a target that is itself redirected is followed to its end, and redirects that led to a new old
  address are moved to the end as well.

### Forms and enquiries

- Four forms: contact, quote, certificate request, CV. One description per form draws the fields, checks them in the browser
  and checks them again on the server. The kind of form is fixed by its address, never by the request.
- Order of checks: honeypot, then all fields and the file together, then rate limit, then Turnstile, then save, then email.
  A filled honeypot gets the normal "could not confirm" error, not a false success.
- What was typed and the chosen file stay after an error. An error summary takes the focus and links to each field. A field
  with an error is checked again as it changes; other fields are not judged while typing.
- Files: 5 MB at most, judged by content, and the content must match the extension. Word files with macros are refused, old
  `.doc` files as well as `.docx`. Always served as a download, never cached, only to signed-in admins, and opening one is
  written to the audit log.
- Rate limit: 5 valid submissions per visitor address in 10 minutes. Only the last entry of `X-Forwarded-For` is trusted, or
  the header named in `CLIENT_IP_HEADER`. The address is not stored or logged.
- Turnstile loads on first contact with a form and fails closed. Our server does not send the visitor's address to
  Cloudflare. Its keys are read while the site runs, so one release serves staging and the live site.
- A failed email never loses a submission and is logged without personal data. Files are never attached. The confirmation
  email contains nothing the visitor typed except their name, and not even that if it looks like a link. With an SMTP user
  name set, an unencrypted connection is refused.
- The CV form has an optional "Role" list that "Apply now" fills in. A job that closed while somebody was writing is kept as
  the answer to "Role", by its name. The certificate form's tick box confirms accuracy, not consent, and is stored as such.
- The body of a form is limited to 8 MB, so a file slightly over 5 MB gets our own message.
- An enquiry is stored in the words the visitor saw (field, label and answer), so it can still be read after a label or an
  option has changed.
- Without JavaScript the Next.js version showed the phone number and email address instead of the button, because Turnstile
  needs JavaScript. The PHP plan adds that a form answer never needs a session: the page comes back with its messages, not a
  redirect. Both are squared in Phase 4.
- **Enquiries** (admins only): status, notes, filter, search, a spreadsheet (CSV) and deleting. Opening an enquiry never
  changes its status. An enquiry is "new" or "handled"; a CV is "new", "reviewing" or "closed". Notes are never overwritten
  unseen: when somebody else saved them since the page was opened, both versions are shown. The CSV holds what the filter
  shows, every page of it, in UK time with a column per question; a cell that starts like a formula gets an apostrophe in
  front. Deleting takes enquiries and their CVs for good, at most 100 at a time; the log keeps ids and numbers, never names,
  email addresses, the words of the notes or what was searched for.
- Nothing is deleted by itself until the client decides how long enquiries and CVs are kept.

### Pictures and files

- **Judged by content, not by name.** Allowed: JPEG, PNG, WebP, GIF, AVIF, SVG, PDF, MP4 and WebM. Moving pictures, HEIC and
  QuickTime are refused with a message that says what to do. Limits we chose: 25 MB for a picture or PDF, 50 MB for a video.
- **Pictures are resized once, at upload,** to WebP in the widths 160, 320, 480, 640, 960, 1280, 1920 and 2560, up to their
  own width. The picture block announces only the widths that exist, so a small logo is not shown as a speck.
- **Originals go to the private store,** because a photo can hold the place where it was taken. The public versions have no
  such notes.
- **SVGs are read and written again** with only safe elements and attributes. One that cannot be read is refused.
- **An address always gives the same content** (`/media/<id>/<version>/<name>`), so browsers keep files for a year.
- The same file is stored only once.

### Cookies, search and headers

- Cookie notice with "Accept all" and "Reject all" in the same size and colour, plus settings; a test keeps them alike. Two
  optional kinds, analytics and functional, off until chosen. One cookie, `cookie_consent`, six months, no identifier. Taking
  back a choice reloads the page. The notice shows before the first paint and moves nothing. If a required text is empty, or
  both optional kinds lose their name, the notice is hidden and everything optional stays off.
- Nothing optional is on the website yet. Whatever comes later, such as statistics or a chat, has to read the consent first.
- Search at `/search`: works without JavaScript, `noindex`, covers pages, services and policies. Title matches first, then
  names of vacancies and certificates, then page text. Queries are not stored.
- Headers: no content sniffing, referrer policy, no framing by other sites, camera, microphone and location off, a content
  policy for base address, plugins, framing and form targets, HSTS in production. No script policy: cached pages are the same
  for everyone, so they cannot carry a nonce. The editor's own frame needs same-origin framing to stay allowed. Uploaded
  drawings and visitors' files keep their own, much stricter content policy.

### Accessibility

- A skip link is the first stop on every page. Footer column headings are h2. Card titles are h2 in a section without a
  heading.
- Service-level tables can be scrolled with the keyboard. The contact bar is part of the header.

### Content

- `content/site-content.json` and `content/media.json` were exported from the Payload project's CMS on 15 Dec 2026 and
  checked against its prepared texts. The format is in `content/README.md`. The renames from prepared names to CMS names are
  at the top of `docs/content-model.md`.
- Pages with their own mockup use the mockup copy; the others use the crawled text with British spelling. Sections without
  source content are left out, not filled from another page.
- 13 service pages have an introduction we wrote from their own list; they are drafts for the client to approve:
  artificial-intelligence, branding, branding-and-infographic, consulting-services, custom-software-development,
  digital-marketing, it-governance-services, it-support-services, microsoft-cloud, mobile-app-development,
  qa-testing-services, saas-platform, web-design-and-app.
- Branding and infographics uses the branding service material instead of the duplicated software copy. Cloud computing uses
  the platform catalogue and cloud summaries instead of the software audit copy.
- "Progress" is a partner, not a client. Partner logos without a picture show as text pills.
- The pictures in `assets/editorial` are generated and illustrative (people, workplaces, devices), except the profile cover
  (page 1 of the company profile PDF) and the office map.
- The office map uses © OpenStreetMap contributors data (https://www.openstreetmap.org/copyright, ODbL). Keep the
  attribution.
- The home video is the first 59.6 seconds of the current site's Welcome.mp4, ending before its non-UK contact slide.
- The service category names in the contact and quote forms ("IT services", "Web and app services") are in
  `wording.serviceCategories`, so they can be edited.

### Working rules

- The content import fills an empty database and refuses any other. Emptying a database that holds typed content needs
  Arwin's OK each time, with a safety copy first.
- A migration that has run is never changed; migrations only add.
- Tests have databases of their own, emptied on each run; the test code refuses any other name.

## Superseded (history only, do not build from these)

- **Azure and the Next.js stack:** App Service, PostgreSQL Flexible Server, Blob Storage, Front Door, Node on the server,
  Next.js, React, `pg`, `next/image`, `next/font`, the proxy, pages and search kept in memory, `pnpm` commands. Replaced by
  Laravel on cPanel, the page cache, `search_index` and our own commands.
- **The proposal's hosting and timeline** (Azure, a 2 to 3 day launch). A new quote and timeline replace them.
- **Our own QR code and code check** (Next.js Phase 1). Filament's app authentication does it here.
- **The first admin from the command line** (`pnpm person:add`). Here `site:install`, run once by cron, invites the first
  admin from `INSTALL_ADMIN_EMAIL`; a sole admin's lost phone is reset by `php artisan person:reset-app`, run once by cron.
- **Everything as a document with undo and Publish, lists and settings included** (Next.js Phase 6), and "a new order of a
  list waits for Publish". Here vacancies, certificates, logos, their order, files, settings, recipients and redirects change
  the website when saved, without undo, and History brings an earlier version back (to agree with the client). Pages,
  services, policies and the menu keep undo and Publish.
- **Dragging cards without a library** (Next.js). Here SortableJS, with the Move buttons and arrow keys as before.
- Payload CMS in the proposal, in BRD item ENH-001 and in the Payload project, with everything that followed from it: its
  collections, globals, blocks, plugins, storage adapters, `pnpm seed` and `payload.config.ts`.
- The "first user becomes admin" rule, and the Payload project's Editor role that could change redirects and navigation but
  not settings. Roles here are as in `BUILD-PLAN.md`.
- The first plan (dbaasltd.co.in, WordPress, cheap VPS), the v2 mockups, the fonts Fira Sans and Roboto, the BRD's price and
  timeline section.
- A token-protected `/install` page (first draft of the PHP plan). There is no install page at all.
- **The page of an enquiry from the `Referer` header,** and **the form rate limit "in memory"** (`docs/site-behaviour.md`,
  "Forms"). Here the page is the live address of the page the form was sent to, and the limit is counted in the database
  cache (21 Dec 2026).

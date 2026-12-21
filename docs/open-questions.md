# Open questions

Keep this list current. Move answered items to `docs/decisions.md` with the date. "Prepared" means the text or value is
already in `content/site-content.json`.

Each item names its **owner** (Arwin, the client, or the developer) and the date it is **needed by**, with the phase that
waits for it. The dates are the developer's proposal from the plan's estimates (the longer one of each phase): Phase 1 from
21 Dec 2026, no work from 24 Dec to 1 Jan, Phase 2 from 4 Jan 2027, Phase 3 from 11 Jan, Phase 4 from 18 Jan, Phase 5 from
25 Jan, Phase 6 from 3 Feb, Phase 7 from 9 Feb (the switch to live from 15 Feb). Review stops and waiting for answers move
them. **They are planning dates for the questions, not a launch date:** none is promised before the re-estimate after
Phase 2. Arwin confirms or changes them.

## The new build on cPanel (from `BUILD-PLAN.md`, "Before Phase 0")

- [ ] **Tell the client** that the website and CMS will run on their own cPanel hosting, with no monthly Azure cost, **if the
  hosting trial passes on their account.** It is a new build with a new quote and timeline, replacing the proposal's, which
  named Azure, Payload CMS and a 2 to 3 day launch. The editor stays at /admin, with no licence fees.
  *Arwin · 21 Dec 2026 (now).*
- [ ] **Permission for the hosting trial** on their account (`deploy/trial/README.md`), and a cPanel login or someone who can
  upload the files and add the cron jobs. A test cPanel account first, if access takes time (provisional evidence only).
  *Arwin, with the client · 21 Dec 2026. Phases 2 and 3 were built on the developer computer ahead of the trial (Arwin,
  20 Dec 2026); neither is done until the trial has passed and both have been tried there (4 Jan 2027).*
- [ ] **From the host,** for the trial: PHP versions in MultiPHP; GD with WebP, JPEG and PNG (the share picture and the tab
  icon are made as JPEG and PNG); `mod_headers` or LiteSpeed's support for `Header set` in `.htaccess`; the MySQL or MariaDB version, and written patch
  cover if it is past its end of life (MySQL 8.0 since April 2026, MariaDB 10.6 from July 2026); how often cron may run;
  whether cron's PHP may use `proc_open` and has `mysqldump`; whether outside SMTP servers can be reached ("SMTP
  Restrictions"); Terminal; Git Version Control; disk and memory limits (the trial measures the real peak of a backup, about
  three times its test files); Apache or LiteSpeed; whether PHP can send the answer before it finishes (PHP-FPM or
  LiteSpeed: the password-reset email is sent after the answer, and `server-check` reports it); a staging subdomain.
  *Client (asks the host) · 4 Jan 2027, before Phase 2.*
- [ ] **Off-server backup destination** (FTP or SFTP to another host, or S3-compatible storage such as Cloudflare R2 or
  Backblaze B2), and who pays for it (often free at this size). Then the one Flysystem adapter for it, which the plan says to
  ask about before adding. *Client, with Arwin · 4 Jan 2027, so the trial can send a real backup there. Needed at the latest
  for the rehearsal (9 Feb).*
- [ ] **Launch scores:** one set for everything. Proposed: the BRD's 95 for speed, 95 for accessibility and 100 for SEO, on
  the five pages of `docs/site-behaviour.md`. The proposal, the plan and the Next.js CI used 90 for speed.
  *Arwin, with the client · 4 Jan 2027, before Phase 2.*
- [ ] **What goes live when saved, with no undo:** saving, deleting or restoring a vacancy, certificate or logo and their
  order; replacing a file or putting an earlier version back; settings and form recipients; redirects; restoring any of these
  from History. History can still bring an earlier version back. A change from the Next.js version, where all of it waited
  for Publish. Is that acceptable? *Arwin, with the client · 3 Feb 2027, before Phase 6.*
- [ ] **First install by a one-time cron job,** with no install page on the web (replaces the token-protected `/install` page
  of the first draft). *Arwin · 9 Feb 2027, before Phase 7.*
- [ ] **Two admins at handover;** a sole admin's lost phone is reset by a one-time cron job. Still no recovery codes? Phase 1
  was built without them, and an admin cannot turn their own app off. *Client · 23 Dec 2026, end of Phase 1.*
- [ ] **Who looks after it after handover:** monthly updates, and the move to PHP 8.4 before 31 Dec 2027, when PHP 8.3's
  security fixes end. Sign-in, storage and security are partly our own code. *Arwin, with the client · 8 Jan 2027, for the
  re-estimate after Phase 2.*
- [ ] **Privacy:** how long to keep enquiries and CVs before they are deleted (BRD BAQ-10), and that deleted ones stay in
  backups for up to 30 days. Both go into the privacy policy. Until it is decided, admins delete them by hand and nothing goes
  by itself. *Client · 3 Feb 2027, before Phase 6.*
- [ ] **Phase 1 on the host:** run the tests there, measure the largest picture GD can resize in the host's memory (also a
  24-megapixel photo taken upside down and one taken on its side, which GD turns), check the
  rules of `media/.htaccess` on its Apache or LiteSpeed (cache, `nosniff`, no listings, no scripts) and upload a 50 MB
  video through the real screen. Also whether its GD reads AVIF (without it AVIF uploads are refused with a message).
  *Developer, with the trial's access · 4 Jan 2027.*
- [ ] **Phase 2 on the host:** run the tests there; publish from the editor and measure the time until a visitor sees the
  change; check that the page cache's `.htaccess` rules serve finished pages on its Apache or LiteSpeed (and refuse
  `/page-cache/` itself); ask for a password reset and see the email arrive within seconds, with no queue worker; and see
  whether autosave feels quick on shared hosting. On the developer computer a publish takes
  about 0.2 seconds and a cached page about 5 milliseconds. *Developer, with the trial's access · 4 Jan 2027.*
- [ ] **Phase 4 on the host:** all four forms on staging with the client's SMTP, Turnstile keys and recipients, from the
  visitor to the inbox and the Enquiries list; the time to the inbox; a CV downloaded by an admin and refused to an editor;
  Turnstile seen working in a browser; the security headers on a kept page and on `public/build/` files; the share JPEG,
  the tab PNG, `robots.txt` and the sitemap; the public-site part of the BRD checklist (section 15). *Developer, with
  staging · 18 Jan 2027.*
- [ ] **Which PHP version the website will run on the host** (8.3 or 8.4). `composer.json` pins 8.3.0 until we know, and the
  Docker image follows it. *Developer, from the trial · 4 Jan 2027.*
- [ ] **The host's exact database version,** if it is neither MySQL 8.4 nor MariaDB 10.11: the tests then also run on it
  locally. *Developer, from the trial · 4 Jan 2027.*
- [ ] **Cron every minute or every 5 minutes?** BRD BR-003 wants an enquiry in the inbox within one minute. If the host allows
  only every 5 minutes, a new target is agreed with the client. *Client (the host's answer), then Arwin · 18 Jan 2027, before
  Phase 4.*

## Needed from Arwin

- [ ] **May the trial's upload code be tried locally first?** The FTP, FTPS, S3 and SFTP parts of `backup-trial.php`, and SMTP
  with STARTTLS or TLS, were not tried yet. A local S3 stand-in and an FTP server would each be one more Docker image to
  download (not in the plan). Without them, they are first tried on the client's account. *Arwin · 4 Jan 2027.*
- [ ] **Firefox, WebKit and the iPhone project for Playwright.** Only Chromium is on this computer; the others need a download
  (`npx playwright install firefox webkit`, a few hundred MB). *Arwin · 11 Jan 2027, before Phase 3.*
- [ ] **Is the editor easy enough?** Phase 2 is done when Arwin, and ideally someone from the client, try it on the host and
  say it is easy. Who from the client can try it? Until the host is ready it can be tried on the developer computer at
  http://localhost:8400/admin/editor, signed in as the local editor: the home page, its cards and call to action; Contact
  and Get a quote have their top only. *Arwin · 8 Jan 2027, end of Phase 2.*
- [ ] **The editor's words so far:** "Saved. Not live yet." and "Saved. Everything is live." beside the page's name;
  "Publish this page", "Publish now", "Not now"; "Somebody else changed this at the same time" with "Yours", "Theirs, saved
  already", "Keep theirs" and "Use mine"; "Choose a picture", "Add a picture from your computer"; "Move card 2 of 4",
  "Move card 2 one place earlier"; "See it live"; "Visitors see the changes now. Publishing took 0.2 seconds." Ours; change
  any of them. *Arwin · 8 Jan 2027, end of Phase 2.*
- [ ] **The words of the editor's windows** (Page settings, Add a section, the gallery's descriptions, Main menu, History, the
  bin, the publish checks). Trying them is the best check; the descriptions in the gallery are ours.
  *Arwin, with the client · 11 Feb 2027, staff trial (Phase 7b).*
- [ ] **Scan the QR code with a real phone** at the first admin sign-in. "Cannot scan it?" shows a key to type instead.
  *Arwin · 23 Dec 2026, end of Phase 1.*
- [ ] **People:** a name or email address cannot be changed. A mistyped address means switching that account off and adding
  the right one. Is that enough? *Arwin · 3 Feb 2027, before Phase 6.*
- [ ] **Enquiries:** search words in the address of the list (`?q=Smith`) can end up in the browser's history. Keep it, or
  send the search without putting it in the address? *Arwin · 3 Feb 2027, before Phase 6.*
- [ ] **Upload limits we chose:** 25 MB for a picture or PDF, 50 MB for a video, and 40 megapixels for the largest picture.
  Are they enough? On this computer 40 megapixels fits in PHP's 256 MB for the usual photo shapes (peak 233 to 249 MB), and
  a 50 MB video goes through the real screen; a very tall picture is refused with a message. The host's numbers come from
  the trial. *Arwin · 23 Dec 2026, end of Phase 1.*
- [ ] **Client Git repository to push to.** There is no remote yet. *Arwin · 9 Feb 2027, before Phase 7.*
- [ ] **Cloudflare's Turnstile Privacy Addendum** (https://www.cloudflare.com/turnstile-privacy-policy/) must be mentioned in
  the privacy policy of a site that uses invisible Turnstile. Please approve a sentence. *Arwin, with the client · 15 Feb 2027,
  before the switch.*
- [ ] **Lighthouse CI (`@lhci/cli`)** for the speed, accessibility and SEO scores. Not agreed on 21 Dec 2026, so Phase 4
  has no Lighthouse check: the browser tests check WCAG 2.1 AA with axe-core, and the weight, requests and layout shift of
  the five pages on a phone; the time to the largest picture is not measured. It would use the Chromium already here (tens
  of MB of npm packages). Needed for the launch scores.
  *Arwin · 9 Feb 2027, rehearsal on staging (Phase 7a).*
- [ ] **Turnstile in the browser tests:** loading Cloudflare's script with its published test keys was not agreed on 21 Dec
  2026, so the browser tests run without keys and Turnstile is tested on the server only. It is first seen working in a
  browser on staging with the client's keys. *Arwin · 18 Jan 2027, staging (Phase 4).*
- [ ] **Accessibility:** a check by a person with a screen reader (NVDA or VoiceOver). Automated tests find only part of the
  problems. *Arwin · 9 Feb 2027, rehearsal on staging.*
- [ ] **Real devices:** a mid-range Android phone, an iPhone and an iPad, upright and sideways, and Safari on a Mac.
  *Arwin · 9 Feb 2027, rehearsal on staging.*
- [ ] **Statistics:** does the client want any, and which service? The cookie notice asks about them. Without one, the name of
  that kind is emptied, so that visitors are not asked for nothing; the same goes for "Extra features" without a chat.
  *Arwin, with the client · 18 Jan 2027, before Phase 4.*

## Needed from the client

- [ ] **SMTP details** of the mailbox the forms will use (cPanel mail or their own), and an address for the trial's test email.
  An outside server such as Microsoft 365 may be blocked by the host's "SMTP Restrictions": the trial checks it. SPF and DKIM
  come from cPanel's Email Deliverability at the switch. *Client · 4 Jan 2027 for the trial; 18 Jan 2027 for Phase 4.*
- [ ] **Cloudflare Turnstile site and secret keys** (a free account is enough). Without real ones every form is refused on the
  live site. *Client · 18 Jan 2027 for staging (Phase 4); the live keys by 15 Feb 2027.*
- [ ] **Email addresses for the contact, quote, careers and certificate-request submissions.** Prepared as the public address
  admin@dbaasltd.com for all four. *Client · 18 Jan 2027, before Phase 4.*
- [ ] **Certificate PDFs:** private by default, because `content-model.md` says they are kept for sending verified copies and
  are not shown publicly. May anyone with the link open them instead? *Client · 11 Jan 2027, before Phase 3 (the plan asks for
  it then).*
- [ ] **DNS access for the domain,** and which domain goes live (dbaasltd.com?). The staging subdomain is needed earlier.
  *Client · staging subdomain 4 Jan 2027; the live domain 15 Feb 2027.*
- [ ] **Logo in vector format** (SVG, AI or EPS). Only small raster logos exist in `assets/brand/`.
  *Client · 11 Jan 2027, before Phase 3.*
- [ ] **A browser icon of at least 512 px.** The one we have is 56 px, too small for phones that put the website on the home
  screen. *Client · 18 Jan 2027, before Phase 4.*
- [ ] **Whether the chat widget stays, and which provider.** *Client · 18 Jan 2027, before Phase 4 (cookie notice).*
- [ ] **Real team photos or portfolio pictures,** if they should replace the illustrative ones. *Client · 11 Jan 2027, before
  Phase 3; they can also be added in the CMS later.*
- [ ] **Where the 4 off-site links should point.** Prepared as 301s: /about-us to About, /contact-us to Contact, /privacy to the
  Privacy policy, /profile-download to the company profile page with the PDF and flipbook. *Client · 11 Jan 2027, before
  Phase 3.*
- [ ] **Meta descriptions** for the 20 pages without one; review the title for /custom-software-development. Two titles in
  search results look unfinished: "Database Management & | DBaaS Ltd" and "DBaasLtd -GDPR-Policy". *Client · 15 Feb 2027,
  before the switch (they can be typed into the CMS).*
- [ ] **Frameworks page:** are all six still current (Automation Marketplace DPS, Quality Assurance and Testing, Low Value
  Purchase System, G-Cloud 14, Digital Outcomes 6, Space-Enabled and Geospatial Services)? *Client · 15 Feb 2027.*
- [ ] **Certificates:** a PDF copy, issuing body and expiry date for each of the 9 (empty now). *Client · 15 Feb 2027.*
- [ ] **Policies:** owner, version, effective date and next review date are missing for most of the 10. Carbon reduction plan:
  confirm the effective date 15 Sep 2025 and the Scope 1, 2, 3 and total labels we gave the unlabelled emission figures.
  *Client · 15 Feb 2027.*
- [ ] **Vacancies:** are all 8 roles still open, and any closing dates? Please check the responsibilities and requirements split
  for Business Operations Analyst and Inside Sales (the source lists them without headings). *Client · 15 Feb 2027.*
- [ ] **VAT number, and the default meta description.** *Client · 15 Feb 2027.*
- [ ] **Software licensing page:** the "Collaborators" section has a heading but no logos or names. *Client · 11 Jan 2027,
  before Phase 3.*

### Wording we supplied, to approve or change

*Client, through Arwin · 11 Feb 2027, at the staff trial (Phase 7b), unless said otherwise.*

- [ ] Cookie notice and cookie settings; search page. Their look is ours too, because no mockup shows them.
- [ ] 404 page: "Page not found", "The page you were looking for may have moved or no longer exists.", "Go to the home page",
  "Contact us".
- [ ] Forms: error messages, file hint ("PDF, DOC or DOCX, up to 5 MB"), the "Role" list, the privacy policy line on the CV and
  certificate forms, the option lists from the mockups (countries, industry, ISO 27001 status, fields of expertise, "Send it
  by"), and the notification and confirmation emails. *By 18 Jan 2027, before Phase 4, if they are to change before the forms
  are built.*
- [ ] The words of the editor itself, such as "Saved. Not live yet." and "Change look". Trying it is the best check.
- [ ] Buttons that change the website when saved say so, for example "Save and show on the website".
- [ ] Links that open in a new tab do not say so yet. Which words should screen readers hear? Our suggestion: "opens in a new
  tab". *By 11 Jan 2027, before Phase 3.*
- [ ] The introductions we wrote for 13 service pages (listed in `docs/decisions.md`, "Content").

### Choices

*Client, through Arwin · 11 Jan 2027, before Phase 3, unless said otherwise.*

- [ ] Related-service cards and the home "All services" tiles use each service's summary, which is longer than the mockups'
  sample text. Keep it, or add a shorter one for cards?
- [ ] Careers: an open role shows its full list (the IT Support Engineer has 13 points); the mockup shows 4 points and "Full job
  description". Keep the full list?
- [ ] The "Specific service" list in the contact form is in A to Z order. Is that right? *By 18 Jan 2027, before Phase 4.*
- [ ] Scroll animations and the promotional pop-up of the current site are not in the new one. Are they still wanted?

### Crawled copy that needs the client's eye (kept as published)

*Client · 15 Feb 2027, before the switch. Each can be corrected in the CMS.*

- [ ] /google-cloud: spaces are missing in the description for search engines ("secureandAI-powered").
- [ ] /aws-cloud has no body text at all.
- [ ] /saas-platform has no introduction or H1 (the hero uses the page title and meta description).
- [ ] The AI page's first three process steps repeat the managed IT page.
- [ ] Policies: the sustainability statement repeats the diversity and inclusion text; the privacy policy has no cookie list
  and a stray "Security Policy" line; "DBAAs Ltd" and "DBaaS Services Ltd" typos; the DPO address dpo@dbaas.com uses a
  different domain from dbaasltd.com.

## Removed from the Next.js list

- Azure access, an Azure region and a test storage account on Azure: there is no Azure.
- Azure Communication Services as the mail service: the forms use an SMTP mailbox.
- "Tell the client that Payload CMS is replaced": now part of telling them about the new build, at the top.

# DBaaS PHP build plan review

**19 December 2026 · Recommendation — approve a limited hosting trial and editor prototype. Revise the plan before committing to a launch date.**

The proposed Laravel and Blade design is a credible fit for this site. The largest delivery risk is the promise that it will work on any cPanel account without shell access. The largest correctness risk is that cached pages can keep showing information after staff change it or a vacancy expires. **Remove the Phase 4 go-live claim.** At that point the team cannot yet meet the plan's own acceptance criteria.

This is a review of [BUILD-PLAN.md](BUILD-PLAN.md) and the referenced DBaaS-Site material. Line numbers below refer to the reviewed plan. The PHP folder contained only the plan. I inspected the prepared data and requirements, without running an application, accessing hosting or changing the reference project.

## What checks out

- **Content inventory.** [The prepared export](../DBaaS-Site/content/site-content.json) contains 9 pages, 23 services and 10 policies, plus 8 vacancies, 9 certificates, 15 logos and 5 redirects. These give 47 distinct case-sensitive routes. All 46 paths in [the crawl](../DBaaS-Site/content/pages.json) are covered. The extra path is the lowercase redirect `/software-services` to `/Software-services`. The two addresses must have different responses.
- **Source files.** All 52 distinct document references resolve by slug or key. All 63 media references match [the manifest](../DBaaS-Site/content/media.json), and the files exist with the recorded byte counts. This checks availability, not editorial approval.
- **Design and testing.** Keep the shared Blade templates, stable item IDs, server-side validation, transaction for multi-document publishing and early staff trial. They directly address design drift, broken references and ease of editing. [Laravel's release table](https://laravel.com/php/docs/releases) confirms PHP 8.3 support and security fixes through 17 March 2028 for Laravel 13.

## Blockers for approval and launch

### 1. Phase 4 cannot pass the launch checklist

**Lines 319–386, 471–489 · Resolve before quoting.** [BRD §15 and the tracking matrix](../DBaaS-Site/docs/BRD.md#15-acceptance-criteria-and-testing-checklist) require staff editing after training, job creation, PDF replacement, access to submissions and a tested restore. The full editor arrives in Phase 5, the library and enquiries in Phase 6, recovery in Phase 7 and training in Phase 8. Launching in Phase 4 could leave staff unable to retrieve a CV even if its notification arrives.

Make Phase 4 a public-site demonstration on staging. Split Phase 7 into a rehearsal and a production switch. Move training and the unaided staff test before the switch. Require evidence of the applicable High-priority BRD checks, all **four** form flows including certificate requests, a restore and a rollback rehearsal. Keep post-launch support in Phase 8.

### 2. The host check can pass on an unsuitable account

**Lines 66–100, 273–279, 372–377 · Resolve in Phase 0.** A successful database read proves little about scheduled work or recovery. [MySQL 8.0](https://dev.mysql.com/doc/relnotes/mysql/8.0/en/) reached upstream end of life in April 2026 and [MariaDB Community 10.6](https://mariadb.org/mariadb-server-10-6-reaches-end-of-life-on-july-6th/) on 6 July 2026. Target patched MySQL 8.4 LTS and MariaDB 10.11 or 11.4 in testing. Require documented provider patch coverage for any older production branch.

[Spatie's database dumper](https://github.com/spatie/db-dumper) invokes a database dump executable. A PHP extension check cannot prove that cron can run it. The chosen remote store may also require a [Flysystem adapter](https://laravel.com/docs/13.x/filesystem) outside the package list.

**Pass condition.** On the intended account, with permission, run the actual cron PHP binary, check its version and extensions, execute a dump, transfer an encrypted archive off-site and restore synthetic records and files into an isolated database and storage area. Measure peak disk use against quota. Check SMTP, outbound Turnstile verification, rewrite rules and headers too. A test account provides provisional evidence only. Make the hosting promise conditional on this trial.

### 3. Cached pages and search can outlive the information they show

**Lines 62–64, 177–206, 344–361 · Resolve in the Phase 2 prototype.** Apache serves a warm page without PHP. A vacancy closing at UK midnight can remain on Careers indefinitely. The vacancy selector and search results can disagree with the server. Saving a logo, replacing a PDF or editing settings also skips the stated Publish path. Rebuilding only the published document misses other pages that display its content. [Search rules](../DBaaS-Site/docs/site-behaviour.md#search) require closed jobs to disappear immediately.

Use one process for every live change, including restore, deletion and reordering. At this scale, start by invalidating all public HTML and refreshing affected search rows. Keep time-dependent pages out of static caching until exact expiry is proven. Filter timed entries at search time. Prevent an in-flight render of old data from writing back into the current cache after a purge.

**Pass condition.** Warm Careers, search, the CV form and a page with a shared file. Cross midnight in Europe/London without publishing, then replace the file and change a phone number. Check the next requests with and without query strings. Repeat with an old render finishing after a publish. A visitor who opened the CV form before closure must still be able to submit the previously valid role.

### 4. The no-SSH release process has a first-install and recovery gap

**Lines 226–245, 310–315, 366–377 · Prove before building the full CMS.** On a fixed document root, copying Laravel's [standard entry point](https://github.com/laravel/laravel/blob/13.x/public/index.php) leaves relative paths to maintenance files, Composer and bootstrap pointing outside the proposed app directory. Setting the public path during bootstrap happens too late to fix those paths. A dashboard button also requires a working application and an admin. The importer refuses a non-empty database, while earlier phases already create users and test content.

Provide a tested entry point for each layout. Document key creation, migrations, import into empty **content tables**, first admin creation and removal of temporary setup access. Keep uploads, private files and configuration outside release replacement. Stage the new release before switching, block cached HTML during maintenance and provide a recovery path through cPanel independent of the dashboard.

**Pass condition.** Install from the zip without Terminal, rerun the import without overwriting edits, interrupt an upgrade and recover the prior working release with its data and uploads intact. Verify that no draft, setup page or diagnostic remains public.

## High-priority design changes

| Finding and plan lines | Recommended change and verification |
| --- | --- |
| **Mail delivery** · 75, 325–326, 372. BRD BR-003 expects the enquiry in the admin and inbox within one minute. A message queued just after cron runs can wait nearly five minutes before SMTP starts. | Record delivery work durably with the submission. Attempt immediate delivery, retry failures independently for each recipient and surface failures to admins. Define a bounded [queue worker](https://laravel.com/docs/13.x/queues) and prevent overlapping runs. [Laravel's scheduler](https://laravel.com/docs/13.x/scheduling) normally runs every minute. Measure actual inbox arrival just after a cron tick and simulate SMTP failure. Agree a revised target if the host cannot meet it. |
| **Autosave and Publish** · 155–164, 187–193. A row lock serialises writes but cannot tell what the second editor saw. A lost response can cause a retry, and a draft may change while its publish summary is open. | Include an operation ID, base version and expected field or item state. Deduplicate retries, merge independent changes and reject conflicting edits. Check all reviewed versions in one transaction before publishing. Test a lost insert response, edit versus deletion, undo after another edit and a stale page-plus-menu publish. |
| **Draft addresses and permissions** · 164–180, 339, 420. One slug column leaves the public lookup during a draft rename unclear. The [earlier decisions](../DBaaS-Site/docs/decisions.md#addresses-and-the-bin) protect previously live pages too. | Specify separate draft and live address lookups, reserve system routes and enforce uniqueness across live pages and redirects. Test that the old URL still returns 200 and the proposed URL stays unavailable until Publish. Then expect one 301 hop. Recheck editor permissions after bin restore. |
| **Media limits** · 71–72, 289–295. Seven referenced images are narrower than 160 px, including a 56 px favicon. The listed widths could produce no public variant. [Livewire 4](https://livewire.laravel.com/docs/4.x/uploads) also defaults to a 12 MB temporary upload limit if used for Filament uploads. | Always produce a sanitised native-width fallback for small images. Test all seven and inspect their rendered URLs. Check a 50 MB video through the actual admin path and a near-limit image using GD under 256 MB. Keep separate limits for the 8 MB public request and 5 MB attachment. |
| **Access and recovery** · 152–153, 217–233, 352–360. The editor sits outside the panel, and a sole admin with a lost phone cannot use People to reset it. | Enforce completed admin authentication on editor, canvas, operations, exports and downloads. Test incomplete enrolment, a disabled account with an active session and a downgraded admin. Rehearse an authorised last-admin reset without SSH. Decide certificate access before placing PDFs in public storage. |

## Decisions to record before committing dates

1. **Acceptance targets.** The [proposal](../DBaaS-Site/docs/proposal.md) and plan target mobile performance 90+. BRD §15 specifies 95+ performance, 95+ accessibility and 100 SEO. [Existing CI rules](../DBaaS-Site/docs/site-behaviour.md#speed-limits-for-ci) use 90/95/95 and flag non-production indexing restrictions. Agree one launch threshold and template list. Keep public staging excluded from indexing. Test production SEO on a restricted production-configured copy, then verify live robots and canonical URLs. Include BRD device widths, screen-reader checks and a link crawl.
2. **What goes live immediately.** Obtain explicit agreement for list and settings saves, including order changes, file replacement and history restores. Label each immediate action clearly. Define how to restore a whole list order and keep recipient history restricted to admins. Confirm chat scope and the maintenance owner.
3. **Content and privacy.** Assign owners and due dates from [open questions](../DBaaS-Site/docs/open-questions.md). Prioritise real form recipients and keys, enquiry and CV retention, backup expiry, the empty AWS body, policy corrections and vacancy status. Rehearse deletion of a submission and its attachment, including what happens after a restore.
4. **Estimate.** The phase ranges correctly total **23–31 developer days**. They do not establish a five-to-six-week delivery commitment. Eight review intervals, hosting access, content approvals and fixes have no explicit allowance. Re-estimate after Phase 2 using measured host performance, an install and recovery rehearsal, and a staff trial. The replacement quote should explicitly supersede the original proposal's 2–3 day public launch.

**Next decision.** Authorise the hosting trial subject to client permission. Proceed to the remaining templates once the team can demonstrate recovery, reliable mail, fresh public content and safe concurrent editing on the intended hosting arrangement.

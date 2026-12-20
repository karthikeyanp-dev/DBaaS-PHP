# The hosting trial

Does the client's cPanel account offer what the website needs? `BUILD-PLAN.md`, "Hosting the site needs" and "The hosting
trial". The promise to the client depends on this trial passing on **their** account. A test cPanel account first gives
provisional evidence only.

**Only with the client's written permission.** Nothing here is part of a release, and everything is deleted afterwards. It
needs no SSH, no Terminal and no Composer: cPanel's File Manager, MySQL Databases and Cron Jobs are enough.

| Part | File | What it shows |
| --- | --- | --- |
| 1 | `server-check.php` | PHP version and extensions (GD with WebP, Zip with AES-256 …), settings, whether PHP can send the answer before it finishes, `proc_open` and `mysqldump`, folders outside the document root, exact-case file names, the database version and the features the CMS uses, SMTP, Turnstile, the backup destination, rewrites, headers and static files, and cron's PHP against the website's |
| 2 | `backup-trial.php` | A backup made by cron: a test table dumped (with `mysqldump` and with our own PHP dump), packed with test files into an AES-256 zip, sent off the server, fetched back and restored into a second database and folder, checksums compared, disk use measured after every stage and the largest figure reported |
| 3 | `htaccess-test/` | Files for part 1's checks of `.htaccess`: a rewrite, a header, a static file, the page-cache rule and a folder that refuses visitors |

## What to have ready

- The site's address on that account (a staging subdomain is best).
- Which PHP version the website runs (cPanel, MultiPHP Manager). 8.4 is recommended, 8.3 is the least.
- **Two databases made for the trial** (cPanel, MySQL Databases), for example `<user>_trial` and `<user>_trialrestore`, and
  one database user with all privileges on both. Never the website's own database, and never one database under two names:
  before it writes anything the backup trial refuses to start unless the two are different databases and **both hold no
  table at all**.
- The SMTP mailbox the forms will use (host, port, encryption, user, password), and an address to send the test email to.
- The off-server backup destination, if one is chosen: FTP, FTPS or S3-compatible storage (Cloudflare R2, Backblaze B2).
  SFTP is only checked for a connection, because sending files over SFTP needs a PHP extension cPanel hosts rarely have.
  The real website would use `league/flysystem-sftp-v3`, chosen in Phase 0 with the destination.
- A random token of at least 16 letters and digits, for example from a password manager. It goes into the names of the files
  in the document root so nobody can guess them. Below it is written `<token>`.

## Steps

`<user>` is the cPanel user name; the home folder is `/home/<user>`. The document root is usually `/home/<user>/public_html`
(or the subdomain's own folder).

1. **Make the folder outside the document root.** In File Manager, create `/home/<user>/dbaas-trial/` and inside it
   `reports/`. Upload `backup-trial.php` into `dbaas-trial/`. Copy `config.example.php` to `dbaas-trial/config.php` and fill
   it in (`htaccess_folder` is `htaccess-test-<token>`). Set `config.php` to permissions `0600`.
2. **Upload into the document root:** `server-check.php` renamed to `server-check-<token>.php`, and the whole
   `htaccess-test/` folder renamed to `htaccess-test-<token>/`, with its hidden `.htaccess` files (File Manager, Settings,
   "Show hidden files").
3. **Run part 1 for the website's PHP:** open `https://<site>/server-check-<token>.php` in the browser. The report is shown and
   saved in `dbaas-trial/reports/`. If `config.php` is missing, the checks that need it are skipped.
4. **Find cron's PHP.** The report lists the PHP programs found, such as `/opt/cpanel/ea-php84/root/usr/bin/php`. Pick the one
   with the website's version. cPanel's cron often runs a different PHP from the website's if you write only `php`.
5. **Run part 1 for cron's PHP.** In Cron Jobs, add a job for the next minute (every minute is fine; remove it after it has run):

   ```
   /opt/cpanel/ea-php84/root/usr/bin/php /home/<user>/public_html/server-check-<token>.php > /home/<user>/dbaas-trial/reports/cron-check.txt 2>&1
   ```

   It also asks the website for its own findings and compares the two PHPs. While you are in Cron Jobs, note the shortest
   interval the account allows: every minute is wanted, every 5 minutes is the least.
6. **Run part 2, the backup, from cron** in the same way:

   ```
   /opt/cpanel/ea-php84/root/usr/bin/php /home/<user>/dbaas-trial/backup-trial.php > /home/<user>/dbaas-trial/reports/cron-backup.txt 2>&1
   ```

   With 64 MB of test files it takes a minute or two. Remove the cron job when `cron-backup.txt` ends with its summary. A job
   that runs every minute starts a new trial each time the last one has finished, so set it for one minute (with the hour,
   day and month as well) and remove it afterwards. A run that starts while another is still working stops at once with
   "Another run of the trial is still working" and touches nothing: the lock file `dbaas-trial/.backup-trial.lock` holds
   it. The file stays after the run and is harmless.
7. **Check the email arrived** at the test address (part 1 sends one each time it runs with `to` filled in), and look in the
   spam folder too.
8. **Send back** every file in `dbaas-trial/reports/` and say whether the email arrived. The reports hold no passwords.
9. **Delete everything:** `server-check-<token>.php`, `htaccess-test-<token>/`, the whole `dbaas-trial/` folder, the cron
   jobs, both trial databases and their user, and the test folder or bucket at the backup destination.

## Reading the reports

Each line is `PASS`, `WARN`, `FAIL` or `INFO`, with what was found and a note. One `FAIL` means the plan is not confirmed for
this account yet: we report what failed and what would fix it (a setting, another package from the same host, another host)
before building further. A `WARN` is something to agree with the client or the host, such as MySQL 8.0 or MariaDB 10.6, which
are acceptable only with the host's written patch cover.

**Disk use.** The backup trial measures the size of its work folder and the free space on the disk after the test files and
dumps, after packing, after fetching the archive back and after unpacking it, and reports the largest figure and each
stage's. Expect about three times the size of the test files at the peak (the files, the archive, and the unpacked copy), so
64 MB of test files need about 200 MB. The figure does not include the database: the test table's own storage is reported
beside it. Compare the peak with the quota on the cPanel home page.

**What the backup trial removes.** Only what the run made: its own test table (named `trial_items_` and eight letters or
digits, new for every run) in each of the two databases, its work folder, and its archive at the destination. Nothing else in
either database is ever dropped, and it starts only when both databases hold no table at all.

### Trial leftovers

Normally the run removes everything it made. A run started with `--keep`, or one that was stopped half way (the server's time
limit for cron, a restart), leaves its tables or its `work-…` folder behind, and the next run refuses with "The trial database
is not empty". That refusal is on purpose. To carry on, drop the leftover tables in phpMyAdmin (cPanel, MySQL Databases or
phpMyAdmin), in both trial databases, delete the `work-…` folders in `dbaas-trial/`, and run again. Check that you are in the
two trial databases before you drop anything.

Things the scripts cannot see, to ask the host: patch cover for an old database version, Terminal and Git Version Control,
the disk and memory limits of the package, and whether the server is Apache or LiteSpeed when the report cannot tell.

## Trying it on the developer computer

The Docker stack can run both parts against MariaDB, MySQL and Mailpit. Put a `config.php` in `/home/dbaas/dbaas-trial/`
inside the `app` container (databases `dbaas_trial` and `dbaas_trial_restore` already exist, user `dbaas`, password `dbaas`),
copy `server-check.php` to `public/server-check-<token>.php` and `htaccess-test/` into the document root, then:

```
docker compose exec -u www-data app php /home/dbaas/public_html/server-check-<token>.php
docker compose exec -u www-data app php /home/dbaas/dbaas-trial/backup-trial.php
```

From Git Bash, put `MSYS_NO_PATHCONV=1` in front so the container paths are not turned into Windows paths. The exact-case
check fails when the test folder sits on a Windows folder, because Windows ignores capitals: test it inside the
`page-cache` volume (`/home/dbaas/public_html/page-cache/`), as the website does. The files in `public/` named
`server-check-*.php` and `htaccess-test-*` are ignored by Git.

Tested so far on the developer computer: both parts on MariaDB 10.11 and MySQL 8.4, SMTP to Mailpit without encryption, the
`.htaccess` checks on Apache. The backup trial's safeguards were tried on MariaDB: a table named `trial_items` in either
database, the same database named twice (and once by its address), a restore database that cannot be reached, a second run
at the same time from the same folder (it stops at the lock) and from a copy of the script in another folder (it stops at
the non-empty database), with the first run finishing untouched each time. **Not tested yet:** SMTP with STARTTLS or TLS, the FTP, FTPS, S3 and SFTP destinations, and
LiteSpeed. Those are first seen on a real cPanel account.

<?php

declare(strict_types=1);

/*
 * DBaaS hosting trial, part 1: does this cPanel account offer what the website needs?
 * BUILD-PLAN.md, "Hosting the site needs" and "The hosting trial". Steps: deploy/trial/README.md.
 *
 * Upload it into the document root as server-check-<random token>.php and open it in the browser. Run it once more
 * from a cron job with cron's PHP. It reads ../dbaas-trial/config.php, outside the document root, when that exists,
 * and writes each report to ../dbaas-trial/reports/. It changes nothing on the account except a test table in the
 * trial database and a test folder in dbaas-trial/, which it removes again. Delete it when the trial is over.
 * It is never part of a release.
 */

namespace DbaasTrial\ServerCheck;

use PDO;
use PDOException;
use Throwable;
use ZipArchive;

const NEEDED_PHP = '8.3.0';
const RECOMMENDED_PHP = '8.4.0';
const TURNSTILE_TEST_SECRET = '1x0000000000000000000000000000000AA';

final class Report
{
    /** @var list<array{section: string, status: string, name: string, found: string, note: string}> */
    public array $items = [];

    private string $section = '';

    public function section(string $name): void
    {
        $this->section = $name;
    }

    public function add(string $status, string $name, string $found, string $note = ''): void
    {
        $this->items[] = ['section' => $this->section, 'status' => $status, 'name' => $name, 'found' => $found, 'note' => $note];
    }

    public function pass(string $name, string $found, string $note = ''): void
    {
        $this->add('PASS', $name, $found, $note);
    }

    public function warn(string $name, string $found, string $note = ''): void
    {
        $this->add('WARN', $name, $found, $note);
    }

    public function fail(string $name, string $found, string $note = ''): void
    {
        $this->add('FAIL', $name, $found, $note);
    }

    public function info(string $name, string $found, string $note = ''): void
    {
        $this->add('INFO', $name, $found, $note);
    }

    public function count(string $status): int
    {
        return count(array_filter($this->items, fn (array $item): bool => $item['status'] === $status));
    }
}

/** @return array<string, mixed>|null */
function load_config(): ?array
{
    $path = getenv('DBAAS_TRIAL_CONFIG') ?: dirname(__DIR__).'/dbaas-trial/config.php';

    if (! is_file($path)) {
        return null;
    }

    $config = require $path;

    return is_array($config) ? $config : null;
}

function trial_dir(): string
{
    $path = getenv('DBAAS_TRIAL_CONFIG');

    return $path ? dirname($path) : dirname(__DIR__).'/dbaas-trial';
}

/**
 * @param  array<string, mixed>|null  $config
 * @return array<string, mixed>
 */
function section_of(?array $config, string $key): array
{
    $value = $config[$key] ?? [];

    return is_array($value) ? $value : [];
}

function text(mixed $value): string
{
    return is_scalar($value) ? (string) $value : '';
}

function bytes(string $ini): int
{
    $ini = trim($ini);

    if ($ini === '' || $ini === '-1') {
        return PHP_INT_MAX;
    }

    $number = (int) $ini;

    return match (strtoupper(substr($ini, -1))) {
        'G' => $number * 1024 ** 3,
        'M' => $number * 1024 ** 2,
        'K' => $number * 1024,
        default => $number,
    };
}

function megabytes(int|float $bytes): string
{
    return number_format($bytes / 1024 / 1024, 1).' MB';
}

/** @return list<string> */
function disabled_functions(): array
{
    $list = (string) ini_get('disable_functions');

    return array_values(array_filter(array_map('trim', explode(',', $list))));
}

function can_run_processes(): bool
{
    return function_exists('proc_open') && ! in_array('proc_open', disabled_functions(), true);
}

/**
 * Runs a program without a shell and returns its exit code and first line of output.
 *
 * @param  list<string>  $command
 * @return array{code: int, output: string}|null
 */
function run(array $command): ?array
{
    if (! can_run_processes()) {
        return null;
    }

    $pipes = [];
    $process = @proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

    if (! is_resource($process)) {
        return null;
    }

    $output = (string) stream_get_contents($pipes[1]).(string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    return ['code' => $code, 'output' => trim(strtok($output, "\n") ?: '')];
}

function check_php(Report $r, bool $cli): void
{
    $r->section($cli ? 'PHP (cron)' : 'PHP (website)');

    $version = PHP_VERSION;

    if (version_compare($version, NEEDED_PHP, '<')) {
        $r->fail('PHP version', $version, 'Laravel 13 needs PHP 8.3 or newer: choose it in cPanel, MultiPHP Manager.');
    } elseif (version_compare($version, RECOMMENDED_PHP, '<')) {
        $r->warn('PHP version', $version, 'Works. PHP 8.3 has security fixes until 31 Dec 2027; 8.4 is recommended (until 31 Dec 2028).');
    } else {
        $r->pass('PHP version', $version);
    }

    $r->info('How PHP runs', PHP_SAPI.($cli ? '' : ', '.text($_SERVER['SERVER_SOFTWARE'] ?? 'unknown server')));
    if (! $cli) {
        // Password-reset emails are sent after the answer has gone (docs/decisions.md, "Fixes after the review of Phases 0
        // and 1"). That only hides the wait, and the difference between an address that has an account and one that has
        // not, where PHP can let the visitor go before it finishes.
        function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request')
            ? $r->pass('Answer can be sent before PHP finishes', function_exists('fastcgi_finish_request') ? 'fastcgi_finish_request' : 'litespeed_finish_request')
            : $r->warn('Answer can be sent before PHP finishes', 'no', 'Without it a reset email is sent before the page answers: the wait is longer and shows whether an address has an account. Ask the host for PHP-FPM or LiteSpeed (LSAPI).');
    }
    if ($cli) {
        $r->info('PHP program', PHP_BINARY, 'Use this exact program in the cron jobs if its version matches the website.');
    }
    $r->info('php.ini', php_ini_loaded_file() ?: 'none');
    $r->info('Runs as user', function_exists('posix_geteuid') && function_exists('posix_getpwuid')
        ? text((posix_getpwuid(posix_geteuid()) ?: [])['name'] ?? get_current_user())
        : get_current_user());

    if (! $cli) {
        $found = [];
        foreach (glob('/opt/cpanel/ea-php*/root/usr/bin/php') ?: [] as $binary) {
            $found[] = $binary;
        }
        foreach (glob('/opt/alt/php*/usr/bin/php') ?: [] as $binary) {
            $found[] = $binary;
        }
        $r->info('PHP programs for cron', $found ? implode(', ', $found) : 'none found here', 'cPanel cron often runs another PHP than the website. Pick the one of the same version.');
    }
}

function check_extensions(Report $r): void
{
    $r->section('Extensions');

    $needed = ['pdo_mysql', 'mbstring', 'openssl', 'gd', 'zip', 'fileinfo', 'intl', 'curl', 'ctype', 'tokenizer', 'xml', 'dom', 'simplexml', 'xmlreader', 'xmlwriter', 'libxml', 'bcmath', 'json', 'session', 'filter', 'hash', 'pcre'];

    foreach ($needed as $extension) {
        extension_loaded($extension)
            ? $r->pass($extension, 'loaded')
            : $r->fail($extension, 'missing', 'Switch it on in cPanel, Select PHP Version (Extensions), or ask the host.');
    }

    if (function_exists('gd_info')) {
        $gd = gd_info();
        foreach (['WebP Support' => 'GD with WebP', 'JPEG Support' => 'GD with JPEG', 'PNG Support' => 'GD with PNG', 'FreeType Support' => 'GD with FreeType'] as $key => $label) {
            ($gd[$key] ?? false)
                ? $r->pass($label, 'yes')
                : ($key === 'FreeType Support' ? $r->warn($label, 'no', 'Only needed for the share pictures with text.') : $r->fail($label, 'no', 'Pictures are stored as WebP and shared as JPEG.'));
        }
        $r->info('GD version', text($gd['GD Version'] ?? 'unknown'));
    }

    if (class_exists(ZipArchive::class)) {
        $aes = ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, true);
        $aes ? $r->pass('Zip with AES-256', 'yes') : $r->fail('Zip with AES-256', 'no', 'Backups are packed into an encrypted zip.');
    }

    foreach (['imagick' => 'Used for pictures when present; GD otherwise.', 'exif' => 'Lets uploaded photos keep their orientation.', 'Zend OPcache' => 'Makes PHP much faster.', 'ftp' => 'Needed for an FTP or FTPS backup destination.', 'sodium' => '', 'ssh2' => 'Only lets this trial test an SFTP destination; the website brings its own SFTP code.'] as $extension => $why) {
        extension_loaded($extension) ? $r->info($extension.' (optional)', 'loaded', $why) : $r->info($extension.' (optional)', 'missing', $why);
    }
}

function check_settings(Report $r): void
{
    $r->section('Settings');

    foreach (['memory_limit' => 256, 'upload_max_filesize' => 64, 'post_max_size' => 64] as $setting => $needed) {
        $value = (string) ini_get($setting);
        bytes($value) >= $needed * 1024 * 1024
            ? $r->pass($setting, $value)
            : $r->fail($setting, $value, "At least {$needed}M: cPanel, MultiPHP INI Editor.");
    }

    $r->info('max_execution_time', (string) ini_get('max_execution_time'));
    $r->info('allow_url_fopen', ini_get('allow_url_fopen') ? 'on' : 'off');
    ini_get('file_uploads') ? $r->pass('file_uploads', 'on') : $r->fail('file_uploads', 'off', 'Uploads of pictures and CVs need it.');
    $r->info('open_basedir', (string) ini_get('open_basedir') ?: 'none');
    $r->info('date.timezone', (string) ini_get('date.timezone') ?: 'not set (UTC)');

    $disabled = disabled_functions();
    $r->info('Disabled functions', $disabled ? implode(', ', $disabled) : 'none');

    if (function_exists('opcache_get_status')) {
        $status = @opcache_get_status(false);
        $r->info('OPcache', is_array($status) && ($status['opcache_enabled'] ?? false) ? 'on' : 'off');
    }
}

function check_processes(Report $r, bool $cli): void
{
    $r->section('Programs (backups)');

    if (! can_run_processes()) {
        $r->warn('proc_open', 'not allowed', 'The backup cannot run mysqldump. Our own PHP dump replaces it.');

        return;
    }

    $r->pass('proc_open', 'allowed');

    $dumper = null;
    foreach (['mysqldump', 'mariadb-dump'] as $program) {
        $result = run([$program, '--version']);
        if ($result !== null && $result['code'] === 0) {
            $r->pass($program, $result['output']);
            $dumper ??= $program;
        } else {
            $r->info($program, 'not found');
        }
    }

    if ($dumper === null) {
        $r->warn('Database dump program', 'none', 'Our own PHP dump replaces mysqldump.');
    }

    if (! $cli) {
        $r->info('Note', 'This is the website\'s PHP.', 'What counts for backups is cron\'s PHP: see the report of the cron run.');
    }
}

/** @param array<string, mixed>|null $config */
function check_folders(Report $r, ?array $config, bool $cli): void
{
    $r->section('Folders');

    $docroot = $cli ? __DIR__ : rtrim(text($_SERVER['DOCUMENT_ROOT'] ?? __DIR__), '/');
    $home = dirname($docroot);
    $r->info('Document root', $docroot);
    $r->info('Home folder (one up)', $home);

    $existing = array_values(array_filter(['index.php', 'index.html', 'wp-config.php', '.htaccess'], fn (string $file): bool => is_file($docroot.'/'.$file)));
    $r->info('Already in the document root', $existing ? implode(', ', $existing) : 'nothing we look for', 'The new website replaces what is served here. Keep a copy first.');

    $trial = trial_dir();
    $base = is_dir($trial) ? $trial : $home;
    $test = $base.'/write-test-'.bin2hex(random_bytes(4));

    if (@mkdir($test, 0700) && @file_put_contents($test.'/CaseTest.txt', 'x') === 1) {
        $r->pass('Folder outside the document root', 'can be made: '.$test, 'dbaas/ and its data live there.');
        is_file($test.'/casetest.txt')
            ? $r->fail('Exact-case file names', 'no', 'The page cache needs /Software-services and /software-services apart.')
            : $r->pass('Exact-case file names', 'yes');
        @unlink($test.'/CaseTest.txt');
        @rmdir($test);
    } else {
        $r->fail('Folder outside the document root', 'cannot be made in '.$base, 'The release, .env and the private files must live outside the document root.');
    }

    $free = @disk_free_space($home);
    $total = @disk_total_space($home);
    $r->info('Disk free', $free !== false ? megabytes($free).($total !== false ? ' of '.megabytes($total) : '') : 'unknown', 'Often the whole server\'s disk. The account\'s own quota is on the cPanel home page; about 2 GB is needed.');
}

/**
 * @param  array<string, mixed>  $db
 */
function connect(array $db): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', text($db['host'] ?? 'localhost'), (int) ($db['port'] ?? 3306), text($db['name'] ?? ''));

    return new PDO($dsn, text($db['user'] ?? ''), text($db['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function judge_server(Report $r, string $version, string $comment): void
{
    $mariadb = stripos($version.' '.$comment, 'mariadb') !== false;
    preg_match('/^(\d+)\.(\d+)/', $version, $match);
    $branch = isset($match[1], $match[2]) ? $match[1].'.'.$match[2] : '';

    if ($mariadb) {
        match (true) {
            in_array($branch, ['10.11', '11.4', '11.8'], true) => $r->pass('Database server', "MariaDB {$version}", 'A long-term branch the plan accepts.'),
            $branch === '10.6' => $r->warn('Database server', "MariaDB {$version}", 'Its life ended in July 2026: only with the host\'s written patch cover.'),
            default => $r->warn('Database server', "MariaDB {$version}", 'Not a branch the plan names (10.11, 11.4): ask the host how long it is patched.'),
        };

        return;
    }

    match (true) {
        $branch === '8.4' => $r->pass('Database server', "MySQL {$version}", 'The long-term branch the plan accepts.'),
        $branch === '8.0' => $r->warn('Database server', "MySQL {$version}", 'Its life ended in April 2026: only with the host\'s written patch cover.'),
        version_compare($branch, '8.0', '<') => $r->fail('Database server', "MySQL {$version}", 'Too old.'),
        default => $r->warn('Database server', "MySQL {$version}", 'An innovation release: ask the host how long it is patched.'),
    };
}

/** @param array<string, mixed>|null $config */
function check_database(Report $r, ?array $config): void
{
    $r->section('Database');

    $db = section_of($config, 'db');

    if (text($db['name'] ?? '') === '') {
        $r->info('Database', 'not checked', 'Fill in db in dbaas-trial/config.php to check it.');

        return;
    }

    try {
        $pdo = connect($db);
    } catch (PDOException $e) {
        $r->fail('Connection', 'refused', $e->getMessage());

        return;
    }

    $r->pass('Connection', text($db['user'] ?? '').'@'.text($db['host'] ?? '').'/'.text($db['name'] ?? ''));

    $variables = [];
    foreach ($pdo->query("SHOW VARIABLES WHERE Variable_name IN ('version', 'version_comment', 'character_set_server', 'collation_server', 'max_allowed_packet', 'sql_mode', 'lower_case_table_names', 'default_storage_engine', 'innodb_file_per_table')") ?: [] as $row) {
        $variables[text($row['Variable_name'] ?? '')] = text($row['Value'] ?? '');
    }

    judge_server($r, $variables['version'] ?? '', $variables['version_comment'] ?? '');
    $r->info('Server character set', ($variables['character_set_server'] ?? '?').' / '.($variables['collation_server'] ?? '?'), 'The website sets utf8mb4 on its own tables.');
    $packet = (int) ($variables['max_allowed_packet'] ?? 0);
    $packet >= 16 * 1024 * 1024 ? $r->pass('max_allowed_packet', megabytes($packet)) : $r->warn('max_allowed_packet', megabytes($packet), 'At least 16 MB is safer for restoring a backup.');
    $r->info('sql_mode', $variables['sql_mode'] ?? '');
    $r->info('lower_case_table_names', $variables['lower_case_table_names'] ?? '');
    $r->info('Storage engine', $variables['default_storage_engine'] ?? '');

    $table = 'dbaas_check_'.bin2hex(random_bytes(3));
    $child = $table.'_child';

    $steps = [
        'Create a table (exact-case addresses, stored generated column)' => fn () => $pdo->exec("CREATE TABLE {$table} (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
            deleted_at DATETIME NULL,
            live_slug VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin AS (IF(deleted_at IS NULL, slug, NULL)) STORED,
            body LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
            UNIQUE KEY {$table}_live_slug (live_slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"),
        '/Software-services and /software-services side by side' => function () use ($pdo, $table): void {
            $pdo->exec("INSERT INTO {$table} (slug, body) VALUES ('/Software-services', '{}'), ('/software-services', '{}')");
        },
        'The same address twice is refused' => function () use ($pdo, $table): void {
            try {
                $pdo->exec("INSERT INTO {$table} (slug) VALUES ('/Software-services')");
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    return;
                }
                throw $e;
            }
            throw new \RuntimeException('A second /Software-services was accepted.');
        },
        'A binned page frees its address' => function () use ($pdo, $table): void {
            $pdo->exec("UPDATE {$table} SET deleted_at = NOW() WHERE slug = '/Software-services'");
            $pdo->exec("INSERT INTO {$table} (slug) VALUES ('/Software-services')");
        },
        'Emoji and accents come back unchanged' => function () use ($pdo, $table): void {
            $text = 'Café £5 – “quotes” 😀 Ŵ';
            $insert = $pdo->prepare("INSERT INTO {$table} (slug, body) VALUES ('/text', ?)");
            $insert->execute([$text]);
            $back = $pdo->query("SELECT body FROM {$table} WHERE slug = '/text'");
            if ($back === false || $back->fetchColumn() !== $text) {
                throw new \RuntimeException('The text changed on the way.');
            }
        },
        'Add a column and an index' => function () use ($pdo, $table): void {
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN sort_order INT NULL");
            $pdo->exec("CREATE INDEX {$table}_sort ON {$table} (sort_order)");
        },
        'Foreign keys' => fn () => $pdo->exec("CREATE TABLE {$child} (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, parent_id BIGINT UNSIGNED NOT NULL,
            CONSTRAINT {$child}_parent FOREIGN KEY (parent_id) REFERENCES {$table} (id) ON DELETE CASCADE) ENGINE=InnoDB"),
        'Row lock in a transaction (SELECT … FOR UPDATE)' => function () use ($pdo, $table): void {
            $pdo->beginTransaction();
            $pdo->query("SELECT id FROM {$table} WHERE slug = '/text' FOR UPDATE");
            $pdo->commit();
        },
    ];

    foreach ($steps as $name => $step) {
        try {
            $step();
            $r->pass($name, 'yes');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $r->fail($name, 'no', $e->getMessage());
            break;
        }
    }

    try {
        $pdo->exec("DROP TABLE IF EXISTS {$child}");
        $pdo->exec("DROP TABLE IF EXISTS {$table}");
        $r->pass('Remove the test tables', 'yes');
    } catch (Throwable $e) {
        $r->fail('Remove the test tables', 'no', $e->getMessage());
    }
}

/**
 * A small SMTP conversation: connect, TLS, sign in, and one message when a recipient is set.
 *
 * @param  array<string, mixed>|null  $config
 */
function check_smtp(Report $r, ?array $config): void
{
    $r->section('Email (SMTP)');

    $smtp = section_of($config, 'smtp');
    $host = text($smtp['host'] ?? '');

    if ($host === '') {
        $r->info('SMTP', 'not checked', 'Fill in smtp in dbaas-trial/config.php.');

        return;
    }

    $port = (int) ($smtp['port'] ?? 587);
    $encryption = text($smtp['encryption'] ?? 'tls');
    $user = text($smtp['user'] ?? '');
    $to = text($smtp['to'] ?? '');
    $from = text($smtp['from'] ?? '') ?: $user;
    $started = microtime(true);
    $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $errno = 0;
    $error = '';
    $socket = @stream_socket_client(($encryption === 'ssl' ? 'ssl://' : 'tcp://').$host.':'.$port, $errno, $error, 10, STREAM_CLIENT_CONNECT, $context);

    if ($socket === false) {
        $r->fail('Connect to '.$host.':'.$port, 'no', trim((string) $error).' ('.$errno.'). The host may block outside mail servers: cPanel, "SMTP Restrictions".');

        return;
    }

    stream_set_timeout($socket, 10);

    $read = function () use ($socket): string {
        $reply = '';
        while (($line = fgets($socket, 1024)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        return $reply;
    };
    $say = function (string $command) use ($socket, $read): string {
        fwrite($socket, $command."\r\n");

        return $read();
    };
    $expect = function (string $reply, string $code, string $step) use ($r, $socket): bool {
        if (str_starts_with($reply, $code)) {
            return true;
        }
        $r->fail($step, 'refused', trim($reply) ?: 'no answer');
        fclose($socket);

        return false;
    };

    $hostname = gethostname() ?: 'localhost';

    if (! $expect($read(), '220', 'Greeting')) {
        return;
    }
    $r->pass('Connect to '.$host.':'.$port, 'yes');

    $ehlo = $say('EHLO '.$hostname);
    if (! $expect($ehlo, '250', 'EHLO')) {
        return;
    }

    if ($encryption === 'tls') {
        if (! $expect($say('STARTTLS'), '220', 'STARTTLS')) {
            return;
        }
        if (! @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            $r->fail('TLS', 'failed', 'The certificate may not match '.$host.'. Use the mail server\'s own name, as cPanel\'s Connect Devices page shows it.');
            fclose($socket);

            return;
        }
        $r->pass('TLS (STARTTLS)', 'yes');
        $ehlo = $say('EHLO '.$hostname);
    } elseif ($encryption === 'ssl') {
        $r->pass('TLS (from the start)', 'yes');
    } else {
        $r->warn('Encryption', 'none', 'With a user name the website refuses an unencrypted connection.');
    }

    if ($user !== '') {
        if (! $expect($say('AUTH LOGIN'), '334', 'AUTH LOGIN')
            || ! $expect($say(base64_encode($user)), '334', 'User name')
            || ! $expect($say(base64_encode(text($smtp['pass'] ?? ''))), '235', 'Sign in')) {
            return;
        }
        $r->pass('Sign in', $user);
    }

    if ($to === '') {
        $say('QUIT');
        fclose($socket);
        $r->info('Test email', 'not sent', 'Set smtp.to to send one.');

        return;
    }

    $id = bin2hex(random_bytes(8));
    $domain = substr((string) strrchr($from, '@'), 1) ?: 'localhost';
    $message = implode("\r\n", [
        'Date: '.date(DATE_RFC2822),
        'From: <'.$from.'>',
        'To: <'.$to.'>',
        'Subject: DBaaS hosting trial '.$id,
        'Message-ID: <'.$id.'@'.$domain.'>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'Auto-Submitted: auto-generated',
        '',
        'This email was sent by the DBaaS hosting trial (server-check) at '.gmdate('H:i:s').' UTC.',
        'Note when it arrives, and whether it landed in the spam folder.',
    ]);

    if (! $expect($say('MAIL FROM:<'.$from.'>'), '250', 'MAIL FROM')
        || ! $expect($say('RCPT TO:<'.$to.'>'), '25', 'RCPT TO')
        || ! $expect($say('DATA'), '354', 'DATA')
        || ! $expect($say(str_replace("\n.", "\n..", $message)."\r\n."), '250', 'Send')) {
        return;
    }

    $say('QUIT');
    fclose($socket);
    $r->pass('Test email', 'sent to '.$to.' at '.gmdate('H:i:s').' UTC in '.round(microtime(true) - $started, 1).' s', 'Subject "DBaaS hosting trial '.$id.'": note when it arrives.');
}

/**
 * @param  non-empty-string  $method
 * @return array{status: int, body: string, headers: array<string, string>, error: string}|null
 */
function http(string $method, string $url, ?string $body = null, int $timeout = 8): ?array
{
    if (! function_exists('curl_init')) {
        return null;
    }

    $curl = curl_init($url);
    if ($curl === false) {
        return null;
    }

    $headers = [];
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_NOBODY => $method === 'HEAD',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HEADERFUNCTION => function (\CurlHandle $curl, string $line) use (&$headers): int {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
            }

            return strlen($line);
        },
    ]);

    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    }

    $content = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);

    return ['status' => $status, 'body' => is_string($content) ? $content : '', 'headers' => $headers, 'error' => $error];
}

function check_turnstile(Report $r): void
{
    $r->section('Outside services');

    $started = microtime(true);
    $answer = http('POST', 'https://challenges.cloudflare.com/turnstile/v0/siteverify', http_build_query(['secret' => TURNSTILE_TEST_SECRET, 'response' => 'XXXX.DUMMY.TOKEN.XXXX']), 5);

    if ($answer === null) {
        $r->fail('Turnstile (Cloudflare)', 'no curl', 'The curl extension is needed.');

        return;
    }

    $json = json_decode($answer['body'], true);
    is_array($json) && ($json['success'] ?? false) === true
        ? $r->pass('Turnstile (Cloudflare)', 'reached in '.round(microtime(true) - $started, 2).' s', 'Checked with Cloudflare\'s published test key.')
        : $r->fail('Turnstile (Cloudflare)', 'not reached', ($answer['error'] ?: 'HTTP '.$answer['status']).'. The forms need https://challenges.cloudflare.com.');
}

/** @param array<string, mixed>|null $config */
function check_backup_destination(Report $r, ?array $config): void
{
    $backup = section_of($config, 'backup');
    $type = text($backup['type'] ?? '');

    if ($type === '') {
        $r->info('Backup destination', 'not checked', 'Chosen with the client; then fill in backup in config.php.');

        return;
    }

    if ($type === 's3') {
        $endpoint = text($backup['endpoint'] ?? '');
        $answer = $endpoint !== '' ? http('HEAD', $endpoint, null, 5) : null;
        $answer !== null && $answer['status'] > 0
            ? $r->pass('Backup destination (S3)', 'reached: HTTP '.$answer['status'], 'Sending is tried by backup-trial.php.')
            : $r->fail('Backup destination (S3)', 'not reached', $answer !== null ? $answer['error'] : 'No endpoint set.');

        return;
    }

    $host = text($backup['host'] ?? '');
    $port = (int) ($backup['port'] ?? 0) ?: ($type === 'sftp' ? 22 : 21);
    $errno = 0;
    $error = '';
    $socket = @fsockopen($host, $port, $errno, $error, 5);

    if ($socket === false) {
        $r->fail("Backup destination ({$type})", "{$host}:{$port} not reached", trim($error).'. The host may block outgoing connections on this port.');

        return;
    }

    $banner = trim((string) fgets($socket, 256));
    fclose($socket);
    $r->pass("Backup destination ({$type})", "{$host}:{$port} reached", $banner);
}

/** @param array<string, mixed>|null $config */
function base_url(?array $config): string
{
    $configured = rtrim(text($config['site_url'] ?? ''), '/');

    if ($configured !== '' && ! str_contains($configured, 'example.com')) {
        return $configured;
    }

    $https = text($_SERVER['HTTPS'] ?? '') !== '' && text($_SERVER['HTTPS'] ?? '') !== 'off';

    return ($https ? 'https://' : 'http://').text($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/** @param array<string, mixed>|null $config */
function check_htaccess(Report $r, ?array $config): void
{
    $r->section('Apache and .htaccess');

    $folder = text($config['htaccess_folder'] ?? '');
    if ($folder === '' || ! is_dir(__DIR__.'/'.$folder)) {
        $found = glob(__DIR__.'/htaccess-test-*', GLOB_ONLYDIR) ?: [];
        $folder = $found ? basename($found[0]) : '';
    }

    if ($folder === '') {
        $r->fail('Test folder', 'missing', 'Upload deploy/trial/htaccess-test/ next to this file as htaccess-test-<token>/.');

        return;
    }

    $base = base_url($config).'/'.$folder;
    $static = 'DBaaS trial: a static file';
    $cached = 'DBaaS trial: the cached page Software-services';
    $checks = [
        ['A static file', 'GET', '/static.txt', 200, $static],
        ['A header from .htaccess (mod_headers)', 'GET', '/static.txt', 200, null, 'x-dbaas-trial'],
        ['A rewrite (mod_rewrite)', 'GET', '/rewritten', 200, $static],
        ['A cached page served without PHP', 'GET', '/cached/Software-services', 200, $cached],
        ['The same, asked with HEAD', 'HEAD', '/cached/Software-services', 200, null],
        ['Its header too', 'GET', '/cached/Software-services', 200, null, 'x-dbaas-trial'],
        ['Other capitals are not served from the cache', 'GET', '/cached/software-services', 404, null],
        ['A query string skips the cache', 'GET', '/cached/Software-services?x=1', 404, null],
        ['Require all denied', 'GET', '/private/secret.txt', 403, null],
    ];

    $unreachable = false;
    foreach ($checks as $check) {
        [$name, $method, $path, $status, $body] = $check;
        $header = $check[5] ?? null;
        $answer = http($method, $base.$path);

        if ($answer === null || $answer['status'] === 0) {
            $unreachable = true;
            break;
        }

        $ok = $answer['status'] === $status
            && ($body === null || trim($answer['body']) === $body)
            && ($header === null || ($answer['headers'][$header] ?? '') === 'headers-work');
        $found = 'HTTP '.$answer['status'].($header !== null ? ', '.$header.': '.($answer['headers'][$header] ?? 'missing') : '');
        $ok ? $r->pass($name, $found, $path) : $r->fail($name, $found, $path.' should give '.$status.'.');
    }

    if ($unreachable) {
        $r->warn('Requests to the site itself', 'not possible from PHP', 'Open these in the browser instead: '.$base.'/static.txt, /rewritten, /cached/Software-services (and its lower-case form), /private/secret.txt');
    }
}

/**
 * From cron: ask the same file over the web for its findings, to compare cron's PHP with the website's.
 *
 * @param  array<string, mixed>|null  $config
 */
function check_web_twin(Report $r, ?array $config): void
{
    $r->section('Cron PHP against website PHP');

    $site = rtrim(text($config['site_url'] ?? ''), '/');
    if ($site === '' || str_contains($site, 'example.com')) {
        $r->info('Comparison', 'not made', 'Set site_url in config.php.');

        return;
    }

    $answer = http('GET', $site.'/'.basename(__FILE__).'?format=json');
    $web = $answer !== null ? json_decode($answer['body'], true) : null;

    if (! is_array($web) || ! isset($web['php'], $web['extensions']) || ! is_array($web['extensions'])) {
        $r->warn('Comparison', 'the website did not answer', 'Compare the two reports by hand.');

        return;
    }

    $webVersion = text($web['php']);
    $webVersion === PHP_VERSION
        ? $r->pass('Same PHP version', PHP_VERSION)
        : $r->fail('Same PHP version', 'cron '.PHP_VERSION.', website '.$webVersion, 'Use the PHP program of the website\'s version in the cron jobs.');

    // How PHP talks to the web server is not an extension cron could lack.
    $servers = ['apache2handler', 'litespeed', 'cgi-fcgi', 'fpm-fcgi', 'cli'];
    $cron = array_map('strtolower', get_loaded_extensions());
    $missing = array_diff(array_map(fn ($e): string => strtolower(text($e)), $web['extensions']), $cron, $servers);
    $missing === []
        ? $r->pass('Same extensions', 'yes')
        : $r->warn('Extensions the website has and cron lacks', implode(', ', $missing));
}

function render_text(Report $r, string $title): string
{
    $lines = [$title, str_repeat('=', strlen($title)), 'Run at '.gmdate('Y-m-d H:i:s').' UTC on '.(gethostname() ?: 'unknown'), ''];
    $section = null;

    foreach ($r->items as $item) {
        if ($item['section'] !== $section) {
            $section = $item['section'];
            $lines[] = '';
            $lines[] = '## '.$section;
        }
        $lines[] = sprintf('[%s] %s: %s%s', $item['status'], $item['name'], $item['found'], $item['note'] !== '' ? ' ('.$item['note'].')' : '');
    }

    $lines[] = '';
    $lines[] = sprintf('%d passed, %d warnings, %d failed.', $r->count('PASS'), $r->count('WARN'), $r->count('FAIL'));

    return implode("\n", $lines)."\n";
}

function render_html(Report $r, string $title): string
{
    $e = fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $colours = ['PASS' => '#1b7f3b', 'WARN' => '#9a6700', 'FAIL' => '#B42318', 'INFO' => '#4B4558'];
    $rows = '';
    $section = null;

    foreach ($r->items as $item) {
        if ($item['section'] !== $section) {
            $section = $item['section'];
            $rows .= '<tr><th colspan="4">'.$e($section).'</th></tr>';
        }
        $rows .= sprintf('<tr><td style="color:%s;font-weight:700">%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', $colours[$item['status']] ?? '#000', $item['status'], $e($item['name']), $e($item['found']), $e($item['note']));
    }

    return '<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>'.$e($title).'</title>'
        .'<style>body{font:15px/1.5 system-ui,sans-serif;margin:2rem;color:#171129}table{border-collapse:collapse;width:100%}td,th{border-bottom:1px solid #E9DDEF;padding:6px 8px;text-align:left;vertical-align:top}th{background:#F8EFFB;padding-top:14px}</style></head><body>'
        .'<h1>'.$e($title).'</h1><p>'.sprintf('%d passed, %d warnings, %d failed.', $r->count('PASS'), $r->count('WARN'), $r->count('FAIL')).' Run at '.gmdate('Y-m-d H:i:s').' UTC. The same report was saved in dbaas-trial/reports/ when that folder exists.</p>'
        .'<table><thead><tr><th>Result</th><th>Check</th><th>Found</th><th>Note</th></tr></thead><tbody>'.$rows.'</tbody></table></body></html>';
}

function save(string $text, bool $cli): ?string
{
    $folder = trial_dir().'/reports';

    if (! is_dir(trial_dir()) || (! is_dir($folder) && ! @mkdir($folder, 0700))) {
        return null;
    }

    $path = $folder.'/server-check-'.($cli ? 'cron' : 'website').'-'.gmdate('Ymd-His').'.txt';

    return @file_put_contents($path, $text) !== false ? $path : null;
}

// ---------------------------------------------------------------------------------------------------------------------

$cli = PHP_SAPI === 'cli';

if (! $cli) {
    if (preg_match('/^server-check-[A-Za-z0-9]{16,}\.php$/', basename(__FILE__)) !== 1) {
        http_response_code(404);
        exit;
    }
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
}

$config = load_config();

// The website's own findings, for the cron run to compare with.
if (! $cli && ($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json');
    echo json_encode(['php' => PHP_VERSION, 'extensions' => get_loaded_extensions()]);
    exit;
}

$report = new Report;
check_php($report, $cli);
check_extensions($report);
check_settings($report);
check_processes($report, $cli);
check_folders($report, $config, $cli);
check_database($report, $config);
check_smtp($report, $config);
check_turnstile($report);
check_backup_destination($report, $config);
$cli ? check_web_twin($report, $config) : check_htaccess($report, $config);

$title = 'DBaaS hosting trial: server check ('.($cli ? 'cron' : 'website').')';
$text = render_text($report, $title);
$saved = save($text, $cli);

if ($cli) {
    echo $text.($saved !== null ? "Saved as {$saved}\n" : '');
    exit($report->count('FAIL') > 0 ? 1 : 0);
}

header('Content-Type: text/html; charset=utf-8');
echo render_html($report, $title);

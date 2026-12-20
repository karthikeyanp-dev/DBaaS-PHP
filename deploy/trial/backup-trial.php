<?php

declare(strict_types=1);

/*
 * DBaaS hosting trial, part 2: a backup made by cron, sent off the server, fetched back and restored.
 * BUILD-PLAN.md, "The hosting trial", step 2. Steps for the person running it: deploy/trial/README.md.
 *
 * Lives in /home/<user>/dbaas-trial/ beside config.php, outside the document root. Run it from a cron job with the
 * website's PHP:  /opt/cpanel/ea-php84/root/usr/bin/php /home/<user>/dbaas-trial/backup-trial.php
 *
 * 1. Fills a test table in the trial database and makes test files.
 * 2. Dumps the table with mysqldump (when cron may run it) and with our own PHP dump.
 * 3. Packs the dumps and files into a zip encrypted with AES-256.
 * 4. Sends the zip to the off-server destination, removes it here and fetches it back.
 * 5. Restores each dump into the second database and the files into a new folder, and compares checksums.
 * 6. Removes what this run made: the test tables, the files and the zip at the destination (keep them with --keep).
 *    The disk use of the work folder and the free space are measured after every stage that adds files, and the
 *    largest figure is reported.
 *
 * What keeps it from touching anything that is not its own:
 * - Both databases must be two different databases and hold no table at all: the script refuses to start otherwise,
 *   before it writes anything. A `--keep` run, or a run that was stopped half way, leaves its tables behind, and the
 *   next run refuses until they are dropped (README.md, "Trial leftovers").
 * - The test table's name is made new for every run (trial_items_ and eight letters or digits). Each table, and the
 *   work folder, is noted as this run's own only after this run created it, and only those are removed at the end.
 * - A lock file beside config.php lets one run work at a time: a second cron run that starts meanwhile stops at once
 *   and leaves the first untouched.
 */

namespace DbaasTrial\BackupTrial;

use FTP\Connection;
use PDO;
use RuntimeException;
use Throwable;
use ZipArchive;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const TABLE_PREFIX = 'trial_items_';
const ROWS = 2000;

final class Report
{
    /** @var list<string> */
    public array $lines = [];

    public int $failures = 0;

    public int $warnings = 0;

    public function line(string $status, string $text): void
    {
        if ($status === 'FAIL') {
            $this->failures++;
        }
        if ($status === 'WARN') {
            $this->warnings++;
        }
        $this->lines[] = "[{$status}] {$text}";
        fwrite(STDOUT, "[{$status}] {$text}\n");
    }

    /**
     * @template T
     *
     * @param  callable(): T  $step
     * @return T
     */
    public function step(string $name, callable $step): mixed
    {
        $started = microtime(true);
        $result = $step();
        $this->line('PASS', $name.' ('.round(microtime(true) - $started, 2).' s)');

        return $result;
    }
}

function text(mixed $value): string
{
    return is_scalar($value) ? (string) $value : '';
}

/**
 * The disk the trial takes, noted after every stage that adds files (the folder's size and the disk's free space), so
 * the largest figure is the real peak and not what was left at one moment.
 */
final class Disk
{
    public int $peak = 0;

    public string $peakAt = '';

    /** @var list<string> */
    public array $stages = [];

    private ?float $freeAtStart;

    private ?float $freeLowest = null;

    public function __construct(private readonly string $work, private readonly string $home)
    {
        $free = @disk_free_space($home);
        $this->freeAtStart = $free === false ? null : $free;
    }

    public function note(string $stage): void
    {
        $size = folder_size($this->work);
        $this->stages[] = "{$stage} ".megabytes($size);
        if ($size > $this->peak) {
            $this->peak = $size;
            $this->peakAt = $stage;
        }
        $free = @disk_free_space($this->home);
        if ($free !== false && ($this->freeLowest === null || $free < $this->freeLowest)) {
            $this->freeLowest = $free;
        }
    }

    public function summary(): string
    {
        $fall = $this->freeAtStart !== null && $this->freeLowest !== null
            ? ' Free space on the disk went from '.megabytes($this->freeAtStart).' to a lowest of '.megabytes($this->freeLowest).' (other activity on the server moves it too).'
            : '';

        return 'Peak disk use of the work folder: '.megabytes($this->peak).' ('.$this->peakAt.'). After each stage: '.implode('; ', $this->stages).'.'.$fall;
    }
}

/**
 * @param  array<string, mixed>  $config
 * @return array<string, mixed>
 */
function section_of(array $config, string $key): array
{
    $value = $config[$key] ?? [];

    return is_array($value) ? $value : [];
}

function megabytes(int|float $bytes): string
{
    return number_format($bytes / 1024 / 1024, 1).' MB';
}

/** @param array<string, mixed> $db */
function connect(array $db): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', text($db['host'] ?? 'localhost'), (int) ($db['port'] ?? 3306), text($db['name'] ?? ''));

    return new PDO($dsn, text($db['user'] ?? ''), text($db['pass'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 10,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/** @param array<string, mixed> $db */
function address_of(array $db): string
{
    return strtolower(text($db['host'] ?? 'localhost')).':'.((int) ($db['port'] ?? 3306)).'/'.strtolower(text($db['name'] ?? ''));
}

/** Which database the connection really reached: names can be spelt differently (localhost, 127.0.0.1) for one server. */
function identity_of(PDO $pdo): string
{
    $statement = $pdo->query('SELECT DATABASE(), @@hostname, @@port');
    $row = $statement !== false ? $statement->fetch(PDO::FETCH_NUM) : false;

    return is_array($row) ? strtolower(implode('|', array_map(text(...), $row))) : '';
}

/** Refuses a database that holds any table at all (a view counts too). Nothing has been written when this runs. */
function guard_empty(PDO $pdo, string $label): void
{
    $statement = $pdo->query('SHOW TABLES');
    $tables = array_map('strval', $statement !== false ? $statement->fetchAll(PDO::FETCH_COLUMN) : []);

    if ($tables !== []) {
        $more = count($tables) > 5 ? ' and '.(count($tables) - 5).' more' : '';

        throw new RuntimeException("The {$label} database is not empty (".implode(', ', array_slice($tables, 0, 5)).$more.'). Use databases made for the trial only. '
            .'Tables named '.TABLE_PREFIX.'… may be leftovers of an earlier trial run (README.md, "Trial leftovers"). Nothing was changed.');
    }
}

function table_exists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $statement->execute([$table]);

    return (int) $statement->fetchColumn() > 0;
}

/** What the table takes in the database (data and indexes), which the folder figure does not include. */
function table_storage(PDO $pdo, string $table): int
{
    // The server keeps these figures from its last count: ask for a fresh one (MySQL 8 also caches them for a day).
    try {
        $pdo->exec('SET SESSION information_schema_stats_expiry = 0');
    } catch (Throwable) {
        // MariaDB has no such setting.
    }
    $analysed = $pdo->query('ANALYZE TABLE `'.$table.'`');
    if ($analysed !== false) {
        $analysed->fetchAll();
    }

    $statement = $pdo->prepare('SELECT COALESCE(DATA_LENGTH + INDEX_LENGTH, 0) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $statement->execute([$table]);

    return (int) $statement->fetchColumn();
}

function folder_size(string $folder): int
{
    $total = 0;
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file instanceof \SplFileInfo && $file->isFile()) {
            $total += $file->getSize();
        }
    }

    return $total;
}

function remove_folder(string $folder): void
{
    if (! is_dir($folder)) {
        return;
    }
    $items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        if ($item instanceof \SplFileInfo) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
    }
    rmdir($folder);
}

/**
 * Makes the table. There is no DROP and no IF NOT EXISTS: a table of that name that is somehow there already stops the
 * run, and the caller notes the table as its own only once this has returned.
 */
function create_table(PDO $pdo, string $table): void
{
    $pdo->exec('CREATE TABLE `'.$table.'` (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
        title VARCHAR(255) NOT NULL,
        body LONGTEXT NULL,
        amount DECIMAL(10,2) NULL,
        flag TINYINT(1) NOT NULL DEFAULT 0,
        data BLOB NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY `'.$table.'_slug` (slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

/** Test rows with the awkward things a real site holds: quotes, backslashes, line breaks, emoji, NULLs and binary. */
function fill_rows(PDO $pdo, string $table): void
{
    $insert = $pdo->prepare('INSERT INTO `'.$table.'` (slug, title, body, amount, flag, data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $pdo->beginTransaction();
    for ($i = 1; $i <= ROWS; $i++) {
        $insert->execute([
            $i % 2 === 0 ? "/Page-{$i}" : "/page-{$i}",
            "Title {$i}: O'Brien \"quoted\" \\ back\\slash; semicolon",
            $i % 7 === 0 ? null : "Line one\nLine two\r\n\tTabbed £ – é ü 😀 ".str_repeat('x', $i % 300).' -- not a comment; /* nor this */',
            $i % 5 === 0 ? null : number_format($i * 1.25, 2, '.', ''),
            $i % 2,
            $i % 3 === 0 ? null : random_bytes(16 + $i % 64),
            gmdate('Y-m-d H:i:s', 1_766_000_000 + $i * 60),
        ]);
    }
    $pdo->commit();
}

function table_checksum(PDO $pdo, string $table): string
{
    $statement = $pdo->query('SELECT id, slug, title, body, amount, flag, HEX(data) AS data, created_at FROM `'.$table.'` ORDER BY id');
    $hash = hash_init('sha256');
    $count = 0;
    while ($statement !== false && ($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
        hash_update($hash, json_encode($row, JSON_THROW_ON_ERROR)."\n");
        $count++;
    }

    return $count.' rows, '.substr(hash_final($hash), 0, 16);
}

/** @return array<string, string> file name => sha256 */
function make_files(string $folder, int $megabytes): array
{
    mkdir($folder, 0700, true);
    $big = max(1, $megabytes - 1);
    $handle = fopen($folder.'/video-like.bin', 'wb');
    if ($handle === false) {
        throw new RuntimeException('Cannot write test files.');
    }
    for ($i = 0; $i < $big; $i++) {
        fwrite($handle, random_bytes(1024 * 1024));
    }
    fclose($handle);

    file_put_contents($folder.'/picture with spaces.webp', random_bytes(200 * 1024));
    file_put_contents($folder.'/Exact-Case.txt', "Capital E\n");
    file_put_contents($folder.'/exact-case.txt', "small e\n");
    file_put_contents($folder.'/ünïcode-ñame.txt', "UTF-8 name\n");

    $sums = [];
    foreach (scandir($folder) ?: [] as $name) {
        if (is_file($folder.'/'.$name)) {
            $sums[$name] = (string) hash_file('sha256', $folder.'/'.$name);
        }
    }

    return $sums;
}

/** @return list<string> */
function disabled_functions(): array
{
    return array_values(array_filter(array_map('trim', explode(',', (string) ini_get('disable_functions')))));
}

/**
 * mysqldump (or mariadb-dump) through proc_open, with the password in a temporary file instead of the command line.
 *
 * @param  array<string, mixed>  $db
 */
function dump_with_program(array $db, string $table, string $target, Report $report): bool
{
    if (! function_exists('proc_open') || in_array('proc_open', disabled_functions(), true)) {
        $report->line('WARN', 'mysqldump: cron\'s PHP may not start programs (proc_open). The website will use its own PHP dump.');

        return false;
    }

    $defaults = dirname($target).'/client.cnf';
    $write = function (bool $withoutTls) use ($defaults, $db): void {
        // [client-mariadb] is read by MariaDB's programs only, so MySQL's mysqldump never sees an option it lacks.
        file_put_contents($defaults, sprintf("[client]\nuser=\"%s\"\npassword=\"%s\"\nhost=\"%s\"\nport=%d\n", addcslashes(text($db['user'] ?? ''), '"\\'), addcslashes(text($db['pass'] ?? ''), '"\\'), text($db['host'] ?? 'localhost'), (int) ($db['port'] ?? 3306))
            .($withoutTls ? "[client-mariadb]\nskip-ssl\n" : ''));
        chmod($defaults, 0600);
    };

    try {
        foreach (['mysqldump', 'mariadb-dump'] as $program) {
            // MariaDB's programs from 11.4 on insist on TLS by default; a server without it gets one more try without.
            foreach ([false, true] as $withoutTls) {
                $write($withoutTls);
                $pipes = [];
                $process = @proc_open([$program, '--defaults-extra-file='.$defaults, '--single-transaction', '--quick', '--hex-blob', '--default-character-set=utf8mb4', '--no-tablespaces', '--skip-comments', '--skip-add-locks', '--skip-add-drop-table', '--result-file='.$target, text($db['name'] ?? ''), $table], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
                if (! is_resource($process)) {
                    continue 2;
                }
                $errors = (string) stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $code = proc_close($process);
                if ($code === 0 && is_file($target) && filesize($target) > 0) {
                    $report->line('PASS', "{$program}: dump made, ".megabytes((int) filesize($target)).($withoutTls ? ' (without TLS: the database server offers none)' : ''));

                    return true;
                }
                if ($code === 127) {
                    continue 2;
                }
                if ($withoutTls || ! str_contains($errors, 'SSL')) {
                    $report->line('WARN', "{$program}: exit {$code}: ".trim(strtok($errors, "\n") ?: ''));

                    continue 2;
                }
            }
        }
    } finally {
        @unlink($defaults);
    }

    $report->line('WARN', 'mysqldump: not available to cron\'s PHP. The website will use its own PHP dump.');

    return false;
}

/**
 * Our own dump: the table's definition, then its rows in INSERTs of 100, binary columns as hex. It holds no DROP
 * statement: restoring it must never remove a table.
 */
function dump_with_php(PDO $pdo, string $table, string $target): void
{
    $out = fopen($target, 'wb');
    if ($out === false) {
        throw new RuntimeException('Cannot write the dump.');
    }

    $create = $pdo->query('SHOW CREATE TABLE `'.$table.'`');
    $definition = $create !== false ? $create->fetch(PDO::FETCH_NUM) : false;
    if (! is_array($definition) || ! isset($definition[1])) {
        throw new RuntimeException('SHOW CREATE TABLE gave nothing.');
    }

    $columns = $pdo->query('SHOW COLUMNS FROM `'.$table.'`');
    $binary = [];
    foreach ($columns !== false ? $columns->fetchAll(PDO::FETCH_ASSOC) : [] as $column) {
        $binary[text($column['Field'] ?? '')] = (bool) preg_match('/blob|binary/i', text($column['Type'] ?? ''));
    }

    fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n".str_replace("\n", ' ', text($definition[1])).";\n");

    $rows = $pdo->query('SELECT * FROM `'.$table.'` ORDER BY id');
    /** @var list<string> $batch */
    $batch = [];
    $flush = function () use (&$batch, $out, $table): void {
        if ($batch !== []) {
            fwrite($out, 'INSERT INTO `'.$table.'` VALUES '.implode(',', $batch).";\n");
            $batch = [];
        }
    };

    while ($rows !== false && ($row = $rows->fetch(PDO::FETCH_ASSOC)) !== false) {
        $values = [];
        foreach ($row as $name => $value) {
            $values[] = match (true) {
                $value === null => 'NULL',
                $binary[$name] ?? false => "X'".bin2hex(text($value))."'",
                default => str_replace(["\r", "\n"], ['\\r', '\\n'], (string) $pdo->quote(text($value))),
            };
        }
        $batch[] = '('.implode(',', $values).')';
        if (count($batch) === 100) {
            $flush();
        }
    }
    $flush();
    fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($out);
}

/**
 * Imports a dump statement by statement. Both dumps put each statement's end at the end of a line, and neither has a
 * line break inside a value.
 */
function import(PDO $pdo, string $file): void
{
    $in = fopen($file, 'rb');
    if ($in === false) {
        throw new RuntimeException('Cannot read '.basename($file));
    }
    $statement = '';
    while (($line = fgets($in)) !== false) {
        $trimmed = rtrim($line, "\r\n");
        if ($statement === '' && ($trimmed === '' || str_starts_with($trimmed, '--'))) {
            continue;
        }
        $statement .= $line;
        if (str_ends_with($trimmed, ';')) {
            $pdo->exec($statement);
            $statement = '';
        }
    }
    fclose($in);
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}

/** @param list<string> $paths files under $base; their names in the zip are relative to it */
function pack_zip(string $zipPath, string $base, array $paths, string $password): void
{
    $zip = new ZipArchive;
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
        throw new RuntimeException('Cannot make the zip.');
    }
    foreach ($paths as $path) {
        $name = ltrim(substr($path, strlen($base)), '/');
        $zip->addFile($path, $name);
        if (! $zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password)) {
            throw new RuntimeException('AES-256 encryption is not available.');
        }
        if (str_ends_with($name, '.bin') || str_ends_with($name, '.webp')) {
            $zip->setCompressionName($name, ZipArchive::CM_STORE);
        }
    }
    if (! $zip->close()) {
        throw new RuntimeException('Cannot write the zip: '.$zip->getStatusString());
    }
}

/** @return list<string> */
function files_in(string $folder): array
{
    $list = [];
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file instanceof \SplFileInfo && $file->isFile()) {
            $list[] = $file->getPathname();
        }
    }
    sort($list);

    return $list;
}

// --- Destinations ------------------------------------------------------------------------------------------------------

interface Destination
{
    public function put(string $local, string $name): void;

    public function get(string $name, string $local): void;

    public function delete(string $name): void;

    public function describe(): string;
}

final class Ftp implements Destination
{
    /** @var Connection */
    private $connection;

    private string $path;

    /** @param array<string, mixed> $b */
    public function __construct(array $b, bool $tls)
    {
        if (! extension_loaded('ftp')) {
            throw new RuntimeException('PHP\'s ftp extension is missing: it is needed for an FTP destination.');
        }
        $host = text($b['host'] ?? '');
        $port = (int) ($b['port'] ?? 0) ?: 21;
        $connection = $tls ? @ftp_ssl_connect($host, $port, 20) : @ftp_connect($host, $port, 20);
        if ($connection === false) {
            throw new RuntimeException("Cannot reach {$host}:{$port}.");
        }
        if (! @ftp_login($connection, text($b['user'] ?? ''), text($b['pass'] ?? ''))) {
            throw new RuntimeException('The FTP sign-in was refused.');
        }
        ftp_set_option($connection, FTP_USEPASVADDRESS, false);
        ftp_pasv($connection, true);
        $this->connection = $connection;
        $this->path = rtrim(text($b['path'] ?? '') ?: '/dbaas-trial', '/');
        $folder = '';
        foreach (array_filter(explode('/', $this->path)) as $part) {
            $folder .= '/'.$part;
            @ftp_mkdir($connection, $folder);
        }
    }

    public function put(string $local, string $name): void
    {
        if (! @ftp_put($this->connection, $this->path.'/'.$name, $local, FTP_BINARY)) {
            throw new RuntimeException('FTP upload failed.');
        }
    }

    public function get(string $name, string $local): void
    {
        if (! @ftp_get($this->connection, $local, $this->path.'/'.$name, FTP_BINARY)) {
            throw new RuntimeException('FTP download failed.');
        }
    }

    public function delete(string $name): void
    {
        @ftp_delete($this->connection, $this->path.'/'.$name);
    }

    public function describe(): string
    {
        return 'FTP '.$this->path;
    }
}

final class Sftp implements Destination
{
    private string $root;

    /** @param array<string, mixed> $b */
    public function __construct(array $b)
    {
        if (! function_exists('ssh2_connect')) {
            throw new RuntimeException('This PHP has no ssh2 extension, so the trial cannot send by SFTP itself. The website brings its own SFTP code (Flysystem with phpseclib): server-check showed whether the port can be reached.');
        }
        $connection = @ssh2_connect(text($b['host'] ?? ''), (int) ($b['port'] ?? 0) ?: 22);
        if ($connection === false || ! @ssh2_auth_password($connection, text($b['user'] ?? ''), text($b['pass'] ?? ''))) {
            throw new RuntimeException('The SFTP sign-in was refused.');
        }
        $sftp = @ssh2_sftp($connection);
        if ($sftp === false) {
            throw new RuntimeException('SFTP could not start.');
        }
        $path = rtrim(text($b['path'] ?? '') ?: '/dbaas-trial', '/');
        @ssh2_sftp_mkdir($sftp, $path, 0700, true);
        $this->root = 'ssh2.sftp://'.intval($sftp).$path;
    }

    public function put(string $local, string $name): void
    {
        if (! @copy($local, $this->root.'/'.$name)) {
            throw new RuntimeException('SFTP upload failed.');
        }
    }

    public function get(string $name, string $local): void
    {
        if (! @copy($this->root.'/'.$name, $local)) {
            throw new RuntimeException('SFTP download failed.');
        }
    }

    public function delete(string $name): void
    {
        @unlink($this->root.'/'.$name);
    }

    public function describe(): string
    {
        return 'SFTP';
    }
}

/** S3-compatible storage (Cloudflare R2, Backblaze B2 …) with AWS Signature Version 4, path-style addresses. */
final class S3 implements Destination
{
    private string $scheme;

    private string $host;

    private string $bucket;

    private string $region;

    private string $key;

    private string $secret;

    private string $prefix;

    /** @param array<string, mixed> $b */
    public function __construct(array $b)
    {
        if (! function_exists('curl_init')) {
            throw new RuntimeException('The curl extension is missing.');
        }
        $endpoint = parse_url(text($b['endpoint'] ?? ''));
        if (! is_array($endpoint) || ! isset($endpoint['host'])) {
            throw new RuntimeException('backup.endpoint is not an address.');
        }
        $this->scheme = $endpoint['scheme'] ?? 'https';
        $this->host = $endpoint['host'].(isset($endpoint['port']) ? ':'.$endpoint['port'] : '');
        $this->bucket = text($b['bucket'] ?? '');
        $this->region = text($b['region'] ?? '') ?: 'auto';
        $this->key = text($b['key'] ?? '');
        $this->secret = text($b['secret'] ?? '');
        $this->prefix = trim(text($b['path'] ?? '') ?: 'dbaas-trial', '/');
        if ($this->bucket === '' || $this->key === '' || $this->secret === '') {
            throw new RuntimeException('backup.bucket, key and secret are needed for S3.');
        }
    }

    public function put(string $local, string $name): void
    {
        $this->send('PUT', $name, $local, null);
    }

    public function get(string $name, string $local): void
    {
        $this->send('GET', $name, null, $local);
    }

    public function delete(string $name): void
    {
        $this->send('DELETE', $name, null, null);
    }

    public function describe(): string
    {
        return 'S3 '.$this->host.'/'.$this->bucket.'/'.$this->prefix;
    }

    /** @param non-empty-string $method */
    private function send(string $method, string $name, ?string $upload, ?string $download): void
    {
        $path = '/'.rawurlencode($this->bucket).'/'.implode('/', array_map('rawurlencode', explode('/', $this->prefix.'/'.$name)));
        $payload = $upload !== null ? (string) hash_file('sha256', $upload) : hash('sha256', '');
        $now = time();
        $amzDate = gmdate('Ymd\THis\Z', $now);
        $date = gmdate('Ymd', $now);
        $headers = ['host' => $this->host, 'x-amz-content-sha256' => $payload, 'x-amz-date' => $amzDate];
        ksort($headers);
        $canonicalHeaders = '';
        foreach ($headers as $header => $value) {
            $canonicalHeaders .= $header.':'.trim($value)."\n";
        }
        $signed = implode(';', array_keys($headers));
        $canonical = implode("\n", [$method, $path, '', $canonicalHeaders, $signed, $payload]);
        $scope = "{$date}/{$this->region}/s3/aws4_request";
        $toSign = implode("\n", ['AWS4-HMAC-SHA256', $amzDate, $scope, hash('sha256', $canonical)]);
        $signing = hash_hmac('sha256', 'aws4_request', hash_hmac('sha256', 's3', hash_hmac('sha256', $this->region, hash_hmac('sha256', $date, 'AWS4'.$this->secret, true), true), true), true);
        $authorization = sprintf('AWS4-HMAC-SHA256 Credential=%s/%s, SignedHeaders=%s, Signature=%s', $this->key, $scope, $signed, hash_hmac('sha256', $toSign, $signing));

        $curl = curl_init($this->scheme.'://'.$this->host.$path);
        if ($curl === false) {
            throw new RuntimeException('curl could not start.');
        }
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Authorization: '.$authorization, 'x-amz-content-sha256: '.$payload, 'x-amz-date: '.$amzDate],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 600,
            CURLOPT_RETURNTRANSFER => true,
        ];
        $in = null;
        $out = null;
        if ($upload !== null) {
            $in = fopen($upload, 'rb');
            if ($in === false) {
                throw new RuntimeException('Cannot read the archive.');
            }
            $options[CURLOPT_UPLOAD] = true;
            $options[CURLOPT_INFILE] = $in;
            $options[CURLOPT_INFILESIZE] = (int) filesize($upload);
        }
        if ($download !== null) {
            $out = fopen($download, 'wb');
            if ($out === false) {
                throw new RuntimeException('Cannot write the fetched archive.');
            }
            unset($options[CURLOPT_RETURNTRANSFER]);
            $options[CURLOPT_FILE] = $out;
        }
        curl_setopt_array($curl, $options);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        if (is_resource($in)) {
            fclose($in);
        }
        if (is_resource($out)) {
            fclose($out);
        }

        if ($status < 200 || $status >= 300) {
            $detail = is_string($body) ? trim(strip_tags($body)) : '';
            if ($download !== null && is_file($download)) {
                $detail = trim(strip_tags((string) file_get_contents($download, false, null, 0, 500)));
            }
            throw new RuntimeException("S3 {$method} gave HTTP {$status}. ".($error !== '' ? $error : substr($detail, 0, 300)));
        }
    }
}

/** @param array<string, mixed> $b */
function destination(array $b): ?Destination
{
    return match (text($b['type'] ?? '')) {
        'ftp' => new Ftp($b, false),
        'ftps' => new Ftp($b, true),
        'sftp' => new Sftp($b),
        's3' => new S3($b),
        '' => null,
        default => throw new RuntimeException('backup.type must be ftp, ftps, sftp, s3 or empty.'),
    };
}

// --- The trial ---------------------------------------------------------------------------------------------------------

$keep = in_array('--keep', $argv, true);
$home = getenv('DBAAS_TRIAL_CONFIG') ? dirname((string) getenv('DBAAS_TRIAL_CONFIG')) : __DIR__;
$configPath = getenv('DBAAS_TRIAL_CONFIG') ?: $home.'/config.php';
$report = new Report;
$report->line('INFO', 'DBaaS hosting trial: backup and restore, '.gmdate('Y-m-d H:i:s').' UTC, PHP '.PHP_VERSION.' ('.PHP_BINARY.')');

$config = is_file($configPath) ? require $configPath : null;
if (! is_array($config)) {
    fwrite(STDERR, "No config.php beside this script. Copy config.example.php and fill it in.\n");
    exit(2);
}

// One run at a time. The lock is the first thing taken, before the databases are looked at: a second run that starts
// while the first is working stops here and has touched nothing. It lasts until this process ends (PHP closes the
// file then, and a run that was killed does not leave the lock behind). The file itself stays.
$lock = @fopen($home.'/.backup-trial.lock', 'c');
if ($lock === false) {
    fwrite(STDERR, "Cannot make the lock file {$home}/.backup-trial.lock: is that folder writable? Nothing was touched.\n");
    exit(2);
}
if (! flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another run of the trial is still working (the lock {$home}/.backup-trial.lock is held). This run stopped and touched nothing.\n");
    exit(3);
}

$table = TABLE_PREFIX.bin2hex(random_bytes(4));
$work = $home.'/work-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
$remoteName = 'backup-trial-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3)).'.zip';
$password = text($config['archive_password'] ?? '');
$megabytes = max(1, (int) ($config['test_megabytes'] ?? 64));
$source = null;
$restore = null;
$target = null;
$disk = null;

// What this run made and may therefore remove. Each is set only after the thing was made, never before.
$ownsSourceTable = false;
$ownsRestoreTable = false;
$ownsWork = false;
$sendStarted = false;

try {
    if (strlen($password) < 16) {
        throw new RuntimeException('archive_password must be at least 16 characters.');
    }
    if (! class_exists(ZipArchive::class) || ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, true)) {
        throw new RuntimeException('This PHP cannot make zips encrypted with AES-256.');
    }

    // Before anything is written: two databases, different from each other, and both without a single table.
    $sourceConfig = section_of($config, 'db');
    $restoreConfig = section_of($config, 'db_restore');
    if (text($sourceConfig['name'] ?? '') === '' || text($restoreConfig['name'] ?? '') === '') {
        throw new RuntimeException('db.name and db_restore.name must both be set.');
    }
    if (address_of($sourceConfig) === address_of($restoreConfig)) {
        throw new RuntimeException('db and db_restore must be two different databases. Nothing was changed.');
    }
    $source = connect($sourceConfig);
    $restore = connect($restoreConfig);
    if (identity_of($source) === identity_of($restore)) {
        throw new RuntimeException('db and db_restore reach the same database on the server, spelt differently. They must be two different databases. Nothing was changed.');
    }
    guard_empty($source, 'trial');
    guard_empty($restore, 'restore');

    mkdir($work, 0700);
    $ownsWork = true;
    $disk = new Disk($work, $home);

    // Without DROP and without IF NOT EXISTS: if a table of this name is somehow there, this stops.
    $report->line('INFO', "Test table of this run: {$table}");
    $report->step('Fill the test table ('.ROWS.' rows)', function () use ($source, $table, &$ownsSourceTable): void {
        create_table($source, $table);
        $ownsSourceTable = true;
        fill_rows($source, $table);
    });
    $sourceSum = table_checksum($source, $table);
    $report->line('INFO', "Test table: {$sourceSum}");
    $fileSums = $report->step("Make {$megabytes} MB of test files", fn () => make_files($work.'/pack/files', $megabytes));

    $dumps = [];
    if (dump_with_program($sourceConfig, $table, $work.'/pack/dump-mysqldump.sql', $report)) {
        $dumps[] = 'dump-mysqldump.sql';
    }
    $report->step('Our own PHP dump', fn () => dump_with_php($source, $table, $work.'/pack/dump-php.sql'));
    $dumps[] = 'dump-php.sql';
    $disk->note('after the test files and dumps');

    $zipPath = $work.'/'.$remoteName;
    $report->step('Pack into a zip encrypted with AES-256', fn () => pack_zip($zipPath, $work.'/pack', files_in($work.'/pack'), $password));
    $zipSum = (string) hash_file('sha256', $zipPath);
    $disk->note('after packing');
    $report->line('INFO', 'Archive: '.megabytes((int) filesize($zipPath)).'.');

    $check = new ZipArchive;
    $check->open($zipPath);
    $check->setPassword('not-the-password');
    $wrong = @$check->getFromName('dump-php.sql');
    $check->close();
    $wrong === false
        ? $report->line('PASS', 'The archive cannot be read with a wrong password')
        : $report->line('FAIL', 'The archive could be read with a wrong password');

    $target = destination(section_of($config, 'backup'));
    $fetched = $work.'/fetched.zip';
    if ($target === null) {
        $report->line('WARN', 'No backup destination set: the archive was not sent off the server. The restore uses the local copy.');
        rename($zipPath, $fetched);
    } else {
        // Set before the upload starts: a name that is this run's alone is safe to delete even if the upload stopped half way.
        $sendStarted = true;
        $report->step('Send to '.$target->describe(), fn () => $target->put($zipPath, $remoteName));
        unlink($zipPath);
        $report->step('Fetch it back', fn () => $target->get($remoteName, $fetched));
        hash_file('sha256', $fetched) === $zipSum
            ? $report->line('PASS', 'The fetched archive is identical to the one sent')
            : $report->line('FAIL', 'The fetched archive differs from the one sent');
    }
    $disk->note('after fetching it back');

    $zip = new ZipArchive;
    if ($zip->open($fetched) !== true || ! $zip->setPassword($password) || ! $zip->extractTo($work.'/restore')) {
        throw new RuntimeException('The archive could not be opened with its password.');
    }
    $zip->close();
    $report->line('PASS', 'Unpacked with the password');
    $disk->note('after unpacking');

    foreach ($dumps as $dump) {
        // The dumps hold no DROP. The table of this run is not in the second database yet (it was empty at the start, and
        // the name is new), and from the second dump on it is removed here, because this run made it.
        if ($ownsRestoreTable) {
            $restore->exec('DROP TABLE `'.$table.'`');
            $ownsRestoreTable = false;
        }
        if (table_exists($restore, $table)) {
            throw new RuntimeException("The second database already holds {$table}, which this run did not make. Nothing was dropped.");
        }
        $report->step("Restore {$dump} into the second database", function () use ($restore, $work, $dump, &$ownsRestoreTable): void {
            $ownsRestoreTable = true;
            import($restore, $work.'/restore/'.$dump);
        });
        $restored = table_checksum($restore, $table);
        $restored === $sourceSum
            ? $report->line('PASS', "{$dump}: every row came back ({$restored})")
            : $report->line('FAIL', "{$dump}: rows differ: {$restored} against {$sourceSum}");
    }

    $differences = [];
    foreach ($fileSums as $name => $sum) {
        if (! is_file($work.'/restore/files/'.$name) || hash_file('sha256', $work.'/restore/files/'.$name) !== $sum) {
            $differences[] = $name;
        }
    }
    $differences === []
        ? $report->line('PASS', 'Every test file came back unchanged ('.count($fileSums).' files, names with capitals, spaces and accents)')
        : $report->line('FAIL', 'Files that did not come back unchanged: '.implode(', ', $differences));
} catch (Throwable $e) {
    $report->line('FAIL', $e->getMessage());
} finally {
    // Measured before anything is removed. These lines are for the person reading the report, so a failure here only warns.
    try {
        if ($disk !== null && $disk->stages !== []) {
            $storage = [];
            if ($ownsSourceTable && $source !== null) {
                $storage[] = megabytes(table_storage($source, $table)).' in the trial database';
            }
            if ($ownsRestoreTable && $restore !== null) {
                $storage[] = megabytes(table_storage($restore, $table)).' in the second';
            }
            $report->line('INFO', $disk->summary()
                .($storage !== [] ? ' The test table also takes '.implode(' and ', $storage).' (database storage is not in the folder figures).' : '')
                .' Compare with the account\'s quota on the cPanel home page.');
        }
    } catch (Throwable $e) {
        $report->line('WARN', 'Measuring the disk use: '.$e->getMessage());
    }

    // Only what this run made is touched: tables noted as its own, the work folder it created, the archive under its own
    // name. Nothing else in either database or in the home folder is ever removed, and each removal has its own try so
    // that one failure does not skip the others.
    if ($keep) {
        $left = array_filter([
            $ownsSourceTable ? "table {$table} in the trial database" : null,
            $ownsRestoreTable ? "table {$table} in the second database" : null,
            $ownsWork ? "the folder {$work}" : null,
            $sendStarted ? "{$remoteName} at the destination" : null,
        ]);
        $report->line('INFO', 'Kept: '.($left === [] ? 'nothing was made' : implode(', ', $left)).'. The next run refuses to start until the tables are dropped (README.md, "Trial leftovers").');
    } else {
        $removed = [];
        $cleaning = [
            'the archive at the destination' => function () use ($sendStarted, $target, $remoteName): bool {
                if ($sendStarted && $target !== null) {
                    $target->delete($remoteName);

                    return true;
                }

                return false;
            },
            'the test table in the trial database' => function () use ($ownsSourceTable, $source, $table): bool {
                if ($ownsSourceTable && $source !== null) {
                    $source->exec('DROP TABLE IF EXISTS `'.$table.'`');

                    return true;
                }

                return false;
            },
            'the test table in the second database' => function () use ($ownsRestoreTable, $restore, $table): bool {
                if ($ownsRestoreTable && $restore !== null) {
                    $restore->exec('DROP TABLE IF EXISTS `'.$table.'`');

                    return true;
                }

                return false;
            },
            'the work folder' => function () use ($ownsWork, $work): bool {
                if ($ownsWork) {
                    remove_folder($work);

                    return true;
                }

                return false;
            },
        ];
        foreach ($cleaning as $what => $clean) {
            try {
                if ($clean()) {
                    $removed[] = $what;
                }
            } catch (Throwable $e) {
                $report->line('WARN', "Cleaning up {$what}: ".$e->getMessage().' It stays; remove it by hand (README.md, "Trial leftovers").');
            }
        }
        $report->line('INFO', 'Removed: '.($removed === [] ? 'nothing, because this run had made nothing' : implode(', ', $removed)).'.');
    }
}

$summary = "{$report->failures} failed, {$report->warnings} warnings.";
$report->line('INFO', $summary);

$reports = $home.'/reports';
if (is_dir($reports) || @mkdir($reports, 0700)) {
    @file_put_contents($reports.'/backup-trial-'.gmdate('Ymd-His').'.txt', implode("\n", $report->lines)."\n");
}

exit($report->failures > 0 ? 1 : 0);

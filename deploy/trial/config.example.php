<?php

// Settings of the hosting trial (deploy/trial/README.md). Copy this file to /home/<user>/dbaas-trial/config.php,
// outside the document root, and fill it in. Delete the whole dbaas-trial folder when the trial is over.
// Passwords here are for things made for the trial only: never the cPanel password.

return [
    // The address of the website on this account, without a slash at the end. Used for the .htaccess checks.
    'site_url' => 'https://example.com',

    // The name of the test folder uploaded into the document root: htaccess-test-<the same token as server-check>.
    'htaccess_folder' => 'htaccess-test-CHANGE-ME',

    // Two databases made for the trial in cPanel (MySQL Databases), with one user that has all privileges on both.
    // The first gets test rows; the backup is restored into the second, which must be empty.
    'db' => ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'pass' => ''],
    'db_restore' => ['host' => 'localhost', 'port' => 3306, 'name' => '', 'user' => '', 'pass' => ''],

    // The SMTP server the forms will use. encryption: 'tls' (STARTTLS, usually port 587), 'ssl' (TLS from the start,
    // usually 465) or 'none'. One test email goes to 'to' each time server-check runs; leave 'to' empty to only connect.
    'smtp' => ['host' => '', 'port' => 587, 'encryption' => 'tls', 'user' => '', 'pass' => '', 'from' => '', 'to' => ''],

    // The off-server backup destination. type: 'ftp', 'ftps' (FTP with TLS), 's3' (Cloudflare R2, Backblaze B2 or other
    // S3-compatible storage), 'sftp' (only checked for a connection: see the README) or '' to skip that part.
    'backup' => [
        'type' => '',
        // ftp, ftps, sftp
        'host' => '',
        'port' => 0,
        'user' => '',
        'pass' => '',
        'path' => '/dbaas-trial',
        // s3: for R2 https://<account id>.r2.cloudflarestorage.com and region 'auto';
        // for B2 https://s3.<region>.backblazeb2.com and that region.
        'endpoint' => '',
        'region' => 'auto',
        'bucket' => '',
        'key' => '',
        'secret' => '',
    ],

    // A long random password for the trial's encrypted archive.
    'archive_password' => '',

    // Megabytes of test files packed with the dump. 64 is about the size of the real website's files.
    'test_megabytes' => 64,
];

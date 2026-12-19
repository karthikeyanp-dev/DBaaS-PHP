<?php

// /home/<user>/dbaas/current.php: which release runs, and where the data folder and the document root are.
// "Update the website" writes this file. To go back to the previous release without the admin, open it in cPanel's
// File Manager, put the previous folder name from releases/ on the 'release' line, and save.

return [
    'release' => 'YYYY-MM-DD-1',
    'data' => __DIR__.'/data',
    'public' => dirname(__DIR__).'/public_html',
];

<?php

// The developer computer's current.php, mounted at /home/dbaas/dbaas/current.php in the container.
// On the host this file is written by "Update the website" from deploy/current.php.

return [
    'release' => 'dev',
    'data' => __DIR__.'/data',
    'public' => dirname(__DIR__).'/public_html',
];

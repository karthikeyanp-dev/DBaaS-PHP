<?php

// Settings of the public website that are read while it runs, from data/.env on the host (docs/site-behaviour.md,
// "Environment settings"). One release serves staging and the live site: only these values tell them apart.

return [

    // production: the live website, open to search engines. Anything else (staging, local): every page is kept out
    // of them, in the page, in a header and in robots.txt.
    'env' => env('SITE_ENV', 'staging'),

    // Cloudflare Turnstile, both or neither. Without a secret the check is skipped outside production and every form
    // is refused in production.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY', ''),
        'secret_key' => env('TURNSTILE_SECRET_KEY', ''),
    ],

    // The header that carries the visitor's address when a proxy sits in front (cf-connecting-ip behind Cloudflare).
    // Empty: the address the web server saw.
    'client_ip_header' => env('CLIENT_IP_HEADER', ''),

];

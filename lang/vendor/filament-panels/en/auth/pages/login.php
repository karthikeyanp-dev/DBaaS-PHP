<?php

// Our wording on top of Filament's (plain British English). Laravel merges these keys into Filament's own file.

return [

    'title' => 'Sign in',

    'multi_factor' => [

        'heading' => 'Enter your code',

        'subheading' => 'Open the authenticator app on your phone and enter the 6-digit code it shows now.',

    ],

    'messages' => [

        'failed' => 'That email address and password do not match.',

    ],

    'notifications' => [

        'throttled' => [
            'title' => 'Too many tries',
            'body' => 'Try again in :seconds seconds.',
        ],

    ],

];

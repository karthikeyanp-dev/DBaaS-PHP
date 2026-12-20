<?php

// Pictures & files (docs/decisions.md, "Pictures and files"; BUILD-PLAN.md, Phase 1).

return [

    // Where the files are kept; empty means public_path('media') and storage_path('app/private/media'), and for the
    // files that are never public (App\Media\PrivateFiles) storage_path('app/private/files'). Tests set folders of
    // their own.
    'public_root' => null,
    'private_root' => null,
    'files_root' => null,

    // The most a file may weigh, in bytes: 25 MB for a picture, drawing or PDF, 50 MB for a video.
    'max_bytes' => [
        'image' => 25 * 1024 * 1024,
        'svg' => 25 * 1024 * 1024,
        'pdf' => 25 * 1024 * 1024,
        'video' => 50 * 1024 * 1024,
    ],

    // Larger pictures are refused, so that resizing stays inside PHP's 256 MB with GD. The value is set from a
    // measurement on the host (deploy/trial), aiming at 40 (docs/decisions.md).
    'max_megapixels' => (int) env('MEDIA_MAX_MEGAPIXELS', 40),

    // Two uploads of the same file take turns (App\Media\MediaLibrary): the second waits up to `lock_wait` seconds for
    // the first, and a lock left by a request that died frees itself after `lock_hold` seconds.
    'lock_wait' => 60,
    'lock_hold' => 120,

    // WebP widths made at upload, up to the picture's own width, plus one at its own width (at most the largest).
    'widths' => [160, 320, 480, 640, 960, 1280, 1920, 2560],

];

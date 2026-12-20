<?php

// The page cache (app/Cms/PageCache.php; BUILD-PLAN.md, architecture 5).

return [

    // Where the finished pages are kept; empty means public_path('page-cache'). Tests set a folder of their own.
    'root' => null,

    // Where the generation number and the lock are kept; empty means storage_path('framework/page-cache').
    'state' => null,

];

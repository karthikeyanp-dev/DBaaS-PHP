<?php

// Only what differs from Livewire's own settings. Livewire is used by the admin screens alone.

return [

    // Livewire keeps an upload in a private folder until the form is saved. Its limit is raised to the media limits
    // (50 MB, the most for a video; config/media.php), and its address gets the same checks as every admin address.
    // The public forms do not use Livewire and keep their own limits: 8 MB a request, 5 MB a file.
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:51200'],
        'directory' => null,
        'middleware' => ['throttle:60,1', 'admin'],
        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
        // Minutes an upload address stays valid: 50 MB over a slow line takes longer than Livewire's 5.
        'max_upload_time' => 15,
        'cleanup' => true,
    ],

];

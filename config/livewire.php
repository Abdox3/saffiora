<?php

return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK', 'local'),
        'preview_mimes' => ['png', 'gif', 'bmp', 'jpeg', 'jpg', 'webp'],
    ],
];

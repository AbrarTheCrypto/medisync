<?php

// Certificates are in storage/app/private. No address leads there ("serve" is off), only AdminController shows them.
return [
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false],
    ],
];

<?php

return [
    // Leave empty to look in PATH and the default XAMPP folders
    'mysqldump' => env('MYSQLDUMP_PATH'),

    'path' => storage_path('app/backups'),

    // Older backups beyond this number are deleted after a successful new one
    'keep' => (int) env('BACKUP_KEEP', 30),
];

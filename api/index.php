<?php

// Prepare writable /tmp directories for Laravel on Vercel serverless environment
$storagePath = '/tmp/storage';
$dirs = [
    $storagePath . '/framework/views',
    $storagePath . '/framework/sessions',
    $storagePath . '/framework/cache/data',
    $storagePath . '/logs',
    '/tmp/bootstrap/cache',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Copy starter SQLite database with all demo data to writable /tmp
if (!file_exists('/tmp/database.sqlite')) {
    if (file_exists(__DIR__ . '/../database/database.sqlite')) {
        @copy(__DIR__ . '/../database/database.sqlite', '/tmp/database.sqlite');
    } else {
        @touch('/tmp/database.sqlite');
    }
}

// Normalize front-controller server variables so Laravel does not treat "/api"
// (from /api/index.php) as the application base URL and strip "/api/*" routes.
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Forward request to Laravel public/index.php
require __DIR__ . '/../public/index.php';

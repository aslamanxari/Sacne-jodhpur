<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/public/uploads');

// Auto-detect base URL (CLI defaults to /scane)
if (PHP_SAPI === 'cli') {
    define('BASE_URL', '/scane');
} else {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $baseDir = str_replace('\\', '/', dirname($scriptName));
    if (str_ends_with($baseDir, '/admin')) {
        $baseDir = substr($baseDir, 0, -6);
    }
    $baseDir = rtrim($baseDir, '/');
    define('BASE_URL', $baseDir === '' ? '' : $baseDir);
}

define('APP_NAME', 'Sri Aurobindo Centre of New Education');
define('APP_ENV', 'local');

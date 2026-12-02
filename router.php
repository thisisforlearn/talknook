<?php
/**
 * Local development router for PHP's built-in server.
 * Usage: php -S 127.0.0.1:8000 router.php
 * InfinityFree uses .htaccess instead; this file is not used there.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';

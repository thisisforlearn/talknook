<?php
/**
 * talknook - application bootstrap.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 */

declare(strict_types=1);

$configFile = __DIR__ . '/../config.php';
$config = is_file($configFile) ? require $configFile : null;

$timezone = is_array($config) ? (string)($config['timezone'] ?? 'UTC') : 'UTC';
date_default_timezone_set($timezone);

$debug = is_array($config) && !empty($config['debug']);
error_reporting($debug ? E_ALL : (E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING));
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

$sessionsDir = __DIR__ . '/../sessions';
if (!is_dir($sessionsDir)) {
    @mkdir($sessionsDir, 0775, true);
}
if (is_dir($sessionsDir) && is_writable($sessionsDir)) {
    session_save_path($sessionsDir);
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.gc_maxlifetime', '86400');
ini_set('session.gc_probability', '1');
ini_set('session.gc_divisor', '100');

// Derive Secure from server config, not a client-supplied proxy header.
$siteUrl = is_array($config) ? (string)($config['site_url'] ?? '') : '';
$secure = str_starts_with($siteUrl, 'https://')
    || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
ini_set('session.cookie_secure', $secure ? '1' : '0');
session_set_cookie_params([
    'lifetime' => 86400,
    'path' => '/',
    'domain' => '',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('talknook_session');
session_start();

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Helpers.php';
require_once __DIR__ . '/Store.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Router.php';

$GLOBALS['talknook_config'] = $config;

if (is_array($config)) {
    Database::init($config);
}

<?php
/**
 * talknook CLI installer/initializer for Termux and local self-hosting.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 *
 * Creates config.php (gitignored), applies schema, creates admin, seeds community.
 * Idempotent: safe to rerun; existing config/data are reused.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from CLI.\n");
    exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/src/Database.php';
require_once $root . '/src/Helpers.php';
require_once $root . '/src/Store.php';

function out(string $msg): void { fwrite(STDOUT, $msg . PHP_EOL); }
function err(string $msg): void { fwrite(STDERR, $msg . PHP_EOL); }

$configPath = $root . '/config.php';
$driver = getenv('TALKNOOK_DRIVER') ?: 'sqlite';
$driver = $driver === 'mysql' ? 'mysql' : 'sqlite';
$siteUrl = getenv('TALKNOOK_SITE_URL') ?: 'http://127.0.0.1:8080';
$hostBind = getenv('TALKNOOK_HOST') ?: '127.0.0.1';
$port = (int)(getenv('TALKNOOK_PORT') ?: 8080);
if ($port < 1 || $port > 65535) { $port = 8080; }

$adminUsername = getenv('TALKNOOK_ADMIN_USERNAME') ?: 'vaibhav';
$adminPassword = getenv('TALKNOOK_ADMIN_PASSWORD') ?: '';
$generatedPassword = false;
if ($adminPassword === '') {
    $adminPassword = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '!@'), '=');
    $generatedPassword = true;
}

$cfg = [
    'driver' => $driver,
    'host' => getenv('TALKNOOK_DB_HOST') ?: 'localhost',
    'database' => getenv('TALKNOOK_DB_NAME') ?: 'talknook',
    'username' => getenv('TALKNOOK_DB_USER') ?: '',
    'password' => getenv('TALKNOOK_DB_PASSWORD') ?: '',
    'prefix' => '',
    'sqlite_path' => getenv('TALKNOOK_SQLITE_PATH') ?: ($root . '/data/talknook.sqlite'),
    'site_name' => 'talknook',
    'site_url' => $siteUrl,
    'timezone' => getenv('TALKNOOK_TZ') ?: 'UTC',
    'debug' => false,
    'host_bind' => $hostBind,
    'port' => $port,
];

if (is_file($configPath)) {
    $existing = require $configPath;
    if (is_array($existing)) {
        // Reuse existing config; only fill missing keys.
        $cfg = array_merge($cfg, $existing);
        $cfg['driver'] = $existing['driver'] ?? $cfg['driver'];
        $cfg['sqlite_path'] = $existing['sqlite_path'] ?? $cfg['sqlite_path'];
    }
    out('[talknook] Existing config.php found; reusing it.');
} else {
    $dir = dirname($cfg['sqlite_path']);
    if ($cfg['driver'] === 'sqlite' && !is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $export = var_export($cfg, true);
    $contents = "<?php\n/** talknook local config - generated for self-hosting. Never commit this file. */\nreturn " . $export . ";\n";
    if (file_put_contents($configPath, $contents, LOCK_EX) === false) {
        err('[talknook] ERROR: Could not write config.php');
        exit(1);
    }
    @chmod($configPath, 0640);
    out('[talknook] Created config.php (SQLite default).');
}

Database::init($cfg);

function applySchema(string $driver, string $root): void {
    $file = $root . '/schema/' . ($driver === 'sqlite' ? 'sqlite.sql' : 'mysql.sql');
    $sql = (string)file_get_contents($file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            Database::pdo()->exec($statement);
        }
    }
}

applySchema((string)$cfg['driver'], $root);
out('[talknook] Database schema ready.');

if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $adminUsername)) {
    err('[talknook] ERROR: Invalid admin username.');
    exit(1);
}
if (strlen($adminPassword) < 10) {
    err('[talknook] ERROR: Admin password must be at least 10 characters.');
    exit(1);
}

$admin = Store::userByUsername($adminUsername);
if ($admin === null) {
    $adminId = Store::createUser([
        'username' => $adminUsername,
        'email' => $adminUsername . '@localhost.invalid',
        'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
        'karma' => 0,
        'role' => 'admin',
        'bio' => 'Site administrator.',
        'must_change_password' => 1,
        'created_at' => time(),
    ]);
    $admin = Store::user($adminId);
    out('[talknook] Admin account created: ' . $adminUsername);
    if ($generatedPassword) {
        out('[talknook] Generated admin password (change after first login): ' . $adminPassword);
    } else {
        out('[talknook] Admin password set from TALKNOOK_ADMIN_PASSWORD.');
    }
} else {
    out('[talknook] Admin account already exists: ' . $adminUsername);
}

if ($admin !== null && Store::communityBySlug('general') === null) {
    Store::createCommunity([
        'slug' => 'general',
        'title' => 'General',
        'description' => 'Talk about anything. Be decent, be interesting.',
        'creator_id' => (int)$admin['id'],
        'created_at' => time(),
    ]);
    out('[talknook] Seeded community: general');
}

out('[talknook] Initialization complete.');

<?php
/**
 * talknook - community posting platform
 * Author: Vaibhav (legal name) - https://github.com/thisisforlearn
 * License: GNU General Public License v3.0
 *
 * Copy this file to config.php and fill in values for your environment.
 * config.php is gitignored and must never be committed.
 */

return [
    // 'sqlite' is recommended for Termux/self-hosting. 'mysql' works for hosted panels.
    'driver'   => 'sqlite',
    'host'     => 'localhost',
    'database' => 'talknook',
    'username' => '',
    'password' => '',
    'prefix'   => '',

    // Used when driver is 'sqlite'. Keep this outside web-served temp dirs.
    'sqlite_path' => __DIR__ . '/data/talknook.sqlite',

    'site_name'    => 'talknook',
    'site_url'     => 'http://127.0.0.1:8080',
    'timezone'     => 'UTC',
    'debug'        => false,

    // Server defaults used by scripts/start scripts; web installer also writes these.
    'host_bind'    => '127.0.0.1',
    'port'         => 8080,
];

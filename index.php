<?php
/**
 * talknook - single PHP entry point.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

Router::dispatch();

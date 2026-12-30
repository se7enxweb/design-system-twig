<?php

/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
declare(strict_types=1);

/*
 * Router for the web server of PHP, started in the root folder of a project: files are served as they are, everything
 * else goes to the platform.
 */

$public = getcwd() . '/public';
$address = $_SERVER['REQUEST_URI'];
assert(is_string($address));
$path = rawurldecode((string)parse_url($address, PHP_URL_PATH));

if (is_file($public . $path)) {
    return false;
}

$_SERVER['SCRIPT_FILENAME'] = $public . '/index.php';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
unset($_SERVER['PATH_INFO']);

require $public . '/index.php';

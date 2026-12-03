<?php
declare(strict_types=1);
/*
 * Every PHP page starts with:   require __DIR__ . '/includes/bootstrap.php';
 * (pages inside admin/ use '/../includes/bootstrap.php')
 * It loads settings, sets the timezone, hides technical errors from visitors and connects helpers.
 */

const APP_ROOT = __DIR__ . '/..';

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Setup incomplete: copy includes/config.sample.php to includes/config.php and fill in the database details.');
        }
        $config = require $file;
    }
    return $config;
}

$cfg = app_config();
date_default_timezone_set($cfg['timezone']);

// Visitors must never see PHP errors; they are written to the server log instead.
ini_set('display_errors', !empty($cfg['debug']) ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('Uncaught: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!empty(app_config()['debug'])) {
        fail_safely('DEBUG: ' . $e->getMessage());
    }
    fail_safely('Something went wrong. Please try again later.');
});

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin_users.php';
require_once __DIR__ . '/announcements.php';
require_once __DIR__ . '/gallery.php';
require_once __DIR__ . '/leadership.php';
require_once __DIR__ . '/about.php';
unset($cfg);
